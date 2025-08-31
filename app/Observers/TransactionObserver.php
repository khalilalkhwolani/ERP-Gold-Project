<?php

namespace App\Observers;

use App\Models\Transaction;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class TransactionObserver
{
    public function created(Transaction $transaction): void
    {
        AuditLog::create([
            'action'   => 'created',
            'model'    => 'transaction',
            'model_id' => (int) $transaction->getKey(),
            'user_id'  => optional(Auth::user())->UserID,
            'meta'     => [
                'type'        => $transaction->TransactionType,
                'currency_id' => $transaction->CurrencyID,
                'amount'      => (float) $transaction->TotalAmount,
            ],
            'created_at' => now(),
        ]);
    }

    public function deleted(Transaction $transaction): void
    {
        AuditLog::create([
            'action'   => 'deleted',
            'model'    => 'transaction',
            'model_id' => (int) $transaction->getKey(),
            'user_id'  => optional(Auth::user())->UserID,
            'meta'     => [
                'type'        => $transaction->TransactionType,
                'currency_id' => $transaction->CurrencyID,
                'amount'      => (float) $transaction->TotalAmount,
            ],
            'created_at' => now(),
        ]);
    }
}