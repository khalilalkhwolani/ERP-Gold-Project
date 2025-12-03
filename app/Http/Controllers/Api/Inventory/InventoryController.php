<?php

namespace App\Http\Controllers\Api\Inventory;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

class InventoryController extends Controller
{
    public function search(Request $r){
        $q  = trim($r->get('q',''));
        $wh = (int)$r->get('warehouse_id');
        abort_if(!$wh, 422, 'warehouse_id مطلوب');

        $rows = DB::table('inventory_items as i')
            ->join('products as p','p.ProductID','=','i.ProductID')
            ->join('categories as c','c.CategoryID','=','p.PurityID')
            ->where('i.WarehouseID',$wh)
            ->where('i.Status','Available')
            ->when($q, fn($qq)=> $qq->where(function($w) use($q){
                $w->where('i.ItemCode','like',"%$q%")
                  ->orWhere('p.ProductName','like',"%$q%");
            }))
            ->limit(20)
            ->get([
                'i.ItemID as id','i.ItemCode as code','p.ProductName as name',
                DB::raw('(i.TotalWeight - i.StoneWeight) as weight'),
                'p.PurityID as purity_id','c.CategoryName as purity',
                'i.LaborCost as laborCost','i.StonePrice as stonePrice'
            ]);

        $today = date('Y-m-d');
        $rows = $rows->map(function($r) use($today){
            $price = DB::table('gold_prices')
                ->where('price_date',$today)
                ->where('category_id',$r->purity_id)
                ->value('sell_price_per_gram');
            if ($price===null){
                $price = DB::table('categories')->where('CategoryID',$r->purity_id)->value('SellPricePerGram');
            }
            $r->pricePerGram = (float)($price ?? 0);
            return $r;
        });

        return response()->json($rows);
    }
}
