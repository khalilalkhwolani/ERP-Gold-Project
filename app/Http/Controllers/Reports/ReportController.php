<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use Carbon\Carbon;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReportController extends Controller
{
    /**
     * لوحة التقارير: إحصائيات مباشرة من النظام
     */
    public function dashboard(Request $request): View
    {
        $today = now()->toDateString();
        $monthStart = now()->startOfMonth()->toDateString();

        // Today totals
        $todaySales = (float) \DB::table('transactions')
            ->where('TransactionType','Sale')
            ->whereDate('TransactionDate', $today)
            ->sum('TotalAmount');

        $todayPurchases = (float) \DB::table('transactions')
            ->where('TransactionType','Purchase')
            ->whereDate('TransactionDate', $today)
            ->sum('TotalAmount');

        // Month to date
        $mtdSales = (float) \DB::table('transactions')
            ->where('TransactionType','Sale')
            ->whereBetween('TransactionDate', [$monthStart, $today])
            ->sum('TotalAmount');

        $mtdPurchases = (float) \DB::table('transactions')
            ->where('TransactionType','Purchase')
            ->whereBetween('TransactionDate', [$monthStart, $today])
            ->sum('TotalAmount');

        $inventoryQuery = \DB::table('inventory_items as i')
            ->where('i.Status','Available')
            ->selectRaw('
                COUNT(i.ItemID) as count,
                SUM(i.TotalWeight - COALESCE(i.StoneWeight,0)) as net_weight,
                SUM(COALESCE(i.LaborCost,0) + COALESCE(i.StonePrice,0)) as value_cost
            ');

        if (\Schema::hasColumn('inventory_items','cost_price')) {
            $inventoryQuery = \DB::table('inventory_items as i')
                ->where('i.Status','Available')
                ->selectRaw('
                    COUNT(i.ItemID) as count,
                    SUM(i.TotalWeight - COALESCE(i.StoneWeight,0)) as net_weight,
                    SUM(COALESCE(i.cost_price,0)) as value_cost
                ');
        }

        $inventoryData = $inventoryQuery->first();

        $inventory = [
            'count'      => (int) ($inventoryData->count ?? 0),
            'net_weight' => round((float) ($inventoryData->net_weight ?? 0), 3),
            'value_cost' => round((float) ($inventoryData->value_cost ?? 0), 2),
        ];

        // Key counts
        $customers = (int) \DB::table('accounts')
            ->where('AccountType','Customer')
            ->when(\Schema::hasColumn('accounts','IsActive'), fn($q)=>$q->where('IsActive',1))
            ->count();

        $suppliers = (int) \DB::table('accounts')
            ->where('AccountType','Supplier')
            ->when(\Schema::hasColumn('accounts','IsActive'), fn($q)=>$q->where('IsActive',1))
            ->count();

        return view('reports.index', [
            'todaySales'      => $todaySales,
            'todayPurchases'  => $todayPurchases,
            'mtdSales'        => $mtdSales,
            'mtdPurchases'    => $mtdPurchases,
            'inventory'       => $inventory,
            'customers'       => $customers,
            'suppliers'       => $suppliers,
        ]);
    }

    // تقرير المبيعات اليومية/الدورية (قائمة فواتير)
    public function sales(Request $request): View
    {
        $from      = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to        = $request->query('to', now()->format('Y-m-d'));
        $userId    = $request->query('user_id');
        $accountId = $request->query('account_id');

        // Subquery: paid amounts per transaction
        $paidSub = DB::table('payments')
            ->select('TransactionID', DB::raw('SUM(Amount) as paid_amount'))
            ->groupBy('TransactionID');

        $q = DB::table('transactions as t')
            ->leftJoin('accounts as a','a.AccountID','=','t.AccountID')
            ->leftJoin('users as u','u.UserID','=','t.UserID')
            ->leftJoinSub($paidSub,'p', function($join){
                $join->on('p.TransactionID','=','t.TransactionID');
            })
            ->where('t.TransactionType','Sale')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->when($userId, fn($qq) => $qq->where('t.UserID','=',$userId))
            ->when($accountId, fn($qq) => $qq->where('t.AccountID','=',$accountId))
            ->select([
                't.TransactionID','t.TransactionNumber','t.TransactionDate','t.TotalAmount',
                DB::raw('COALESCE(p.paid_amount,0) as PaidAmount'),
                DB::raw('COALESCE(a.AccountName, CONCAT("حساب #", t.AccountID)) as AccountName'),
                DB::raw('COALESCE(u.FullName, CONCAT("مستخدم #", t.UserID)) as UserName'),
            ])
            ->orderByDesc('t.TransactionDate');

        $rows = $q->get()->map(function($r){
            $r->Remaining = max(0, (float)$r->TotalAmount - (float)$r->PaidAmount);
            return $r;
        });

        $totals = [
            'sales_total' => round($rows->sum('TotalAmount'),2),
            'paid_total'  => round($rows->sum('PaidAmount'),2),
            'due_total'   => round($rows->sum('Remaining'),2),
        ];

        // Filters data
        $users    = DB::table('users')->orderBy('FullName')->get(['UserID','FullName']);
        $accounts = DB::table('accounts')->orderBy('AccountName')->get(['AccountID','AccountName']);

        // View removed: redirect to reports dashboard instead
        return redirect()->route('reports.index')->with('info', 'تقرير المبيعات تم إزالته.');
    }

    // تقرير مبيعات الأصناف
    public function productSales(Request $request): View
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->query('to', now()->format('Y-m-d'));

        $rows = DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->join('inventory_items as i','d.ItemID','=','i.ItemID')
            ->join('products as p','i.ProductID','=','p.ProductID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->selectRaw('p.ProductName as product, SUM(d.Quantity) as qty_sold, SUM(d.Weight) as weight_sold, SUM(d.LineTotal) as total_amount')
            ->groupBy('p.ProductName')
            ->orderByDesc('total_amount')
            ->get();

        return view('reports.product_sales', compact('rows','from','to'));
    }

    // تقرير مبيعات العملاء
    public function customerSales(Request $request): View
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->query('to', now()->format('Y-m-d'));

        $rows = DB::table('transactions as t')
            ->join('accounts as a','t.AccountID','=','a.AccountID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->selectRaw('a.AccountName as customer, COUNT(t.TransactionID) as invoice_count, SUM(t.TotalAmount) as total_amount')
            ->groupBy('a.AccountID', 'a.AccountName')
            ->orderByDesc('total_amount')
            ->get();

        return view('reports.customer_sales', compact('rows','from','to'));
    }

    // تقرير جرد المخزون الحالي (حسب القطع المتاحة)
    public function inventory(Request $request): View
    {
        $warehouseId = $request->query('warehouse_id');
        $productType = $request->query('product_type');
        $purityId    = $request->query('purity_id');

        $q = DB::table('inventory_items as i')
            ->join('products as p','p.ProductID','=','i.ProductID')
            ->join('warehouses as w','w.WarehouseID','=','i.WarehouseID')
            ->leftJoin('categories as pt','pt.CategoryID','=','p.ProductTypeID')
            ->leftJoin('categories as pu','pu.CategoryID','=','p.PurityID')
            ->where('i.Status','Available')
            ->select([
                'i.ItemID','i.ItemCode','i.NetGoldWeight','i.LaborCost','i.StonePrice','i.DateAdded',
                'p.ProductName','p.PurityID','p.ProductTypeID',
                'w.WarehouseName','w.WarehouseID',
                'pu.BuyPricePerGram','pu.SellPricePerGram',
            ])
            ->when($warehouseId, fn($qq) => $qq->where('i.WarehouseID','=',$warehouseId))
            ->when($productType, fn($qq) => $qq->where('p.ProductTypeID','=',$productType))
            ->when($purityId,    fn($qq) => $qq->where('p.PurityID','=',$purityId))
            ->orderByDesc('i.ItemID');

        $rows = $q->get()->map(function($r){
            $net = (float)$r->NetGoldWeight;
            $buy = (float)($r->BuyPricePerGram ?? 0);
            $sell= (float)($r->SellPricePerGram ?? 0);
            $labor = (float)$r->LaborCost;
            $stone = (float)$r->StonePrice;
            $r->cost_total = ($net * $buy) + $labor + $stone;             // التكلفة الإجمالية
            $r->sale_estimated = ($net * $sell) + $labor + $stone;        // القيمة البيعية التقديرية
            return $r;
        });

        // Totals
        $totals = [
            'count'        => $rows->count(),
            'net_weight'   => round($rows->sum('NetGoldWeight'), 3),
            'total_cost'   => round($rows->sum('cost_total'), 2),
            'total_sale'   => round($rows->sum('sale_estimated'), 2),
        ];

        // Filters options
        $warehouses   = DB::table('warehouses')->orderByDesc('IsDefault')->orderBy('WarehouseName')->get(['WarehouseID','WarehouseName']);
        $productTypes = DB::table('categories')->where('CategoryType','ProductType')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $purities     = DB::table('categories')->where('CategoryType','Purity')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);

        return view('reports.inventory_current', compact('rows','totals','warehouses','productTypes','purities','warehouseId','productType','purityId'));
    }

    // تقرير حركة صنف (حسب ItemCode)
    public function itemMovement(Request $request): View
    {
        $code = trim((string)$request->query('code',''));
        $item = null; $movements = collect();

        if ($code !== '') {
            $item = DB::table('inventory_items as i')
                ->join('products as p','p.ProductID','=','i.ProductID')
                ->join('warehouses as w','w.WarehouseID','=','i.WarehouseID')
                ->leftJoin('categories as pu','pu.CategoryID','=','p.PurityID')
                ->where('i.ItemCode','=',$code)
                ->select('i.*','p.ProductName','w.WarehouseName','pu.CategoryName as PurityName')
                ->first();

            if ($item) {
                // إضافة الحركة: تاريخ الإضافة
                $movements->push((object) [
                    'type' => 'Added',
                    'date' => $item->DateAdded,
                    'ref'  => null,
                    'note' => 'إضافة للمخزون'
                ]);

                // حركة البيع (إن وجدت)
                $sale = DB::table('transactiondetails as d')
                    ->join('transactions as t','t.TransactionID','=','d.TransactionID')
                    ->where('d.ItemID','=',$item->ItemID)
                    ->where('t.TransactionType','=','Sale')
                    ->select('t.TransactionID','t.TransactionNumber','t.TransactionDate')
                    ->orderBy('t.TransactionDate')
                    ->first();
                if ($sale) {
                    $movements->push((object) [
                        'type' => 'Sold',
                        'date' => $sale->TransactionDate,
                        'ref'  => $sale->TransactionNumber,
                        'note' => 'تم بيع القطعة'
                    ]);
                }

                // حركة الإرجاع (إن وجدت) - مستقبلاً يمكن توسيعها
                $return = DB::table('transactiondetails as d')
                    ->join('transactions as t','t.TransactionID','=','d.TransactionID')
                    ->where('d.ItemID','=',$item->ItemID)
                    ->where('t.TransactionType','=','SaleReturn')
                    ->select('t.TransactionID','t.TransactionNumber','t.TransactionDate')
                    ->orderBy('t.TransactionDate')
                    ->first();
                if ($return) {
                    $movements->push((object) [
                        'type' => 'Returned',
                        'date' => $return->TransactionDate,
                        'ref'  => $return->TransactionNumber,
                        'note' => 'مرتجع بيع'
                    ]);
                }
            }
        }

        return view('reports.item_movement', [
            'queryCode' => $code,
            'item'      => $item,
            'movements' => $movements,
        ]);
    }

    // تقرير كشف حساب (مُتكامل مع الفلاتر + ملخص/تفاصيل + GL fallback)
    public function accountStatement(Request $request): View
    {
        // Inputs
        $summaryOnly = $request->boolean('summary_only');
        // Accept accountId from query or route param
        $routeAccountId = $request->route('accountId');
        $accountId   = $request->query('account_id', $routeAccountId);
        $balanceType = $request->query('balance_type'); // debit | credit | null
        $currency    = $request->query('currency');     // حالياً للمستقبل (GL لا يملك عملة)
        $dateType    = $request->query('date_type', 'day');
        $singleDate  = $request->query('single_date');
        $fromInput   = $request->query('from_date');
        $toInput     = $request->query('to_date');
        $monthDate   = $request->query('month_date');
        $yearDate    = $request->query('year_date');

        // Resolve date range (explicit periods use values coming from the UI)
        $today = now()->toDateString();
        switch ($dateType) {
            case 'period':
            case 'range':
                $from = $fromInput ?: now()->startOfMonth()->toDateString();
                $to   = $toInput   ?: $today;
                break;
            case 'week':
                $base = $singleDate ? Carbon::parse($singleDate) : now();
                $from = $base->copy()->startOfWeek()->toDateString();
                $to   = $base->copy()->endOfWeek()->toDateString();
                break;
            case 'month':
                $month = $monthDate ? Carbon::parse($monthDate . '-01') : now()->copy()->startOfMonth();
                $from = $month->copy()->startOfMonth()->toDateString();
                $to   = $month->copy()->endOfMonth()->toDateString();
                break;
            case 'year':
                $year = $yearDate ? Carbon::createFromDate((int)$yearDate, 1, 1) : now()->copy()->startOfYear();
                $from = $year->copy()->startOfYear()->toDateString();
                $to   = $year->copy()->endOfYear()->toDateString();
                break;
            case 'day':
                $d = $singleDate ?: $today;
                $from = $d; $to = $d;
                break;
            default:
                $from = now()->startOfMonth()->toDateString();
                $to   = $today;
                break;
        }

        $hasGL = \Schema::hasTable('gl_entries') && \Schema::hasTable('gl_entry_lines');

        // Build accounts list and group by type so the UI can show customers, suppliers, cashboxes, etc.
        $accountsQuery = DB::table('accounts')->orderBy('AccountName');
        if (Schema::hasColumn('accounts','AccountType')) {
            $accountsList = $accountsQuery->get(['AccountID','AccountName','AccountType']);
        } else {
            $accountsList = $accountsQuery->get(['AccountID','AccountName']);
            // Add AccountType=null to keep grouping stable
            $accountsList->transform(function($a){ $a->AccountType = null; return $a; });
        }
        $accountsByType = $accountsList->groupBy('AccountType');

        // Summary view (multiple accounts)
        if ($summaryOnly) {
            if ($hasGL) {
                // Opening before from
                $openSub = DB::table('gl_entry_lines as gel')
                    ->join('gl_entries as ge', 'ge.id', '=', 'gel.entry_id')
                    ->where('ge.status', 'posted')
                    ->whereDate('ge.entry_date', '<', $from)
                    ->selectRaw('gel.account_id as AccountID, SUM(gel.debit - gel.credit) as opening')
                    ->groupBy('gel.account_id');

                // Period within [from, to]
                $perSub = DB::table('gl_entry_lines as gel')
                    ->join('gl_entries as ge', 'ge.id', '=', 'gel.entry_id')
                    ->where('ge.status', 'posted')
                    ->whereBetween('ge.entry_date', [$from, $to])
                    ->selectRaw('gel.account_id as AccountID, SUM(gel.debit) as debit, SUM(gel.credit) as credit')
                    ->groupBy('gel.account_id');

                $summaryRows = DB::table('accounts as a')
                    ->leftJoinSub($openSub, 'o', fn($j) => $j->on('o.AccountID','=','a.AccountID'))
                    ->leftJoinSub($perSub, 'p', fn($j) => $j->on('p.AccountID','=','a.AccountID'))
                    ->selectRaw('a.AccountID, a.AccountName, COALESCE(o.opening,0) as opening, COALESCE(p.debit,0) as debit, COALESCE(p.credit,0) as credit')
                    ->orderBy('a.AccountName')
                    ->get()
                    ->map(function($r){
                        $r->closing = (float)$r->opening + ((float)$r->debit - (float)$r->credit);
                        $cl = (float) $r->closing;
                        // Show only net side per account to avoid displaying both debit and credit simultaneously
                        $r->debit_display = $cl > 0 ? abs($cl) : 0.0;
                        $r->credit_display = $cl < 0 ? abs($cl) : 0.0;
                        return $r;
                    });

                // If GL exists but has no lines in-period at all, fallback to legacy summary
                $glPeriodHasAny = DB::table('gl_entry_lines as gel')
                    ->join('gl_entries as ge','ge.id','=','gel.entry_id')
                    ->where('ge.status','posted')
                    ->whereBetween('ge.entry_date', [$from,$to])
                    ->exists();

                if (!$glPeriodHasAny) {
                    // Force legacy summary path below
                    $hasGL = false;
                }
            } 
            if (!$hasGL) {
                // Fallback without GL: aggregate from transactions + payments
                $salesBefore = DB::table('transactions')
                    ->where('TransactionType','Sale')
                    ->whereDate('TransactionDate','<',$from)
                    ->groupBy('AccountID')
                    ->selectRaw('AccountID, SUM(TotalAmount) as amt');
                $creditsBefore = DB::table('transactions')
                    ->whereIn('TransactionType',["Purchase","Expense","ScrapPurchase"]) 
                    ->whereDate('TransactionDate','<',$from)
                    ->groupBy('AccountID')
                    ->selectRaw('AccountID, SUM(TotalAmount) as amt');
                $payInBefore = DB::table('payments')
                    ->whereDate('PaymentDate','<',$from)
                    ->groupBy('ToAccountID')
                    ->selectRaw('ToAccountID as AccountID, SUM(Amount) as amt');
                $payOutBefore = DB::table('payments')
                    ->whereDate('PaymentDate','<',$from)
                    ->groupBy('FromAccountID')
                    ->selectRaw('FromAccountID as AccountID, SUM(Amount) as amt');

                $openingAgg = DB::table('accounts as a')
                    ->leftJoinSub($salesBefore,'s',fn($j)=>$j->on('s.AccountID','=','a.AccountID'))
                    ->leftJoinSub($creditsBefore,'c',fn($j)=>$j->on('c.AccountID','=','a.AccountID'))
                    ->leftJoinSub($payInBefore,'pi',fn($j)=>$j->on('pi.AccountID','=','a.AccountID'))
                    ->leftJoinSub($payOutBefore,'po',fn($j)=>$j->on('po.AccountID','=','a.AccountID'))
                    ->selectRaw('a.AccountID, a.AccountName, COALESCE(s.amt,0)+COALESCE(pi.amt,0)-COALESCE(c.amt,0)-COALESCE(po.amt,0) as opening');

                $salesPer = DB::table('transactions')
                    ->where('TransactionType','Sale')
                    ->whereBetween('TransactionDate', [$from,$to])
                    ->groupBy('AccountID')
                    ->selectRaw('AccountID, SUM(TotalAmount) as debit');
                $creditsPer = DB::table('transactions')
                    ->whereIn('TransactionType',["Purchase","Expense","ScrapPurchase"]) 
                    ->whereBetween('TransactionDate', [$from,$to])
                    ->groupBy('AccountID')
                    ->selectRaw('AccountID, SUM(TotalAmount) as credit');
                $payInPer = DB::table('payments')
                    ->whereBetween('PaymentDate', [$from,$to])
                    ->groupBy('ToAccountID')
                    ->selectRaw('ToAccountID as AccountID, SUM(Amount) as debit');
                $payOutPer = DB::table('payments')
                    ->whereBetween('PaymentDate', [$from,$to])
                    ->groupBy('FromAccountID')
                    ->selectRaw('FromAccountID as AccountID, SUM(Amount) as credit');

                $summaryRows = DB::table('accounts as a')
                    ->leftJoinSub($openingAgg,'o',fn($j)=>$j->on('o.AccountID','=','a.AccountID'))
                    ->leftJoinSub($salesPer,'sd',fn($j)=>$j->on('sd.AccountID','=','a.AccountID'))
                    ->leftJoinSub($payInPer,'pid',fn($j)=>$j->on('pid.AccountID','=','a.AccountID'))
                    ->leftJoinSub($creditsPer,'sc',fn($j)=>$j->on('sc.AccountID','=','a.AccountID'))
                    ->leftJoinSub($payOutPer,'poc',fn($j)=>$j->on('poc.AccountID','=','a.AccountID'))
                    ->selectRaw('a.AccountID, a.AccountName, COALESCE(o.opening,0) as opening, COALESCE(sd.debit,0)+COALESCE(pid.debit,0) as debit, COALESCE(sc.credit,0)+COALESCE(poc.credit,0) as credit')
                    ->orderBy('a.AccountName')
                    ->get()
                    ->map(function($r){ $r->closing = (float)$r->opening + ((float)$r->debit - (float)$r->credit); return $r; });
            }

            // Filter by balance type if requested
            if ($balanceType === 'debit') {
                $summaryRows = $summaryRows->filter(fn($r) => (float)$r->closing > 0)->values();
            } elseif ($balanceType === 'credit') {
                $summaryRows = $summaryRows->filter(fn($r) => (float)$r->closing < 0)->values();
            }

            $summaryTotals = [
                'opening' => round($summaryRows->sum('opening'), 2),
                'debit'   => round($summaryRows->sum('debit'), 2),
                'credit'  => round($summaryRows->sum('credit'), 2),
                'closing' => round($summaryRows->sum('closing'), 2),
            ];

            return view('reports.account_statement', [
                'accounts'       => $accountsList,
                'accountsByType' => $accountsByType,
                'account'        => null,
                'accountId'      => null,
                'from'           => $from,
                'to'             => $to,
                'dateType'       => $dateType,
                'summaryOnly'    => true,
                'summaryRows'    => $summaryRows,
                'summaryTotals'  => $summaryTotals,
            ]);
        }

        // Detailed view (single account)
        $opening = 0.0; $rows = collect(); $account = null; $debitTotal = 0.0; $creditTotal = 0.0; $closing = 0.0;

        if ($accountId) {
            $account = DB::table('accounts')
                ->select([
                    'AccountID',
                    'AccountName',
                    'AccountType',
                    'ParentAccountID',
                    'is_group',
                ])
                ->where('AccountID', $accountId)
                ->first();

            // Determine if this is a liability account type (to adjust balance sign)
            $isLiability = false;
            if ($account && Schema::hasColumn('accounts', 'AccountType')) {
                $isLiability = in_array($account->AccountType, ['Supplier', 'Customer', 'Payable', 'Receivable']);
            }

            // Build account IDs set including all descendants if this is a group
            $accountIds = [$accountId];
            $added = true;
            while ($added) {
                $children = DB::table('accounts')
                    ->whereIn('ParentAccountID', $accountIds)
                    ->pluck('AccountID')
                    ->toArray();
                $before = count($accountIds);
                $accountIds = array_values(array_unique(array_merge($accountIds, $children)));
                $added = count($accountIds) > $before;
            }

            if ($hasGL) {
                // Opening from GL before from
                $openingGL = (float) DB::table('gl_entry_lines as gel')
                    ->join('gl_entries as ge','ge.id','=','gel.entry_id')
                    ->where('ge.status','posted')
                    ->whereIn('gel.account_id', $accountIds)
                    ->whereDate('ge.entry_date','<',$from)
                    ->sum(DB::raw('gel.debit - gel.credit'));
                // Adjust for liability accounts
                $opening = $isLiability ? -$openingGL : $openingGL;

                // Rows from GL in-period with operation type detection
                $rows = DB::table('gl_entry_lines as gel')
                    ->join('gl_entries as ge','ge.id','=','gel.entry_id')
                    ->where('ge.status','posted')
                    ->whereIn('gel.account_id', $accountIds)
                    ->whereBetween('ge.entry_date', [$from, $to])
                    ->orderBy('ge.entry_date')
                    ->orderBy('ge.id')
                    ->orderBy('gel.id')
                    ->selectRaw('ge.entry_date as date, COALESCE(ge.entry_no, ge.id) as ref, COALESCE(ge.description, "قيد يومي") as `desc`, gel.debit as debit, gel.credit as credit, ge.source_type, ge.source_id')
                    ->get()
                    ->map(function($r){
                        $r->debit = (float) $r->debit;
                        $r->credit = (float) $r->credit;

                        // Detect operation type based on source or description
                        $r->operation_type = 'general';
                        if (isset($r->source_type)) {
                            switch ($r->source_type) {
                                case 'receipt_voucher':
                                case 'voucher_receipt':
                                    $r->operation_type = 'receipt';
                                    // تحسين الوصف ليتضمن رقم السند
                                    if (!empty($r->ref) && $r->ref !== $r->source_id) {
                                        $r->desc = "سند قبض رقم {$r->ref} - " . ($r->desc ?? 'قبض نقدي');
                                    }
                                    break;
                                case 'payment_voucher':
                                case 'voucher_payment':
                                    $r->operation_type = 'payment';
                                    // تحسين الوصف ليتضمن رقم السند
                                    if (!empty($r->ref) && $r->ref !== $r->source_id) {
                                        $r->desc = "سند صرف رقم {$r->ref} - " . ($r->desc ?? 'صرف نقدي');
                                    }
                                    break;
                                case 'sale':
                                    $r->operation_type = 'sale';
                                    break;
                                case 'purchase':
                                    $r->operation_type = 'purchase';
                                    break;
                            }
                        } else {
                            // Fallback: detect from description
                            $desc = strtolower($r->desc ?? '');
                            if (strpos($desc, 'سند قبض') !== false || strpos($desc, 'receipt') !== false) {
                                $r->operation_type = 'receipt';
                            } elseif (strpos($desc, 'سند صرف') !== false || strpos($desc, 'payment') !== false) {
                                $r->operation_type = 'payment';
                            } elseif (strpos($desc, 'مبيعات') !== false || strpos($desc, 'sale') !== false) {
                                $r->operation_type = 'sale';
                            } elseif (strpos($desc, 'مشتريات') !== false || strpos($desc, 'purchase') !== false) {
                                $r->operation_type = 'purchase';
                            }
                        }

                        return $r;
                    });

                $debitTotal = (float) $rows->sum('debit');
                $creditTotal = (float) $rows->sum('credit');

                // Per-account fallback to legacy if no GL lines found in period
                if ($rows->isEmpty()) {
                    // Opening from legacy (transactions + payments)
                    $salesBefore = (float) DB::table('transactions')
                        ->where('TransactionType','Sale')
                        ->whereIn('AccountID',$accountIds)
                        ->whereDate('TransactionDate','<',$from)
                        ->sum('TotalAmount');
                    $creditsBefore = (float) DB::table('transactions')
                        ->whereIn('TransactionType',["Purchase","Expense","ScrapPurchase"]) 
                        ->whereIn('AccountID',$accountIds)
                        ->whereDate('TransactionDate','<',$from)
                        ->sum('TotalAmount');
                    $payInBefore = (float) DB::table('payments')
                        ->whereIn('ToAccountID',$accountIds)
                        ->whereDate('PaymentDate','<',$from)
                        ->sum('Amount');
                    $payOutBefore = (float) DB::table('payments')
                        ->whereIn('FromAccountID',$accountIds)
                        ->whereDate('PaymentDate','<',$from)
                        ->sum('Amount');
                    $openingLegacy = ($salesBefore + $payInBefore) - ($creditsBefore + $payOutBefore);
                    // Adjust for liability accounts
                    $opening = $isLiability ? -$openingLegacy : $openingLegacy;

                    // In-period rows (legacy)
                    $txRows = DB::table('transactions')
                        ->whereIn('AccountID',$accountIds)
                        ->whereBetween('TransactionDate', [$from,$to])
                        ->select('TransactionDate','TransactionNumber','TransactionType','TotalAmount')
                        ->get()
                        ->map(function($t){
                            $debit = 0.0; $credit = 0.0; $desc='';
                            if ($t->TransactionType === 'Sale') { $debit = (float)$t->TotalAmount; $desc='فاتورة بيع'; }
                            elseif (in_array($t->TransactionType,['Purchase','ScrapPurchase'])) { $credit = (float)$t->TotalAmount; $desc='فاتورة شراء'; }
                            elseif ($t->TransactionType === 'Expense') { $credit = (float)$t->TotalAmount; $desc='سند مصروف'; }
                            return (object) [
                                'date' => $t->TransactionDate,
                                'ref'  => $t->TransactionNumber,
                                'desc' => $desc,
                                'debit'=> $debit,
                                'credit'=>$credit,
                            ];
                        });

                    $payRows = DB::table('payments')
                        ->whereBetween('PaymentDate', [$from,$to])
                        ->where(function($q) use($accountIds){
                            $q->whereIn('FromAccountID',$accountIds)->orWhereIn('ToAccountID',$accountIds);
                        })
                        ->select('PaymentDate','PaymentNumber','FromAccountID','ToAccountID','Amount')
                        ->get()
                        ->map(function($p) use($accountIds){
                            // Incoming if this payment's ToAccount is in the selected set (group-aware)
                            $incoming = in_array((int)$p->ToAccountID, array_map('intval',$accountIds), true);
                            return (object) [
                                'date' => $p->PaymentDate,
                                'ref'  => $p->PaymentNumber,
                                'desc' => $incoming ? 'سند قبض' : 'سند دفع',
                                'debit'=> $incoming ? (float)$p->Amount : 0.0,
                                'credit'=> $incoming ? 0.0 : (float)$p->Amount,
                            ];
                        });

                    $rows = $txRows->merge($payRows)
                        ->sortBy('date')
                        ->values();

                    $debitTotal = (float) $rows->sum('debit');
                    $creditTotal = (float) $rows->sum('credit');
                }
            } else {
                // Opening from legacy (transactions + payments)
                $salesBefore = (float) DB::table('transactions')
                    ->where('TransactionType','Sale')
                    ->where('AccountID',$accountId)
                    ->whereDate('TransactionDate','<',$from)
                    ->sum('TotalAmount');
                $creditsBefore = (float) DB::table('transactions')
                    ->whereIn('TransactionType',["Purchase","Expense","ScrapPurchase"]) 
                    ->where('AccountID',$accountId)
                    ->whereDate('TransactionDate','<',$from)
                    ->sum('TotalAmount');
                $payInBefore = (float) DB::table('payments')
                    ->where('ToAccountID',$accountId)
                    ->whereDate('PaymentDate','<',$from)
                    ->sum('Amount');
                $payOutBefore = (float) DB::table('payments')
                    ->where('FromAccountID',$accountId)
                    ->whereDate('PaymentDate','<',$from)
                    ->sum('Amount');
                $openingLegacy2 = ($salesBefore + $payInBefore) - ($creditsBefore + $payOutBefore);
                // Adjust for liability accounts
                $opening = $isLiability ? -$openingLegacy2 : $openingLegacy2;

                // In-period rows
                $txRows = DB::table('transactions')
                    ->where('AccountID',$accountId)
                    ->whereBetween('TransactionDate', [$from,$to])
                    ->select('TransactionDate','TransactionNumber','TransactionType','TotalAmount')
                    ->get()
                    ->map(function($t){
                        $debit = 0.0; $credit = 0.0; $desc=''; $operationType = 'general';
                        if ($t->TransactionType === 'Sale') {
                            $debit = (float)$t->TotalAmount;
                            $desc = "فاتورة بيع رقم {$t->TransactionNumber}";
                            $operationType = 'sale';
                        }
                        elseif (in_array($t->TransactionType,['Purchase','ScrapPurchase'])) {
                            $credit = (float)$t->TotalAmount;
                            $desc = "فاتورة شراء رقم {$t->TransactionNumber}";
                            $operationType = 'purchase';
                        }
                        elseif ($t->TransactionType === 'Expense') {
                            $credit = (float)$t->TotalAmount;
                            $desc = "سند مصروف رقم {$t->TransactionNumber}";
                            $operationType = 'expense';
                        }
                        return (object) [
                            'date' => $t->TransactionDate,
                            'ref'  => $t->TransactionNumber,
                            'desc' => $desc,
                            'debit'=> $debit,
                            'credit'=>$credit,
                            'operation_type' => $operationType,
                        ];
                    });

                $payRows = DB::table('payments')
                    ->whereBetween('PaymentDate', [$from,$to])
                    ->where(function($q) use($accountId){
                        $q->where('FromAccountID',$accountId)->orWhere('ToAccountID',$accountId);
                    })
                    ->select('PaymentDate','PaymentNumber','FromAccountID','ToAccountID','Amount','Description')
                    ->get()
                    ->map(function($p) use($accountId){
                        // Correct direction: incoming if ToAccount is the selected account
                        $incoming = ((int)$p->ToAccountID === (int)$accountId);
                        $operationType = $incoming ? 'receipt' : 'payment';

                        // تحسين الوصف ليتضمن رقم السند ونوع العملية
                        if ($incoming) {
                            $description = "سند قبض رقم {$p->PaymentNumber} - " . ($p->Description ?: 'قبض نقدي');
                        } else {
                            $description = "سند صرف رقم {$p->PaymentNumber} - " . ($p->Description ?: 'صرف نقدي');
                        }

                        return (object) [
                            'date' => $p->PaymentDate,
                            'ref'  => $p->PaymentNumber,
                            'desc' => $description,
                            'debit'=> $incoming ? (float)$p->Amount : 0.0,
                            'credit'=> $incoming ? 0.0 : (float)$p->Amount,
                            'operation_type' => $operationType,
                        ];
                    });

                // Add vouchers data
                $voucherRows = DB::table('vouchers')
                    ->whereBetween('date', [$from,$to])
                    ->where('account_id', $accountId)
                    ->where('status', 'active')
                    ->select('date','voucher_number','voucher_type','amount','description','received_from','paid_to')
                    ->get()
                    ->map(function($v){
                        $isReceipt = ($v->voucher_type === 'receipt');

                        // تحسين الوصف ليتضمن رقم السند ونوع العملية
                        if ($isReceipt) {
                            $description = "سند قبض رقم {$v->voucher_number} - " . ($v->description ?: "قبض من {$v->received_from}");
                        } else {
                            $description = "سند صرف رقم {$v->voucher_number} - " . ($v->description ?: "صرف إلى {$v->paid_to}");
                        }

                        return (object) [
                            'date' => $v->date,
                            'ref'  => $v->voucher_number,
                            'desc' => $description,
                            'debit'=> $isReceipt ? (float)$v->amount : 0.0,
                            'credit'=> $isReceipt ? 0.0 : (float)$v->amount,
                            'operation_type' => $v->voucher_type,
                        ];
                    });

                $rows = $txRows->merge($payRows)->merge($voucherRows)
                    ->sortBy('date')
                    ->values();

                $debitTotal = (float) $rows->sum('debit');
                $creditTotal = (float) $rows->sum('credit');
            }

            // Running balance (adjusted for account type)
            $running = $opening;
            $rows = $rows->map(function($r) use (&$running, $isLiability){
                $delta = (float)$r->debit - (float)$r->credit;
                // For liability accounts, invert the sign
                if ($isLiability) {
                    $delta = -$delta;
                }
                $running += $delta;
                $r->balance = $running;
                return $r;
            });

            $closing = $rows->last()->balance ?? $opening;
        }

        return view('reports.account_statement', [
            'accounts'       => $accountsList,
            'accountsByType' => $accountsByType,
            'account'        => $account,
            'accountId'      => $accountId,
            'from'           => $from,
            'to'             => $to,
            'dateType'       => $dateType,
            'summaryOnly'    => false,
            'opening'        => $opening,
            'rows'           => $rows,
            'totalDebit'     => round($debitTotal, 2),
            'totalCredit'    => round($creditTotal, 2),
            'closing'        => round($closing, 2),
        ]);
    }

    // تقرير الأرباح والخسائر
    public function profitLoss(Request $request): View
    {
        $from = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to   = $request->query('to', now()->format('Y-m-d'));

        // Revenues
        $revenues = (float) DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($q)=>$q->whereDate('t.TransactionDate','>=',$from))
            ->when($to, fn($q)=>$q->whereDate('t.TransactionDate','<=',$to))
            ->sum('d.LineTotal');

        // COGS components
        $goldCost = (float) DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($q)=>$q->whereDate('t.TransactionDate','>=',$from))
            ->when($to, fn($q)=>$q->whereDate('t.TransactionDate','<=',$to))
            ->sum(DB::raw('d.Weight * d.GoldPricePerGram'));

        $laborCost = (float) DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($q)=>$q->whereDate('t.TransactionDate','>=',$from))
            ->when($to, fn($q)=>$q->whereDate('t.TransactionDate','<=',$to))
            ->sum('d.LaborCost');

        $stoneCost = (float) DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->where('t.TransactionType','Sale')
            ->when($from, fn($q)=>$q->whereDate('t.TransactionDate','>=',$from))
            ->when($to, fn($q)=>$q->whereDate('t.TransactionDate','<=',$to))
            ->sum('d.StonePrice');

        $cogs = $goldCost + $laborCost + $stoneCost;
        $gross = $revenues - $cogs;

        // Expenses (from transactions table)
        $expenses = (float) DB::table('transactions')
            ->where('TransactionType','Expense')
            ->when($from, fn($q)=>$q->whereDate('TransactionDate','>=',$from))
            ->when($to, fn($q)=>$q->whereDate('TransactionDate','<=',$to))
            ->sum('TotalAmount');

        $net = $gross - $expenses;

        return view('reports.profit_loss', compact('from','to','revenues','goldCost','laborCost','stoneCost','cogs','gross','expenses','net'));
    }
}