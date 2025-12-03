<?php

namespace App\Services\Accounting;

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

/**
 * AccountBalanceService
 * - Single place to adjust aggregated balances in account_balances
 * - Handles legacy/snake columns and creates rows if missing
 */
class AccountBalanceService
{
    /**
     * Increment account balance for (account,currency) by delta.
     * Positive delta increases balance; negative decreases.
     */
    public function adjust(int $accountId, int $currencyId, float $delta): void
    {
        $acctCol = Schema::hasColumn('account_balances','account_id') ? 'account_id' : 'AccountID';
        $currCol = Schema::hasColumn('account_balances','currency_id') ? 'currency_id' : 'CurrencyID';
        $balCol  = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';

        $exists = DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->exists();

        if (!$exists) {
            $payload = [ $acctCol => $accountId, $currCol => $currencyId, $balCol => 0 ];
            if (Schema::hasColumn('account_balances','created_at')) $payload['created_at'] = now();
            if (Schema::hasColumn('account_balances','updated_at')) $payload['updated_at'] = now();
            DB::table('account_balances')->insert($payload);
        }

        $update = [ $balCol => DB::raw("$balCol + ".($delta + 0)) ];
        if (Schema::hasColumn('account_balances','updated_at')) $update['updated_at'] = now();

        DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->update($update);
    }

    /**
     * حذف صف من account_balances إذا كان الرصيد = 0 تقريباً
     * (يُستخدم فقط عند حذف الفاتورة)
     */
    public function deleteIfZero(int $accountId, int $currencyId): void
    {
        $acctCol = Schema::hasColumn('account_balances','account_id') ? 'account_id' : 'AccountID';
        $currCol = Schema::hasColumn('account_balances','currency_id') ? 'currency_id' : 'CurrencyID';
        $balCol  = Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';

        $balance = DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->value($balCol);

        if ($balance !== null && abs($balance) < 0.01) {
            DB::table('account_balances')
                ->where($acctCol, $accountId)
                ->where($currCol, $currencyId)
                ->delete();
        }
    }
}