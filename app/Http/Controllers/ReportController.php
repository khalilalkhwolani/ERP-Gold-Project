<?php

namespace App\Http\Controllers;

use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class ReportController extends Controller
{
    // تقرير المبيعات (إجماليات حسب اليوم والعملة)
    public function sales(Request $request): View
    {
        $from       = $request->query('from');
        $to         = $request->query('to');
        $group      = $request->query('group', 'day'); // day|week|month
        $currencyId = $request->query('currency_id');

        // Period format based on group (as raw SQL string)
        $periodSql = match ($group) {
            'week'  => "DATE_FORMAT(t.TransactionDate, '%x-أسبوع %v')",
            'month' => "DATE_FORMAT(t.TransactionDate, '%Y-%m')",
            default => "DATE(t.TransactionDate)",
        };

        // Main grouped rows
        $q = DB::table('transactions as t')
            ->select([
                DB::raw("$periodSql as period"),
                't.CurrencyID',
                DB::raw("SUM(CASE WHEN t.TransactionType='Sale' THEN t.TotalAmount ELSE 0 END) as sales_total"),
                DB::raw("SUM(CASE WHEN t.TransactionType='SaleReturn' THEN ABS(t.TotalAmount) ELSE 0 END) as returns_total"),
                DB::raw("SUM(CASE WHEN t.TransactionType in ('Sale','SaleReturn') THEN 1 ELSE 0 END) as invoice_count"),
            ])
            ->whereIn('t.TransactionType', ['Sale','SaleReturn'])
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate', '>=', $from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate', '<=', $to))
            ->when($currencyId, fn($qq) => $qq->where('t.CurrencyID', '=', $currencyId))
            ->groupBy(DB::raw($periodSql),'t.CurrencyID')
            ->orderByDesc('period');

        $rows = $q->get()->map(function($r){
            $r->currency_name = DB::table('currencies')->where('CurrencyID',$r->CurrencyID)->value('CurrencyName') ?? $r->CurrencyID;
            return $r;
        });

        // Totals for summary cards
        $totals = [
            'sales_total'   => (float) DB::table('transactions')->where('TransactionType','Sale')
                                   ->when($from, fn($qq) => $qq->whereDate('TransactionDate','>=',$from))
                                   ->when($to,   fn($qq) => $qq->whereDate('TransactionDate','<=',$to))
                                   ->when($currencyId, fn($qq) => $qq->where('CurrencyID', '=', $currencyId))
                                   ->sum('TotalAmount'),
            'returns_total' => (float) DB::table('transactions')->where('TransactionType','SaleReturn')
                                   ->when($from, fn($qq) => $qq->whereDate('TransactionDate','>=',$from))
                                   ->when($to,   fn($qq) => $qq->whereDate('TransactionDate','<=',$to))
                                   ->when($currencyId, fn($qq) => $qq->where('CurrencyID', '=', $currencyId))
                                   ->sum(DB::raw('ABS(TotalAmount)')),
            'invoice_count' => (int) DB::table('transactions')->whereIn('TransactionType', ['Sale','SaleReturn'])
                                   ->when($from, fn($qq) => $qq->whereDate('TransactionDate','>=',$from))
                                   ->when($to,   fn($qq) => $qq->whereDate('TransactionDate','<=',$to))
                                   ->when($currencyId, fn($qq) => $qq->where('CurrencyID', '=', $currencyId))
                                   ->count(),
        ];
        $totals['avg_invoice'] = $totals['invoice_count'] > 0 ? ($totals['sales_total'] - $totals['returns_total']) / $totals['invoice_count'] : 0;

        // Top/Low products (by qty & amount) within period
        $baseTrans = DB::table('transactions as t')
            ->join('transactiondetails as d','t.TransactionID','=','d.TransactionID')
            ->join('products as p','d.ProductID','=','p.ProductID')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->where('t.TransactionType','Sale');

        $topProducts = (clone $baseTrans)
            ->when($currencyId, fn($qq) => $qq->where('t.CurrencyID', '=', $currencyId))
            ->selectRaw('p.ProductName as product, SUM(d.Quantity) as qty, SUM(d.LineTotal) as amount')
            ->groupBy('p.ProductName')
            ->orderByDesc('qty')
            ->limit(10)
            ->get();

        // By category
        $byCategory = (clone $baseTrans)
            ->when($currencyId, fn($qq) => $qq->where('t.CurrencyID', '=', $currencyId))
            ->join('categories as c','p.CategoryID','=','c.CategoryID')
            ->selectRaw('c.CategoryName as category, SUM(d.Quantity) as qty, SUM(d.LineTotal) as amount')
            ->groupBy('c.CategoryName')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        // By customer (AccountID as customer)
        $byCustomer = DB::table('transactions as t')
            ->leftJoin('accounts as a','t.AccountID','=','a.AccountID')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->when($currencyId, fn($qq) => $qq->where('t.CurrencyID', '=', $currencyId))
            ->where('t.TransactionType','Sale')
            ->selectRaw('COALESCE(a.AccountName, CONCAT("حساب #", t.AccountID)) as customer, COUNT(*) as cnt, SUM(t.TotalAmount) as amount')
            ->groupBy('customer')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        // By user
        $byUser = DB::table('transactions as t')
            ->leftJoin('users as u','t.UserID','=','u.UserID')
            ->when($from, fn($qq) => $qq->whereDate('t.TransactionDate','>=',$from))
            ->when($to,   fn($qq) => $qq->whereDate('t.TransactionDate','<=',$to))
            ->when($currencyId, fn($qq) => $qq->where('t.CurrencyID', '=', $currencyId))
            ->whereIn('t.TransactionType',['Sale','SaleReturn'])
            ->selectRaw('COALESCE(u.FullName, CONCAT("مستخدم #", t.UserID)) as user, COUNT(*) as cnt, SUM(CASE WHEN t.TransactionType="Sale" THEN t.TotalAmount ELSE -ABS(t.TotalAmount) END) as amount')
            ->groupBy('user')
            ->orderByDesc('amount')
            ->limit(10)
            ->get();

        // Exports
        if ($request->query('export') === 'csv') {
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="sales_report.csv"',
            ];
            $callback = function() use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['period','currency','invoice_count','sales_total','returns_total']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r->period, $r->currency_name, $r->invoice_count, $r->sales_total, $r->returns_total]);
                }
                fclose($out);
            };
            return response()->stream($callback, 200, $headers);
        }
        if ($request->query('export') === 'xlsx') {
            // بسيط: نصدر CSV بامتداد xlsx لسهولة الآن (يمكن إضافة مكتبة لاحقاً)
            $headers = [
                'Content-Type' => 'text/csv; charset=UTF-8',
                'Content-Disposition' => 'attachment; filename="sales_report.xlsx"',
            ];
            $callback = function() use ($rows) {
                $out = fopen('php://output', 'w');
                fputcsv($out, ['period','currency','invoice_count','sales_total','returns_total']);
                foreach ($rows as $r) {
                    fputcsv($out, [$r->period, $r->currency_name, $r->invoice_count, $r->sales_total, $r->returns_total]);
                }
                fclose($out);
            };
            return response()->stream($callback, 200, $headers);
        }

        return view('reports.sales', [
            'rows'       => $rows,
            'from'       => $from,
            'to'         => $to,
            'totals'     => $totals,
            'topProducts'=> $topProducts,
            'byCategory' => $byCategory,
            'byCustomer' => $byCustomer,
            'byUser'     => $byUser,
        ]);
    }

    // تقرير المخزون (إجماليات الوزن والعدد حسب الصنف)
    public function inventory(): View
    {
        $hasWeight = Schema::hasColumn('products', 'StockByWeight');

        $rows = DB::table('products')
            ->join('categories', 'products.CategoryID', '=', 'categories.CategoryID')
            ->select([
                'categories.CategoryName as category',
                DB::raw('SUM(products.StockByUnit) as units'),
            ])
            ->when($hasWeight, function($q){
                $q->addSelect(DB::raw('SUM(products.StockByWeight) as weight'));
            })
            ->groupBy('categories.CategoryName')
            ->orderBy('categories.CategoryName')
            ->get();

        return view('reports.inventory', compact('rows'));
    }
}