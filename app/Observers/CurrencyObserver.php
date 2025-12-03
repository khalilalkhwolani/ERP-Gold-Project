<?php

namespace App\Observers;

use App\Models\Currency;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observer للعملات - إبطال الكاش عند التغيير
 */
class CurrencyObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the Currency "created" event.
     */
    public function created(Currency $currency): void
    {
        $this->invalidateCurrencyCaches($currency, 'created');

        // Auto-link new currency to all existing cash boxes and customer accounts
        $this->linkCurrencyToExistingAccounts($currency);
    }

    /**
     * Handle the Currency "updated" event.
     */
    public function updated(Currency $currency): void
    {
        $this->invalidateCurrencyCaches($currency, 'updated');
    }

    /**
     * Handle the Currency "deleted" event.
     */
    public function deleted(Currency $currency): void
    {
        $this->invalidateCurrencyCaches($currency, 'deleted');
    }

    /**
     * Handle the Currency "restored" event.
     */
    public function restored(Currency $currency): void
    {
        $this->invalidateCurrencyCaches($currency, 'restored');
    }

    /**
     * Handle the Currency "force deleted" event.
     */
    public function forceDeleted(Currency $currency): void
    {
        $this->invalidateCurrencyCaches($currency, 'force_deleted');
    }

    /**
     * إبطال الكاشات المرتبطة بالعملات
     */
    protected function invalidateCurrencyCaches(Currency $currency, string $action): void
    {
        try {
            // إبطال كاش العملات
            $this->cacheService->invalidateCache('currencies_all');

            Log::info('Currency cache invalidated', [
                'currency_id' => $currency->CurrencyID,
                'currency_name' => $currency->CurrencyName,
                'action' => $action
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate currency cache', [
                'currency_id' => $currency->CurrencyID,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Link new currency to all existing cash boxes and customer accounts
     */
    private function linkCurrencyToExistingAccounts(Currency $currency): void
    {
        try {
            // Get all existing cash boxes and customer accounts
            $accounts = \App\Models\Account::whereIn('AccountType', ['Cashbox', 'Bank', 'Customer'])
                ->where('IsActive', 1)
                ->get();

            foreach ($accounts as $account) {
                // Check if balance already exists
                $exists = \Illuminate\Support\Facades\DB::table('account_balances')
                    ->where('AccountID', $account->AccountID)
                    ->where('CurrencyID', $currency->CurrencyID)
                    ->exists();

                if (!$exists) {
                    // Create zero balance for this account
                    \Illuminate\Support\Facades\DB::table('account_balances')->insert([
                        'AccountID' => $account->AccountID,
                        'CurrencyID' => $currency->CurrencyID,
                        'CurrentBalance' => 0.0000,
                    ]);

                    Log::info("CurrencyObserver: Created balance for currency {$currency->CurrencyID} in account {$account->AccountID}");
                }
            }
        } catch (\Exception $e) {
            Log::error("CurrencyObserver: Failed to link currency to accounts", [
                'currency_id' => $currency->CurrencyID,
                'error' => $e->getMessage()
            ]);
        }
    }
}