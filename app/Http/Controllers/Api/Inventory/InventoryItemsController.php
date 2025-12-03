<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryItemsController extends Controller
{
    public function search(Request $request)
    {
        $q  = trim((string)$request->query('q', ''));
        $wid = (int)$request->query('warehouse_id');

        if (!$wid) {
            return response()->json([]); // لازم مخزن
        }

        $rows = DB::table('inventory_items as ii')
            ->leftJoin('products as p', 'p.ProductID', '=', 'ii.ProductID')
            ->leftJoin('categories as c', 'c.CategoryID', '=', 'p.PurityID')
            ->when($q !== '', function ($qq) use ($q) {
                $qq->where(function($w) use ($q){
                    $w->where('ii.ItemCode', 'like', "%{$q}%")
                      ->orWhere('ii.ItemID', (int)$q)
                      ->orWhere('p.ProductName', 'like', "%{$q}%");
                });
            })
            ->where('ii.WarehouseID', $wid)
            ->when(DB::getSchemaBuilder()->hasColumn('inventory_items','Status'), fn($qq)=>$qq->where('ii.Status','Available'))
            ->orderByDesc('ii.DateAdded')
            ->limit(20)
            ->get([
                'ii.ItemID',
                'ii.ItemCode',
                'ii.ProductID',
                'ii.TotalWeight',
                'ii.StoneWeight',
                'ii.NetGoldWeight',
                'ii.PiecesCount',
                'ii.LaborCost',
                'ii.StonePrice',
                'p.ProductName',
                'p.PurityID',
                'c.CategoryName as PurityName',
                'c.CategoryID as CategoryID',
            ]);

        $today = date('Y-m-d');
        // Convert any Arabic-Indic digits to ASCII for string fields
        $toEn = function($value){
            if (!is_string($value)) return $value;
            $eastern_arabic = ['٠','١','٢','٣','٤','٥','٦','٧','٨','٩','۰','۱','۲','۳','۴','۵','۶','۷','۸','۹'];
            $western        = ['0','1','2','3','4','5','6','7','8','9','0','1','2','3','4','5','6','7','8','9'];
            return str_replace($eastern_arabic, $western, $value);
        };
        $out = $rows->map(function($r) use ($today, $toEn){
            $net = $r->NetGoldWeight ?? (($r->TotalWeight ?? 0) - ($r->StoneWeight ?? 0));
            // Try daily gold price, then fallback to category default
            $ppg = DB::table('gold_prices')
                ->where('price_date', $today)
                ->where('category_id', $r->PurityID)
                ->value('sell_price_per_gram');
            if ($ppg === null) {
                $ppg = DB::table('categories')->where('CategoryID', $r->PurityID)->value('SellPricePerGram');
            }
            return [
                'id'           => (int)$r->ItemID,
                'code'         => $toEn((string)$r->ItemCode),
                'name'         => $toEn((string)($r->ProductName ?? ('#'.$r->ProductID))),
                'weight'       => (float)$net,
                'piecesCount'  => (int)($r->PiecesCount ?? 0),
                'purity'       => $toEn((string)($r->PurityName ?? '')),
                'purity_id'    => (int)($r->PurityID ?? 0),
                'pricePerGram' => (float)($ppg ?? 0),
                'laborCost'    => (float)($r->LaborCost ?? 0),
                'stonePrice'   => (float)($r->StonePrice ?? 0),
                'category_id'  => (int)($r->CategoryID ?? 0),
            ];
        });

        return response()->json($out);
    }
}
