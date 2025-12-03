<?php

namespace App\Observers;

use App\Models\Account;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * Observer للحسابات - إبطال الكاش عند التغيير
 */
class AccountObserver
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the Account "created" event.
     */
    public function created(Account $account): void
    {
        $this->invalidateAccountCaches($account, 'created');

        // Auto-link new account to all existing currencies
        $this->linkAccountToAllCurrencies($account);
    }

    /**
     * Handle the Account "updated" event.
     */
    public function updated(Account $account): void
    {
        $this->invalidateAccountCaches($account, 'updated');
    }

    /**
     * Handle the Account "deleted" event.
     */
    public function deleted(Account $account): void
    {
        $this->invalidateAccountCaches($account, 'deleted');
    }

    /**
     * Handle the Account "restored" event.
     */
    public function restored(Account $account): void
    {
        $this->invalidateAccountCaches($account, 'restored');
    }

    /**
     * Handle the Account "force deleted" event.
     */
    public function forceDeleted(Account $account): void
    {
        $this->invalidateAccountCaches($account, 'force_deleted');
    }

    /**
     * إبطال الكاشات المرتبطة بالحسابات
     */
    protected function invalidateAccountCaches(Account $account, string $action): void
    {
        try {
            // إبطال شجرة الحسابات دائماً
            $this->cacheService->invalidateCache('accounts_tree');
            $this->cacheService->invalidateCache('accounts_all_active');

            // إبطال الكاشات المحددة حسب نوع الحساب
            switch ($account->AccountType) {
                case 'Customer':
                    $this->cacheService->invalidateCache('accounts_customers');
                    break;
                case 'Supplier':
                    $this->cacheService->invalidateCache('accounts_suppliers');
                    break;
                case 'Cashbox':
                case 'Bank':
                    $this->cacheService->invalidateCache('accounts_cashbanks');
                    break;
            }

            Log::info('Account cache invalidated', [
                'account_id' => $account->AccountID,
                'account_name' => $account->AccountName,
                'account_type' => $account->AccountType,
                'action' => $action
            ]);

        } catch (\Exception $e) {
            Log::error('Failed to invalidate account cache', [
                'account_id' => $account->AccountID,
                'action' => $action,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * Link new account to all existing currencies
     */
    private function linkAccountToAllCurrencies(Account $account): void
    {
        try {
            // Get all existing currencies
            $currencies = \App\Models\Currency::all();

            foreach ($currencies as $currency) {
                // Check if balance already exists
                $exists = \Illuminate\Support\Facades\DB::table('account_balances')
                    ->where('AccountID', $account->AccountID)
                    ->where('CurrencyID', $currency->CurrencyID)
                    ->exists();

                if (!$exists) {
                    // Create zero balance for this currency
                    \Illuminate\Support\Facades\DB::table('account_balances')->insert([
                        'AccountID' => $account->AccountID,
                        'CurrencyID' => $currency->CurrencyID,
                        'CurrentBalance' => 0.0000,
                    ]);

                    Log::info("AccountObserver: Created balance for account {$account->AccountID} in currency {$currency->CurrencyID}");
                }
            }
        } catch (\Exception $e) {
            Log::error("AccountObserver: Failed to link account to currencies", [
                'account_id' => $account->AccountID,
                'error' => $e->getMessage()
            ]);
        }
    }
}