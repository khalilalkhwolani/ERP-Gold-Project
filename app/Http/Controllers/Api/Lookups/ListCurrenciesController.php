<?php
namespace App\Http\Controllers\Api\Lookups;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ListCurrenciesController extends Controller
{
    public function __invoke()
    {
        return response()->json(
            DB::table('currencies')
              ->get(['CurrencyID','CurrencyName','CurrencyCode','IsDefault'])
        );
    }
}
