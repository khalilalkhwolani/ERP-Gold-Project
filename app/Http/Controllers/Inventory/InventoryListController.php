<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use App\Models\InventoryItem;
use App\Models\Account;
use Illuminate\Contracts\Pagination\LengthAwarePaginator;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryListController extends Controller
{
    public function index(Request $request): View
    {
        // Filters
        $searchCode   = trim((string)$request->input('code', ''));
        $productType  = $request->input('product_type'); // CategoryType = ProductType in categories
        $purityId     = $request->input('purity_id');    // CategoryType = Purity
        $warehouseId  = $request->input('warehouse_id');

        // Get all product types
        $productTypesQuery = DB::table('categories')
            ->where('CategoryType', 'ProductType')
            ->orderBy('CategoryName');
        
        if (!empty($productType)) {
            $productTypesQuery->where('CategoryID', (int)$productType);
        }
        
        $productTypes = $productTypesQuery->get();

        // Build organized data structure
        $organizedData = [];

        foreach ($productTypes as $type) {
            $query = DB::table('inventory_items as i')
                ->join('products as p', 'p.ProductID', '=', 'i.ProductID')
                ->join('warehouses as w', 'w.WarehouseID', '=', 'i.WarehouseID')
                ->leftJoin('categories as cPur', 'cPur.CategoryID', '=', 'p.PurityID')
                ->leftJoin('gold_prices as gp', function($j) {
                    $j->on('gp.category_id', '=', 'p.PurityID')
                      ->on('gp.price_date', '=', DB::raw("(SELECT MAX(gp2.price_date) FROM gold_prices gp2 WHERE gp2.category_id = p.PurityID)"));
                })
                ->leftJoin('gl_entries as gle', function($j) {
                    $j->on('gle.source_id', '=', 'i.ItemID')
                      ->where('gle.source_type', '=', 'inventory_manual_add');
                })
                ->leftJoin('gl_entry_lines as credit', function($j) {
                    $j->on('credit.entry_id', '=', 'gle.id')
                      ->where('credit.credit', '>', 0);
                })
                ->leftJoin('accounts as acc_credit', 'acc_credit.AccountID', '=', 'credit.account_id')
                ->select([
                    'i.ItemID', 'i.ItemCode', 'i.TotalWeight', 'i.StoneWeight',
                    'i.NetGoldWeight', 'i.LaborCost', 'i.StonePrice', 'i.Status', 'i.DateAdded', 'i.PiecesCount', 'i.cost_price',
                    'p.ProductName', 'p.ProductID', 'p.ProductTypeID',
                    'w.WarehouseName', 'w.WarehouseID',
                    'cPur.CategoryName as PurityName', 'cPur.CategoryID as PurityID',
                    'gp.buy_price_per_gram as GoldPrice',
                    'acc_credit.AccountName as CreditAccountName'
                ])
                ->where('p.ProductTypeID', $type->CategoryID)
                ->where('i.Status', 'Available');

            if ($searchCode !== '') {
                $query->where('i.ItemCode', 'LIKE', '%' . $searchCode . '%');
            }
            if (!empty($purityId)) {
                $query->where('p.PurityID', (int)$purityId);
            }
            if (!empty($warehouseId)) {
                $query->where('w.WarehouseID', (int)$warehouseId);
            }

            $items = $query->orderBy('p.PurityID')->orderBy('i.ItemID')->get();

            if ($items->count() > 0) {
                $purityGroups = $items->groupBy('PurityID');
                
                $typeData = [
                    'type_id' => $type->CategoryID,
                    'type_name' => $type->CategoryName,
                    'total_items' => $items->sum(function($item) {
                        return (int) ($item->PiecesCount ?? 1);
                    }),
                    'total_weight' => $items->sum('NetGoldWeight'),
                    'purities' => []
                ];

                foreach ($purityGroups as $purityIdKey => $purityItems) {
                    $purityName = $purityItems->first()->PurityName ?? 'بدون عيار';
                    
                    $typeData['purities'][] = [
                        'purity_id' => $purityIdKey,
                        'purity_name' => $purityName,
                        'items_count' => $purityItems->sum(function($item) {
                            return (int) ($item->PiecesCount ?? 1);
                        }),
                        'total_weight' => $purityItems->sum('NetGoldWeight'),
                        'items' => $purityItems
                    ];
                }

                $organizedData[] = $typeData;
            }
        }

        // Get filter options
        $allProductTypes = DB::table('categories')->where('CategoryType','ProductType')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $purities     = DB::table('categories')->where('CategoryType','Purity')->orderBy('CategoryName')->get(['CategoryID','CategoryName']);
        $warehouses   = DB::table('warehouses')->orderByDesc('IsDefault')->orderBy('WarehouseName')->get(['WarehouseID','WarehouseName','IsDefault']);
        $products     = DB::table('products as p')
                            ->leftJoin('categories as c', 'c.CategoryID', '=', 'p.PurityID')
                            ->orderBy('p.ProductName')
                            ->get(['p.ProductID','p.ProductName','p.PurityID','p.DefaultLaborCost','c.CategoryName as PurityName']);
                            // تم إزالة 'p.DefaultStonePrice' - الحقول المتعلقة بالأحجار
        $accounts    = Account::active()->where('is_group', false)->orderBy('AccountName')->get(['AccountID','AccountName','AccountType']);
        
        // Calculate totals
        $totalItems = 0;
        $totalWeight = 0;
        foreach ($organizedData as $section) {
            $totalItems += $section['total_items'];
            $totalWeight += $section['total_weight'];
        }

        return view('inventory.items.index', compact('organizedData','allProductTypes','purities','warehouses','products','accounts','searchCode','productType','purityId','warehouseId','totalItems','totalWeight'));
    }

    public function show(int $id): View
    {
        $item = DB::table('inventory_items as i')
            ->join('products as p', 'p.ProductID', '=', 'i.ProductID')
            ->join('warehouses as w', 'w.WarehouseID', '=', 'i.WarehouseID')
            ->leftJoin('categories as cType', 'cType.CategoryID', '=', 'p.ProductTypeID')
            ->leftJoin('categories as cPur', 'cPur.CategoryID', '=', 'p.PurityID')
            ->leftJoin('gold_prices as gp', function($j) {
                $j->on('gp.category_id', '=', 'p.PurityID')
                  ->on('gp.price_date', '=', DB::raw("(SELECT MAX(gp2.price_date) FROM gold_prices gp2 WHERE gp2.category_id = p.PurityID)"));
            })
            ->leftJoin('gl_entries as gle', function($j) {
                $j->on('gle.source_id', '=', 'i.ItemID')
                  ->where('gle.source_type', '=', 'inventory_manual_add');
            })
            ->leftJoin('gl_entry_lines as credit', function($j) {
                $j->on('credit.entry_id', '=', 'gle.id')
                  ->where('credit.credit', '>', 0);
            })
            ->leftJoin('accounts as acc_credit', 'acc_credit.AccountID', '=', 'credit.account_id')
            ->select([
                'i.ItemID', 'i.ItemCode', 'i.TotalWeight', 'i.StoneWeight',
                'i.NetGoldWeight', 'i.LaborCost', 'i.StonePrice', 'i.Status', 'i.DateAdded', 'i.PiecesCount', 'i.cost_price',
                'p.ProductName', 'p.ProductID',
                'w.WarehouseName', 'w.WarehouseID',
                'cType.CategoryName as ProductTypeName',
                'cPur.CategoryName as PurityName',
                'gp.buy_price_per_gram as GoldPrice',
                'acc_credit.AccountName as CreditAccountName'
            ])
            ->where('i.ItemID', $id)
            ->first();

        if (!$item) {
            abort(404, 'القطعة غير موجودة');
        }

        $value = ((float)$item->NetGoldWeight ?? 0) * ((float)$item->GoldPrice ?? 0);

        return view('inventory.items.show', compact('item', 'value'));
    }

    /**
     * البحث عن الأصناف للاستخدام في فواتير البيع والشراء
     */
    public function search(Request $request)
    {
        $query = trim($request->input('q', ''));

        if (strlen($query) < 2) {
            return response()->json([]);
        }

        $items = DB::table('inventory_items as i')
            ->join('products as p', 'p.ProductID', '=', 'i.ProductID')
            ->leftJoin('categories as cType', function($j){
                $j->on('cType.CategoryID','=','p.ProductTypeID');
            })
            ->leftJoin('categories as cPur', function($j){
                $j->on('cPur.CategoryID','=','p.PurityID');
            })
            ->select([
                'i.ItemID',
                'i.ItemCode as ItemName',
                'p.ProductName',
                'cType.CategoryName',
                'cPur.CategoryName as PurityLevel'
            ])
            ->where(function($q) use ($query) {
                $q->where('i.ItemCode', 'LIKE', '%' . $query . '%')
                  ->orWhere('p.ProductName', 'LIKE', '%' . $query . '%');
            })
            ->where('i.Status', 'Available')
            ->limit(10)
            ->get();

        return response()->json($items);
    }
}