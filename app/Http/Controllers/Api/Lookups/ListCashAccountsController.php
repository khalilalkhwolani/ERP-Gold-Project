<?php
namespace App\Http\Controllers\Api\Lookups;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ListCashAccountsController extends Controller
{
    public function __invoke()
    {
        // جلب حسابات النقدية والبنوك
        return response()->json(
            DB::table('accounts')
              ->whereIn('AccountType', ['Cashbox', 'Bank'])
              ->where('is_group', 0)
              ->where('IsActive', 1)
              ->orderBy('AccountName')
              ->get(['AccountID','AccountName','AccountType'])
        );
    }
}
