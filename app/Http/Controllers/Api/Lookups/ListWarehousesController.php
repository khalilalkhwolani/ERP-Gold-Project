<?php
namespace App\Http\Controllers\Api\Lookups;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ListWarehousesController extends Controller
{
    public function __invoke()
    {
        return response()->json(
            DB::table('warehouses')
              ->get(['WarehouseID','WarehouseName','IsDefault'])
        );
    }
}
