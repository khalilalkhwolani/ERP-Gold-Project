<?php

namespace App\Services;

use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

class AccountBalanceService
{
    /**
     * الحصول على رصيد حساب لعملة معينة
     */
    public function getAccountBalance(int $accountId, int $currencyId): float
    {
        $balance = AccountBalance::where('account_id', $accountId)
            ->where('currency_id', $currencyId)
            ->first();

        return $balance ? (float) $balance->current_balance : 0.0;
    }

    /**
     * تحديث رصيد حساب
     */
    public function updateAccountBalance(int $accountId, int $currencyId, float $amount, string $operation = 'add'): bool
    {
        try {
            DB::transaction(function () use ($accountId, $currencyId, $amount, $operation) {
                $balance = AccountBalance::firstOrCreate(
                    [
                        'account_id' => $accountId,
                        'currency_id' => $currencyId
                    ],
                    [
                        'current_balance' => 0
                    ]
                );

                if ($operation === 'add') {
                    $balance->current_balance += $amount;
                } elseif ($operation === 'subtract') {
                    $balance->current_balance -= $amount;
                } else {
                    $balance->current_balance = $amount; // set
                }

                $balance->save();
            });

            return true;
        } catch (\Exception $e) {
            Log::error('Failed to update account balance', [
                'account_id' => $accountId,
                'currency_id' => $currencyId,
                'amount' => $amount,
                'operation' => $operation,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * الحصول على جميع أرصدة حساب
     */
    public function getAccountBalances(int $accountId): array
    {
        $balances = AccountBalance::with('currency')
            ->where('account_id', $accountId)
            ->get();

        return $balances->map(function ($balance) {
            return [
                'currency_id' => $balance->currency_id,
                'currency_code' => $balance->currency->CurrencyCode ?? 'N/A',
                'currency_name' => $balance->currency->CurrencyName ?? 'N/A',
                'balance' => (float) $balance->current_balance
            ];
        })->toArray();
    }

    /**
     * إنشاء أرصدة صفرية لحساب جديد
     */
    public function initializeAccountBalances(int $accountId): void
    {
        $currencies = Currency::where('IsActive', true)->get();

        foreach ($currencies as $currency) {
            AccountBalance::firstOrCreate(
                [
                    'account_id' => $accountId,
                    'currency_id' => $currency->CurrencyID
                ],
                [
                    'current_balance' => 0
                ]
            );
        }
    }
}
