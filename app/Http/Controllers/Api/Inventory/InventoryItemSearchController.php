<?php

namespace App\Http\Controllers\Api\Inventory;

use Illuminate\Http\Request;
use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class InventoryItemSearchController extends Controller
{
    public function __invoke(Request $request)
    {
        // تحقق من المعاملات
        $data = $request->validate([
            'q'            => 'nullable|string|max:100',
            'warehouse_id' => 'required|integer|min:1',
        ]);

        $q  = trim($data['q'] ?? '');
        $wh = (int) $data['warehouse_id'];
        
        \Log::info('InventoryItemSearchController called', ['q' => $q, 'wh' => $wh]);

        // لا تبحث بدون مخزن
        if (!$wh) {
            return response()->json([], 200);
        }

        // Subquery: آخر سعر لكل عيار حتى تاريخ اليوم
        // لو لم يوجد سعر يومي، سنستخدم SellPricePerGram من categories لاحقًا.
        $latestPricesSql = "
            SELECT gp.category_id, gp.sell_price_per_gram
            FROM gold_prices gp
            INNER JOIN (
                SELECT category_id, MAX(price_date) AS max_date
                FROM gold_prices
                WHERE price_date <= CURDATE()
                GROUP BY category_id
            ) last
            ON last.category_id = gp.category_id AND last.max_date = gp.price_date
        ";

        $rows = DB::table('inventory_items as ii')
            ->join('products as p', 'p.ProductID', '=', 'ii.ProductID')
            ->leftJoin('categories as c', 'c.CategoryID', '=', 'p.PurityID') // اسم العيار وسعر افتراضي
            ->leftJoin(DB::raw("($latestPricesSql) lp"), 'lp.category_id', '=', 'p.PurityID')
            ->where('ii.WarehouseID', $wh)
            ->where('ii.Status', 'Available') // المتاحة فقط
            ->where('ii.PiecesCount', '>', 0)
            ->when($q !== '', function ($w) use ($q) {
                $w->where(function ($s) use ($q) {
                    $like = "%$q%";
                    $s->where('ii.ItemCode', 'like', $like)
                      ->orWhere('p.ProductName', 'like', $like);
                });
            })
            ->limit(25)
            ->get([
                'ii.ItemID         as id',
                'ii.ItemCode       as code',
                'p.ProductName     as name',
                DB::raw('(ii.TotalWeight - COALESCE(ii.StoneWeight, 0)) as weight'),      // وزن صافٍ = إجمالي - أحجار
                'ii.PiecesCount    as piecesCount',
                'p.PurityID        as purity_id',
                'c.CategoryName    as purity',
                DB::raw('COALESCE(lp.sell_price_per_gram, c.SellPricePerGram, 0) as pricePerGram'),
                'ii.LaborCost      as laborCost',
                'ii.StonePrice     as stonePrice',
            ]);

        return response()->json($rows, 200);
    }
}
