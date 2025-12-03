<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Traits\ReportsHelperTrait;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class SalesReportsController extends Controller
{
    use ReportsHelperTrait;

    /**
     * تقرير المبيعات اليومية/الدورية (قائمة فواتير)
     */
    public function sales(Request $request): View
    {
        $from      = $request->query('from', now()->startOfMonth()->format('Y-m-d'));
        $to        = $request->query('to', now()->format('Y-m-d'));
        $userId    = $request->query('user_id');
        $accountId = $request->query('account_id');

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

        $users    = $this->getUsers();
        $accounts = $this->getCustomers();

        return view('reports.sales', compact('rows','totals','users','accounts','from','to','userId','accountId'));
    }

    /**
     * تقرير مبيعات الأصناف
     */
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

    /**
     * تقرير مبيعات العملاء
     */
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
}
