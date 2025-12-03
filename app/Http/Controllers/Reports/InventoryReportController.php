<?php

namespace App\Http\Controllers\Reports;

use App\Http\Controllers\Controller;
use App\Http\Controllers\Reports\Traits\ReportsHelperTrait;
use App\Models\Product;
use App\Models\InventoryItem;
use App\Models\TransactionDetail;
use App\Models\Warehouse;
use App\Models\Category;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryReportController extends Controller
{
    use ReportsHelperTrait;
    public function current(Request $request)
    {
        $warehouseId = $request->integer('warehouse_id');
        $productType = $request->integer('product_type');
        $purityId    = $request->integer('purity_id');

        $warehouses  = $this->getWarehouses();
        $productTypes = $this->getProductTypes();
        $purities     = $this->getPurities();

        $q = DB::table('inventory_items as ii')
            ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
            ->leftJoin('warehouses as w', 'w.WarehouseID', '=', 'ii.WarehouseID')
            ->where('ii.Status', 'Available')
            ->select([
                'ii.ItemID','ii.ItemCode','ii.ProductID','ii.WarehouseID',
                DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight,0)) as NetGoldWeight'),
                'ii.LaborCost','ii.StonePrice','p.ProductName','w.WarehouseName',
            ]);

        if ($warehouseId) { $q->where('ii.WarehouseID', $warehouseId); }
        if ($productType) { $q->where('p.ProductTypeID', $productType); }
        if ($purityId)    { $q->where('p.PurityID', $purityId); }

        $rows = $q->orderBy('ii.ItemID','desc')->get()->map(function($r){
            $cost = (float)($r->LaborCost ?? 0) + (float)($r->StonePrice ?? 0);
            $sale = $cost;
            $r->cost_total = $cost;
            $r->sale_estimated = $sale;
            return $r;
        });

        $aggregateQuery = DB::table('inventory_items as ii')
            ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
            ->where('ii.Status', 'Available')
            ->selectRaw('
                COUNT(ii.ItemID) as count,
                SUM(ii.TotalWeight - COALESCE(ii.StoneWeight,0)) as net_weight,
                SUM(COALESCE(ii.LaborCost,0) + COALESCE(ii.StonePrice,0)) as total_cost,
                SUM(COALESCE(ii.LaborCost,0) + COALESCE(ii.StonePrice,0)) as total_sale
            ');

        if ($warehouseId) { $aggregateQuery->where('ii.WarehouseID', $warehouseId); }
        if ($productType) { $aggregateQuery->where('p.ProductTypeID', $productType); }
        if ($purityId)    { $aggregateQuery->where('p.PurityID', $purityId); }

        $aggregate = $aggregateQuery->first();

        $totals = [
            'count' => (int) ($aggregate->count ?? 0),
            'net_weight' => (float) ($aggregate->net_weight ?? 0),
            'total_cost' => (float) ($aggregate->total_cost ?? 0),
            'total_sale' => (float) ($aggregate->total_sale ?? 0),
        ];

        return view('reports.inventory.current', compact('rows','totals','warehouses','productTypes','purities','warehouseId','productType','purityId'));
    }

    public function movement(Request $request)
    {
        // Filters
        $queryCode      = (string) $request->get('code', '');
        $warehouseId    = $request->integer('warehouse_id');
        $productTypeId  = $request->integer('product_type');
        $purityId       = $request->integer('purity_id');
        $status         = $request->get('status'); // Available, Sold, Returned, Damaged
        $startDate      = $request->get('start_date', now()->startOfMonth()->format('Y-m-d'));
        $endDate        = $request->get('end_date', now()->format('Y-m-d'));

        $warehouses   = $this->getWarehouses();
        $productTypes = $this->getProductTypes();
        $purities     = $this->getPurities();

        // Items search (list)
        $itemsQuery = DB::table('inventory_items as ii')
            ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
            ->leftJoin('warehouses as w', 'w.WarehouseID', '=', 'ii.WarehouseID')
            ->leftJoin('categories as ct', 'ct.CategoryID', '=', 'p.ProductTypeID')
            ->leftJoin('categories as cp', 'cp.CategoryID', '=', 'p.PurityID')
            ->select([
                'ii.ItemID','ii.ItemCode','ii.Status','ii.DateAdded','ii.WarehouseID','ii.ProductID',
                DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight,0)) as NetGoldWeight'),
                'p.ProductName', 'w.WarehouseName',
                DB::raw('COALESCE(cp.CategoryName, p.PurityID) as PurityName'),
                DB::raw('COALESCE(ct.CategoryName, p.ProductTypeID) as ProductTypeName'),
            ]);

        if ($queryCode !== '') { $itemsQuery->where('ii.ItemCode', 'like', "%{$queryCode}%"); }
        if ($warehouseId)       { $itemsQuery->where('ii.WarehouseID', $warehouseId); }
        if ($productTypeId)     { $itemsQuery->where('p.ProductTypeID', $productTypeId); }
        if ($purityId)          { $itemsQuery->where('p.PurityID', $purityId); }
        if ($status)            { $itemsQuery->where('ii.Status', $status); }

        $items = $itemsQuery->orderBy('ii.ItemID','desc')->paginate(15)->withQueryString();

        // Selected item (exact code match) + its movements
        $item = null;
        $movements = collect();

        if ($queryCode !== '') {
            $item = DB::table('inventory_items as ii')
                ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
                ->leftJoin('warehouses as w', 'w.WarehouseID', '=', 'ii.WarehouseID')
                ->leftJoin('categories as purity', 'purity.CategoryID', '=', 'p.PurityID')
                ->where('ii.ItemCode', $queryCode)
                ->select([
                    'ii.*', 'p.ProductName', 'w.WarehouseName',
                    DB::raw('COALESCE(purity.CategoryName, p.PurityID) as PurityName'),
                    DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight,0)) as NetGoldWeight'),
                ])->first();

            if ($item) {
                $raw = DB::table('transactiondetails as td')
                    ->join('transactions as t', 't.TransactionID', '=', 'td.TransactionID')
                    ->where('td.ItemID', $item->ItemID)
                    ->whereBetween('t.TransactionDate', [$startDate, $endDate])
                    ->orderByDesc('t.TransactionDate')
                    ->select([
                        't.TransactionType', 't.TransactionDate', 't.TransactionNumber', 't.Notes'
                    ])->get();

                $movements = $raw->map(function($r){
                    $typeMap = [
                        'Purchase' => 'إضافة',
                        'Sale' => 'بيع',
                        'Transfer' => 'تحويل',
                        'Adjust' => 'تعديل',
                    ];
                    return (object) [
                        'type' => $typeMap[$r->TransactionType] ?? $r->TransactionType,
                        'date' => $r->TransactionDate,
                        'ref'  => $r->TransactionNumber,
                        'note' => $r->Notes,
                    ];
                });
            }
        }

        return view('reports.inventory.movement', compact(
            'item','movements','items','queryCode','startDate','endDate',
            'warehouses','productTypes','purities','warehouseId','productTypeId','purityId','status'
        ));
    }

    /**
     * تقرير أرصدة المخزون الحالي (الجديد)
     */
    public function stockReport(Request $request)
    {
        $warehouseId = $request->get('warehouse_id');
        $productType = $request->get('product_type');
        $karat = $request->get('karat');

        $warehouses = $this->getWarehouses();
        $productTypes = $this->getProductTypes();
        $karats = DB::table('inventory_items as i')
            ->join('products as p', 'i.ProductID', '=', 'p.ProductID')
            ->join('categories as c', 'p.PurityID', '=', 'c.CategoryID')
            ->select('c.CategoryName as karat')
            ->distinct()
            ->whereNotNull('c.CategoryName')
            ->pluck('karat');

        $items = collect();
        $summary = [
            'total_items' => 0,
            'total_weight' => 0,
            'total_cost' => 0,
            'warehouses_count' => 0
        ];

        // جلب البيانات إذا تم تطبيق فلاتر
        if ($request->hasAny(['warehouse_id', 'product_type', 'karat']) || $request->has('show_all')) {
            $query = DB::table('inventory_items as i')
                ->join('products as p', 'i.ProductID', '=', 'p.ProductID')
                ->join('warehouses as w', 'i.WarehouseID', '=', 'w.WarehouseID')
                ->leftJoin('categories as ct', 'p.ProductTypeID', '=', 'ct.CategoryID')
                ->leftJoin('categories as c', 'p.PurityID', '=', 'c.CategoryID')
                ->select(
                    'i.ItemID as item_id',
                    'i.ItemCode as barcode',
                    'p.ProductName as product_name',
                    DB::raw('COALESCE(ct.CategoryName, p.ProductTypeID) as product_type'),
                    'w.WarehouseName as warehouse_name',
                    'c.CategoryName as karat',
                    DB::raw('(i.TotalWeight - COALESCE(i.StoneWeight,0)) as net_weight'),
                    DB::raw('(COALESCE(i.LaborCost,0) + COALESCE(i.StonePrice,0)) as cost_price')
                )
                ->where('i.Status', 'Available');

            // تطبيق الفلاتر
            if ($warehouseId) {
                $query->where('i.WarehouseID', $warehouseId);
            }

            if ($productType) {
                $query->where('ct.CategoryName', $productType);
            }

            if ($karat) {
                $query->where('c.CategoryName', $karat);
            }

            $items = $query->get();

            $summaryQuery = DB::table('inventory_items as i')
                ->join('products as p', 'i.ProductID', '=', 'p.ProductID')
                ->join('warehouses as w', 'i.WarehouseID', '=', 'w.WarehouseID')
                ->leftJoin('categories as ct', 'p.ProductTypeID', '=', 'ct.CategoryID')
                ->leftJoin('categories as c', 'p.PurityID', '=', 'c.CategoryID')
                ->where('i.Status', 'Available')
                ->selectRaw('
                    COUNT(i.ItemID) as total_items,
                    SUM(i.TotalWeight - COALESCE(i.StoneWeight,0)) as total_weight,
                    SUM(COALESCE(i.LaborCost,0) + COALESCE(i.StonePrice,0)) as total_cost,
                    COUNT(DISTINCT w.WarehouseID) as warehouses_count
                ');

            if ($warehouseId) { $summaryQuery->where('i.WarehouseID', $warehouseId); }
            if ($productType) { $summaryQuery->where('ct.CategoryName', $productType); }
            if ($karat) { $summaryQuery->where('c.CategoryName', $karat); }

            $summaryData = $summaryQuery->first();

            $summary = [
                'total_items' => (int) ($summaryData->total_items ?? 0),
                'total_weight' => (float) ($summaryData->total_weight ?? 0),
                'total_cost' => (float) ($summaryData->total_cost ?? 0),
                'warehouses_count' => (int) ($summaryData->warehouses_count ?? 0)
            ];
        }

        return view('reports.inventory_stock', compact(
            'items', 'summary', 'warehouses', 'productTypes', 'karats'
        ));
    }

    /**
     * تقرير حركة المخزون المفصل (الجديد)
     */
    public function movementReport(Request $request)
    {
        $barcode = $request->get('barcode');
        $productId = $request->get('product_id');
        $fromDate = $request->get('from_date', date('Y-m-01'));
        $toDate = $request->get('to_date', date('Y-m-d'));

        // جلب قائمة المنتجات للفلتر
        $products = DB::table('products')
            ->select('ProductID as id', 'ProductName as name')
            ->get();

        $movements = collect();

        if ($request->hasAny(['barcode', 'product_id', 'from_date', 'to_date'])) {
            $baseQuery = DB::table('inventory_items as i')
                ->join('products as p', 'i.ProductID', '=', 'p.ProductID')
                ->leftJoin('categories as c', 'p.PurityID', '=', 'c.CategoryID')
                ->leftJoin('categories as ct', 'p.ProductTypeID', '=', 'ct.CategoryID');

            if ($barcode) {
                $baseQuery->where('i.ItemCode', 'like', "%{$barcode}%");
            }
            if ($productId) {
                $baseQuery->where('i.ProductID', $productId);
            }

            $purchaseQuery = (clone $baseQuery)
                ->join('transactiondetails as td', 'i.ItemID', '=', 'td.ItemID')
                ->join('transactions as t', 't.TransactionID', '=', 'td.TransactionID')
                ->where('t.TransactionType', 'Purchase')
                ->whereBetween('t.TransactionDate', [$fromDate, $toDate])
                ->selectRaw('
                    i.ItemID as item_id,
                    i.ItemCode as barcode,
                    i.Status as status,
                    p.ProductName as product_name,
                    COALESCE(ct.CategoryName, p.ProductTypeID) as product_type,
                    c.CategoryName as karat,
                    t.TransactionDate as transaction_date,
                    "Purchase" as movement_type,
                    t.TransactionNumber as reference_number,
                    NULL as customer_name
                ');

            $saleQuery = (clone $baseQuery)
                ->join('transactiondetails as td', 'i.ItemID', '=', 'td.ItemID')
                ->join('transactions as t', 't.TransactionID', '=', 'td.TransactionID')
                ->leftJoin('accounts as cust', 't.AccountID', '=', 'cust.AccountID')
                ->where('t.TransactionType', 'Sale')
                ->whereBetween('t.TransactionDate', [$fromDate, $toDate])
                ->selectRaw('
                    i.ItemID as item_id,
                    i.ItemCode as barcode,
                    i.Status as status,
                    p.ProductName as product_name,
                    COALESCE(ct.CategoryName, p.ProductTypeID) as product_type,
                    c.CategoryName as karat,
                    t.TransactionDate as transaction_date,
                    "Sale" as movement_type,
                    t.TransactionNumber as reference_number,
                    cust.AccountName as customer_name
                ');

            $movements = DB::query()
                ->fromSub($purchaseQuery, 'purchases')
                ->union($saleQuery)
                ->orderBy('transaction_date', 'desc')
                ->get();
        }

        return view('reports.inventory_movement', compact(
            'movements', 'products'
        ));
    }
}