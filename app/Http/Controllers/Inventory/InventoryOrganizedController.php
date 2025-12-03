<?php

namespace App\Http\Controllers\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\View\View;

class InventoryOrganizedController extends Controller
{
    /**
     * عرض المخزون منظم حسب الأقسام الرئيسية
     */
    public function index(Request $request): View
    {
        // Filter inputs
        $searchCode = trim((string)$request->input('code', ''));
        $productTypeFilter = $request->input('product_type');
        $purityFilter = $request->input('purity_id');
        $warehouseFilter = $request->input('warehouse_id');
        
        // Get all product types (الأقسام الرئيسية)
        $productTypesQuery = DB::table('categories')
            ->where('CategoryType', 'ProductType')
            ->orderBy('CategoryName');
        
        // Apply product type filter if selected
        if (!empty($productTypeFilter)) {
            $productTypesQuery->where('CategoryID', (int)$productTypeFilter);
        }
        
        $productTypes = $productTypesQuery->get();

        // Build organized data structure
        $organizedData = [];

        foreach ($productTypes as $type) {
            // Get all purities (العيارات) for this type
            $query = DB::table('inventory_items as i')
                ->join('products as p', 'p.ProductID', '=', 'i.ProductID')
                ->join('warehouses as w', 'w.WarehouseID', '=', 'i.WarehouseID')
                ->leftJoin('categories as cPur', 'cPur.CategoryID', '=', 'p.PurityID')
                ->select([
                    'i.ItemID', 'i.ItemCode', 'i.TotalWeight', 'i.StoneWeight', 
                    'i.NetGoldWeight', 'i.LaborCost', 'i.StonePrice', 'i.Status', 'i.DateAdded', 'i.PiecesCount',
                    'p.ProductName', 'p.ProductID',
                    'w.WarehouseName', 'w.WarehouseID',
                    'cPur.CategoryName as PurityName', 'cPur.CategoryID as PurityID'
                ])
                ->where('p.ProductTypeID', $type->CategoryID)
                ->where('i.Status', 'Available');

            // Apply filters
            if ($searchCode !== '') {
                $query->where('i.ItemCode', 'LIKE', '%' . $searchCode . '%');
            }
            if (!empty($purityFilter)) {
                $query->where('p.PurityID', (int)$purityFilter);
            }
            if (!empty($warehouseFilter)) {
                $query->where('w.WarehouseID', (int)$warehouseFilter);
            }

            $items = $query->orderBy('p.PurityID')->orderBy('i.ItemID')->get();

            if ($items->count() > 0) {
                // Group by purity within this type
                $purityGroups = $items->groupBy('PurityID');
                
                $totalPieces = $items->sum(function($item) {
                    return (int) ($item->PiecesCount ?? 1);
                });

                $typeData = [
                    'type_id' => $type->CategoryID,
                    'type_name' => $type->CategoryName,
                    'total_items' => $totalPieces,
                    'total_weight' => $items->sum('NetGoldWeight'),
                    'purities' => []
                ];

                foreach ($purityGroups as $purityId => $purityItems) {
                    $purityName = $purityItems->first()->PurityName ?? 'بدون عيار';
                    
                    $typeData['purities'][] = [
                        'purity_id' => $purityId,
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
        $purities = DB::table('categories')
            ->where('CategoryType', 'Purity')
            ->orderBy('CategoryName')
            ->get(['CategoryID', 'CategoryName']);

        $warehouses = DB::table('warehouses')
            ->orderByDesc('IsDefault')
            ->orderBy('WarehouseName')
            ->get(['WarehouseID', 'WarehouseName', 'IsDefault']);

        // Calculate totals
        $totalItems = 0;
        $totalWeight = 0;
        foreach ($organizedData as $section) {
            $totalItems += $section['total_items'];
            $totalWeight += $section['total_weight'];
        }

        return view('inventory.organized', compact(
            'organizedData', 
            'purities', 
            'warehouses',
            'productTypeFilter',
            'purityFilter',
            'warehouseFilter',
            'searchCode',
            'totalItems',
            'totalWeight'
        ));
    }

    /**
     * API endpoint لجلب الأصناف بناءً على القسم والعيار
     */
    public function getItemsByCategoryAndPurity(Request $request)
    {
        $categoryId = $request->input('category_id');
        $purityId = $request->input('purity_id');

        $query = DB::table('inventory_items as i')
            ->join('products as p', 'p.ProductID', '=', 'i.ProductID')
            ->select([
                'i.ItemID', 'i.ItemCode', 'i.NetGoldWeight', 'i.Status', 'i.PiecesCount'
            ])
            ->where('p.ProductTypeID', $categoryId)
            ->where('i.Status', 'Available');

        if (!empty($purityId)) {
            $query->where('p.PurityID', $purityId);
        }

        return response()->json($query->get());
    }
}