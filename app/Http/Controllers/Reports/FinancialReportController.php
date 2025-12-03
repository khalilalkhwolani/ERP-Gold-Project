<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Traits\ReportsHelperTrait;
use App\Models\Transaction;
use App\Models\Account;
use App\Services\Reports\IncomeStatementService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class FinancialReportController extends Controller
{
    use ReportsHelperTrait;
    /**
     * خدمة تقرير قائمة الدخل
     *
     * @var IncomeStatementService
     */
    private $incomeStatementService;

    /**
     * إنشاء مثيل جديد من الكونترولر
     *
     * @param IncomeStatementService $incomeStatementService
     */
    public function __construct(IncomeStatementService $incomeStatementService)
    {
        $this->incomeStatementService = $incomeStatementService;
    }

    /**
     * تقرير الأرباح والخسائر المحسن
     *
     * يستخدم نظام GL entries الجديد لحساب الأرباح والخسائر بدقة
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function profitLoss(Request $request)
    {
        // دعم كلا الاسمين from/to و start_date/end_date للتوافق
        $from = $request->get('from') ?? $request->get('start_date') ?? now()->startOfMonth()->format('Y-m-d');
        $to   = $request->get('to')   ?? $request->get('end_date')   ?? now()->format('Y-m-d');

        $reportData = $this->incomeStatementService->generateIncomeStatement($from, $to);

        $revenues = $reportData['summary']['total_revenue'];
        $expenses = $reportData['summary']['total_expense'];
        $net = $reportData['summary']['net_profit'];

        $cogs = 0;
        $goldCost = 0;
        $laborCost = 0;
        $stoneCost = 0;

        foreach ($reportData['detailed_report']['expense_categories'] as $category) {
            if ($category['name'] === 'تكلفة المبيعات') {
                $cogs = $category['total'];
                $goldCost = $this->getGLEntryAmount($from, $to, 'تكلفة الذهب');
                $laborCost = $this->getGLEntryAmount($from, $to, 'تكلفة المصنعية');
                $stoneCost = $this->getGLEntryAmount($from, $to, 'تكلفة الأحجار');
                break;
            }
        }

        $gross = $reportData['detailed_report']['financial_metrics']['gross_profit'];

        return view('reports.profit_loss', compact(
            'from', 'to', 'revenues', 'goldCost', 'laborCost', 'stoneCost',
            'cogs', 'gross', 'expenses', 'net'
        ));
    }

    /**
     * تقرير قائمة الدخل (Income Statement)
     * نفس تقرير الأرباح والخسائر ولكن بتسمية مختلفة
     */
    public function incomeStatement(Request $request)
    {
        // استخدام نفس منطق تقرير الأرباح والخسائر
        return $this->profitLoss($request);
    }

    /**
     * تقرير المبيعات
     */
    public function salesReport(Request $request)
    {
        $from = $request->get('from') ?? now()->startOfMonth()->format('Y-m-d');
        $to = $request->get('to') ?? now()->format('Y-m-d');

        // يمكن إضافة منطق تقرير المبيعات هنا
        // حال سنعيد توجيه لتقرير الأرباح والخسائر
        return $this->profitLoss($request);
    }

    /**
     * تقرير ميزان المراجعة
     */
    public function trialBalance(Request $request)
    {
        $asOfDate = $request->get('as_of_date', date('Y-m-d'));
        $showZeroBalances = $request->has('show_zero_balances');
        $searchQuery = $request->get('q', '');

        $accounts = $this->calculateTrialBalanceFromGL($asOfDate, $showZeroBalances, $searchQuery);

        // التحقق من توازن الميزان
        $totalDebit = collect($accounts)->sum('debit_balance');
        $totalCredit = collect($accounts)->sum('credit_balance');
        $isBalanced = abs($totalDebit - $totalCredit) < 0.01;
        
        // إضافة تحذير إذا كان الميزان غير متوازن
        if (!$isBalanced && count($accounts) > 0) {
            session()->flash('warning', 'تحذير: الميزان غير متوازن. الفرق: ' . number_format(abs($totalDebit - $totalCredit), 2));
        }

        return view('reports.trial_balance', compact('accounts', 'asOfDate', 'showZeroBalances'));
    }

    /**
     * حساب ميزان المراجعة من الأرصدة الافتتاحية + القيود الحالية
     * 
     * تحسين الأداء: بدلاً من تجميع كل القيود منذ بداية النظام،
     * نستخدم الأرصدة الافتتاحية من account_balances والقيود فقط للفترة الحالية
     */
    private function calculateTrialBalanceFromGL($asOfDate, $showZeroBalances, $searchQuery)
    {
        $startOfYear = date('Y-01-01');
        if ($asOfDate < $startOfYear) {
            $startOfYear = date('Y', strtotime($asOfDate)) . '-01-01';
        }

        $openingBalances = \DB::table('account_balances as ab')
            ->leftJoin('accounts as a', 'a.AccountID', '=', 'ab.AccountID')
            ->selectRaw('
                ab.AccountID,
                COALESCE(a.AccountName, CONCAT("حساب ", ab.AccountID)) as AccountName,
                COALESCE(a.AccountType, "Unknown") as AccountType,
                ' . (\Schema::hasColumn('accounts','AccountNumber')
                    ? 'COALESCE(a.AccountNumber, a.AccountID)'
                    : 'COALESCE(a.AccountID, ab.AccountID)') . ' as account_code,
                COALESCE(ab.CurrentBalance, 0) as opening_balance
            ')
            ->when($searchQuery, function($q) use ($searchQuery) {
                $q->where(function($qq) use ($searchQuery) {
                    $qq->where('a.AccountName', 'like', "%{$searchQuery}%")
                       ->orWhere('a.AccountID', 'like', "%{$searchQuery}%");
                    if (\Schema::hasColumn('accounts','AccountNumber')) {
                        $qq->orWhere('a.AccountNumber', 'like', "%{$searchQuery}%");
                    }
                });
            });

        $periodTransactions = \DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->where('ge.entry_date', '>', $startOfYear)
            ->where('ge.entry_date', '<=', $asOfDate)
            ->where('ge.status', 'posted')
            ->selectRaw('
                gel.account_id as AccountID,
                SUM(gel.debit) as period_debit,
                SUM(gel.credit) as period_credit
            ')
            ->groupBy('gel.account_id');

        $accounts = \DB::query()
            ->fromSub($openingBalances, 'opening')
            ->leftJoinSub($periodTransactions, 'period', function($join) {
                $join->on('opening.AccountID', '=', 'period.AccountID');
            })
            ->selectRaw('
                opening.AccountID,
                opening.AccountName,
                opening.AccountType,
                opening.account_code,
                opening.opening_balance,
                COALESCE(period.period_debit, 0) as period_debit,
                COALESCE(period.period_credit, 0) as period_credit
            ')
            ->get();

        return $accounts->map(function($account) {
            $openingBalance = (float) $account->opening_balance;
            $periodDebit = (float) $account->period_debit;
            $periodCredit = (float) $account->period_credit;

            $totalDebit = $openingBalance + $periodDebit;
            $totalCredit = $periodCredit;
            $netBalance = $totalDebit - $totalCredit;

            return [
                'account_id' => $account->AccountID,
                'account_name' => $account->AccountName,
                'account_code' => $account->account_code,
                'account_type' => $account->AccountType,
                'total_debit' => max(0, $netBalance),
                'total_credit' => max(0, -$netBalance),
                'net_balance' => $netBalance,
                'debit_balance' => $netBalance > 0 ? $netBalance : 0,
                'credit_balance' => $netBalance < 0 ? abs($netBalance) : 0,
            ];
        })->when(!$showZeroBalances, function($collection) {
            return $collection->filter(function($account) {
                return $account['debit_balance'] > 0 || $account['credit_balance'] > 0;
            });
        })->values()->toArray();
    }



    /**
     * تقرير المبيعات والأرباح
     * 
     * يستخدم CostAmount من transactiondetails عند توفره للحصول على تكلفة البضاعة الفعلية المباعة
     * بدلاً من حسابها بأثر رجعي من فواتير الشراء
     */
    public function salesProfitReport(Request $request)
    {
        $fromDate = $request->get('from_date', date('Y-m-01'));
        $toDate = $request->get('to_date', date('Y-m-d'));
        $userId = $request->get('user_id');
        $customerId = $request->get('customer_id');

        $costColumnExists = \Schema::hasColumn('transactiondetails', 'CostAmount');

        $costSumExpression = $costColumnExists
            ? \DB::raw('SUM(COALESCE(td.CostAmount, 0))')
            : \DB::raw('0');

        $salesQuery = \DB::table('transactions as t')
            ->join('accounts as a', 't.AccountID', '=', 'a.AccountID')
            ->join('users as u', 't.UserID', '=', 'u.UserID')
            ->leftJoin('transactiondetails as td', 't.TransactionID', '=', 'td.TransactionID')
            ->select([
                't.TransactionID as transaction_id',
                't.TransactionNumber as invoice_number',
                't.TransactionDate as transaction_date',
                'a.AccountName as customer_name',
                'u.FullName as user_name',
                't.TotalAmount as total_amount',
                $costSumExpression
            ])
            ->where('t.TransactionType', 'Sale')
            ->whereBetween('t.TransactionDate', [$fromDate, $toDate])
            ->when($userId, function($q) use ($userId) {
                $q->where('t.UserID', $userId);
            })
            ->when($customerId, function($q) use ($customerId) {
                $q->where('t.AccountID', $customerId);
            })
            ->groupBy('t.TransactionID', 't.TransactionNumber', 't.TransactionDate', 'a.AccountName', 'u.FullName', 't.TotalAmount');

        if ($costColumnExists) {
            $salesQuery->selectRaw('SUM(COALESCE(td.CostAmount, 0)) as total_cost');
        }

        $salesQuery = $salesQuery->get()
            ->map(function($sale) {
                $sale->total_cost = (float) ($sale->total_cost ?? 0);
                $sale->profit = $sale->total_amount - $sale->total_cost;
                return $sale;
            });

        // حساب الملخص
        $summary = [
            'total_sales' => $salesQuery->sum('total_amount'),
            'total_cost' => $salesQuery->sum('total_cost'),
            'total_profit' => $salesQuery->sum('profit'),
            'invoice_count' => $salesQuery->count()
        ];

        // جلب قوائم المستخدمين والعملاء للفلاتر
        $users = $this->getUsers();
        $customers = $this->getCustomers();

        // المتغير الصحيح هو $salesQuery
        $sales = $salesQuery;

        return view('reports.sales_profit', compact('sales', 'summary', 'users', 'customers'));
    }

    /**
     * جلب مبلغ من GL entries بناءً على اسم الحساب/الفئة
     */
    private function getGLEntryAmount(string $from, string $to, string $accountName): float
    {
        $amount = \DB::table('gl_entry_lines as gel')
            ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
            ->join('accounts as a', 'a.AccountID', '=', 'gel.account_id')
            ->where('ge.entry_date', '>=', $from)
            ->where('ge.entry_date', '<=', $to)
            ->where('ge.status', 'posted')
            ->where('a.AccountName', 'like', "%{$accountName}%")
            ->sum(\DB::raw('gel.debit + gel.credit'));

        return (float) ($amount ?? 0);
    }

    public function accountsSummary(Request $request)
    {
        // Filters
        $typeFilter = $request->get('type'); // Cashbox/Bank/Customer/Supplier/...
        $search     = trim((string)$request->get('q', ''));
        $perPage    = (int)($request->integer('per_page') ?: 50);

        // Base: all active, non-group accounts
        $rows = \DB::table('accounts as a')
            ->leftJoin('account_balances as b', 'b.AccountID', '=', 'a.AccountID')
            ->leftJoin('currencies as c', 'c.CurrencyID', '=', 'b.CurrencyID')
            ->select(
                'a.AccountID', 'a.AccountName', 'a.AccountType',
                \DB::raw('COALESCE(c.CurrencyID, 0) as CurrencyID'),
                'c.CurrencyCode',
                \DB::raw('COALESCE(b.CurrentBalance, 0) as CurrentBalance')
            )
            ->where(function($q){ $q->where('a.is_group', 0)->orWhereNull('a.is_group'); })
            ->when(\Schema::hasColumn('accounts','IsActive'), fn($q)=>$q->where('a.IsActive',1))
            ->when($typeFilter, fn($q) => $q->where('a.AccountType',$typeFilter))
            ->when($search !== '', function($q) use ($search){
                $q->where(function($qq) use ($search){
                    $qq->where('a.AccountName','like',"%{$search}%");
                    if (ctype_digit($search)) {
                        $qq->orWhere('a.AccountID', (int) $search);
                    }
                });
            })
            ->orderBy('a.AccountName')
            ->orderBy('c.CurrencyCode')
            ->get();

        // Aggregate per account and per-currency totals
        $grouped = $rows->groupBy('AccountID')->map(function($rows){
            $first = $rows->first();
            $currs = $rows->map(function($r){
                return [
                    'currency_id' => (int)$r->CurrencyID,
                    'code' => $r->CurrencyCode ?: '-',
                    'balance' => (float)$r->CurrentBalance,
                ];
            })->values();
            $accountTotal = (float) $currs->sum('balance');
            return [
                'id' => (int)$first->AccountID,
                'name' => $first->AccountName,
                'type' => $first->AccountType,
                'identifier' => null,
                'total' => $accountTotal,
                'currencies' => $currs,
            ];
        })->sortBy('name')->values();

        // Currency totals across all accounts
        $currencyTotals = $rows->groupBy('CurrencyCode')->map(function($rows, $code){
            $sum = (float) $rows->sum('CurrentBalance');
            return ['code' => $code ?: '-', 'total' => $sum];
        })->sortBy('code')->values();

        // Manual pagination for grouped accounts
        $page = (int) (\Illuminate\Support\Facades\Request::get('page', 1));
        $total = $grouped->count();
        $pagedItems = $grouped->slice(($page - 1) * $perPage, $perPage)->values();
        $paginator = new \Illuminate\Pagination\LengthAwarePaginator($pagedItems, $total, $perPage, $page, [
            'path' => url()->current(),
            'query' => $request->query(),
        ]);

        // For filter dropdown
        $types = ['Cashbox'=>'صندوق','Bank'=>'بنك','Customer'=>'عميل','Supplier'=>'مورد'];

        return view('reports.accounts_summary', [
            'rows'  => $paginator,
            'types' => $types,
            'typeFilter' => $typeFilter,
            'search' => $search,
            'currencyTotals' => $currencyTotals,
            'perPage' => $perPage,
        ]);
    }

    public function exportAccountsSummary(Request $request)
    {
        $format = strtolower($request->get('format','xls')); // xls|csv

        // Build raw dataset for export (duplicate of logic but compact)
        $typeFilter = $request->get('type');
        $search     = trim((string)$request->get('q', ''));
        $rows = \DB::table('accounts as a')
            ->leftJoin('account_balances as b', 'b.AccountID', '=', 'a.AccountID')
            ->leftJoin('currencies as c', 'c.CurrencyID', '=', 'b.CurrencyID')
            ->select('a.AccountID','a.AccountName','a.AccountType','c.CurrencyCode',\DB::raw('COALESCE(b.CurrentBalance,0) as CurrentBalance'))
            ->where(function($q){ $q->where('a.is_group', 0)->orWhereNull('a.is_group'); })
            ->when(\Schema::hasColumn('accounts','IsActive'), fn($q)=>$q->where('a.IsActive',1))
            ->when($typeFilter, fn($q) => $q->where('a.AccountType',$typeFilter))
            ->when($search !== '', function($q) use ($search){
                $q->where(function($qq) use ($search){
                    $qq->where('a.AccountName','like',"%{$search}%");
                    if (ctype_digit($search)) {
                        $qq->orWhere('a.AccountID', (int) $search);
                    }
                });
            })
            ->orderBy('a.AccountName')
            ->orderBy('c.CurrencyCode')
            ->get();

        if ($format === 'csv') {
            $filename = 'accounts_summary_'.now()->format('Ymd_His').'.csv';
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => "attachment; filename=\"{$filename}\"",
            ];
            $callback = function() use ($rows) {
                $handle = fopen('php://output', 'w');
                // UTF-8 BOM
                fwrite($handle, chr(0xEF).chr(0xBB).chr(0xBF));
                fputcsv($handle, ['AccountID','AccountName','AccountType','CurrencyCode','Balance']);
                foreach ($rows as $r) {
                    fputcsv($handle, [
                        $r->AccountID,
                        $r->AccountName,
                        $r->AccountType,
                        $r->CurrencyCode ?? '-',
                        number_format((float)$r->CurrentBalance, 2, '.', ''),
                    ]);
                }
                fclose($handle);
            };
            return response()->stream($callback, 200, $headers);
        }

        // Default: Excel 2003 XML (.xls) — works without extra PHP extensions
        $filename = 'accounts_summary_'.now()->format('Ymd_His').'.xls';
        $headers = [
            'Content-Type' => 'application/vnd.ms-excel; charset=UTF-8',
            'Content-Disposition' => "attachment; filename=\"{$filename}\"",
        ];

        $escape = function($v){ return htmlspecialchars((string)$v, ENT_QUOTES | ENT_XML1, 'UTF-8'); };

        $xml = '';
        $xml .= '<?xml version="1.0" encoding="UTF-8"?>';
        $xml .= '<Workbook xmlns="urn:schemas-microsoft-com:office:spreadsheet" '
              . 'xmlns:o="urn:schemas-microsoft-com:office:office" '
              . 'xmlns:x="urn:schemas-microsoft-com:office:excel" '
              . 'xmlns:ss="urn:schemas-microsoft-com:office:spreadsheet" '
              . 'xmlns:html="http://www.w3.org/TR/REC-html40">';
        $xml .= '<Styles>'
              . '<Style ss:ID="sHeader"><Font ss:Bold="1"/></Style>'
              . '<Style ss:ID="sNum"><NumberFormat ss:Format="Standard"/></Style>'
              . '</Styles>';
        $xml .= '<Worksheet ss:Name="Accounts">
                   <Table>
                     <Row ss:AutoFitHeight="1">
                       <Cell ss:StyleID="sHeader"><Data ss:Type="String">AccountID</Data></Cell>
                       <Cell ss:StyleID="sHeader"><Data ss:Type="String">AccountName</Data></Cell>
                       <Cell ss:StyleID="sHeader"><Data ss:Type="String">AccountType</Data></Cell>
                       <Cell ss:StyleID="sHeader"><Data ss:Type="String">CurrencyCode</Data></Cell>
                       <Cell ss:StyleID="sHeader"><Data ss:Type="String">Balance</Data></Cell>
                     </Row>';
        foreach ($rows as $r) {
            $xml .= '<Row>'
                 . '<Cell><Data ss:Type="Number">'.(int)$r->AccountID.'</Data></Cell>'
                 . '<Cell><Data ss:Type="String">'.$escape($r->AccountName).'</Data></Cell>'
                 . '<Cell><Data ss:Type="String">'.$escape($r->AccountType).'</Data></Cell>'
                 . '<Cell><Data ss:Type="String">'.$escape($r->CurrencyCode ?? '-').'</Data></Cell>'
                 . '<Cell ss:StyleID="sNum"><Data ss:Type="Number">'.number_format((float)$r->CurrentBalance, 2, '.', '').'</Data></Cell>'
                 . '</Row>';
        }
        $xml .= '  </Table>
                 </Worksheet>
               </Workbook>';

        return response($xml, 200, $headers);
    }

    public function accountStatement(Request $request, $accountId)
    {
        // Allow selecting account via query too
        $accountId = (int) ($request->integer('account_id') ?: $accountId);

        // Filters
        $typeFilter     = $request->get('type'); // Cashbox/Bank/Customer/Supplier/...
        $excludeGroups  = filter_var($request->get('exclude_groups', '1'), FILTER_VALIDATE_BOOLEAN);
        $range          = $request->get('range'); // today,this_week,this_month,last7,last30,quarter_to_date,year_to_date
        $from           = $request->get('from');
        $to             = $request->get('to');
        $search         = trim((string)$request->get('q', ''));

        // Resolve date range
        $now = Carbon::now();
        if ($range) {
            switch ($range) {
                case 'today':
                    $from = $now->copy()->startOfDay()->toDateString();
                    $to   = $now->copy()->endOfDay()->toDateString();
                    break;
                case 'this_week':
                    $from = $now->copy()->startOfWeek()->toDateString();
                    $to   = $now->copy()->endOfWeek()->toDateString();
                    break;
                case 'this_month':
                    $from = $now->copy()->startOfMonth()->toDateString();
                    $to   = $now->copy()->endOfMonth()->toDateString();
                    break;
                case 'last7':
                    $from = $now->copy()->subDays(6)->toDateString();
                    $to   = $now->copy()->toDateString();
                    break;
                case 'last30':
                    $from = $now->copy()->subDays(29)->toDateString();
                    $to   = $now->copy()->toDateString();
                    break;
                case 'quarter_to_date':
                    $from = $now->copy()->firstOfQuarter()->toDateString();
                    $to   = $now->copy()->toDateString();
                    break;
                case 'year_to_date':
                    $from = $now->copy()->startOfYear()->toDateString();
                    $to   = $now->copy()->toDateString();
                    break;
            }
        }
        // Defaults if not provided
        $from = $from ?: now()->startOfMonth()->toDateString();
        $to   = $to   ?: now()->toDateString();

        // Accounts list: show ALL non-group accounts (folders off), regardless of type
        $accountsQuery = Account::query()->active()->orderBy('AccountName');
        $accountsQuery->where(function($q){
            $q->where('is_group', 0)->orWhereNull('is_group');
        });
        if ($typeFilter) {
            $accountsQuery->where('AccountType', $typeFilter);
        }
        $accounts = $accountsQuery->get(['AccountID','AccountName','AccountType']);

        // Selected account
        $account = Account::findOrFail($accountId);

        // Base query for transactions for this account
        $base = Transaction::where('AccountID', $accountId);
        if ($search !== '') {
            $base->where(function($q) use ($search){
                $q->where('TransactionNumber', 'like', "%{$search}%")
                  ->orWhere('Notes', 'like', "%{$search}%");
            });
        }

        // Opening balance: all before 'from'
        $before = (clone $base)->where('TransactionDate', '<', $from)->get(['TransactionType','TotalAmount']);
        $opening = (float) $before->reduce(function($carry, $t){
            $amt = (float) $t->TotalAmount;
            if ($t->TransactionType === 'Sale') return $carry + $amt;         // مدين
            if ($t->TransactionType === 'Purchase') return $carry - $amt;     // دائن
            return $carry; // تجاهل الأنواع الأخرى مؤقت
        }, 0.0);

        // Period transactions
        $txns = (clone $base)
            ->whereBetween('TransactionDate', [$from, $to])
            ->orderBy('TransactionDate', 'asc')
            ->get(['TransactionID','TransactionNumber','TransactionType','TransactionDate','TotalAmount','Notes']);

        // Map to rows with running balance
        $running = $opening;
        $rows = $txns->map(function($t) use (&$running){
            $debit = 0.0; $credit = 0.0;
            $amt = (float) $t->TotalAmount;
            if ($t->TransactionType === 'Sale') {
                $debit = $amt; $running += $amt;
            } elseif ($t->TransactionType === 'Purchase') {
                $credit = $amt; $running -= $amt;
            }
            return (object) [
                'date'    => $t->TransactionDate,
                'ref'     => $t->TransactionNumber,
                'desc'    => $t->Notes ?? $t->TransactionType,
                'debit'   => $debit,
                'credit'  => $credit,
                'balance' => $running,
            ];
        });

        $closing = $running;

        return view('reports.financial.account_statement', compact(
            'accounts','accountId','from','to','opening','rows','closing',
            'typeFilter','excludeGroups','range','search','account'
        ));
    }
}
