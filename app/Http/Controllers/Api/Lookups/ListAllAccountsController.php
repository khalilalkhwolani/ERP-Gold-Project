<?php
namespace App\Http\Controllers\Api\Lookups;

use Illuminate\Routing\Controller;
use Illuminate\Support\Facades\DB;

class ListAllAccountsController extends Controller
{
    public function __invoke()
    {
        // جلب جميع الحسابات النشطة (غير مجموعات)
        $accounts = DB::table('accounts')
            ->where('is_group', 0)
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);

        return response()->json([
            'success' => true,
            'data' => $accounts->map(function ($account) {
                return [
                    'id' => (int) $account->AccountID,
                    'name' => $account->AccountName,
                    'type' => $account->AccountType
                ];
            })->values()
        ]);
    }
}