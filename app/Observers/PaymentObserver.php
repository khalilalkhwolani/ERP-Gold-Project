<?php

namespace App\Observers;

use App\Models\Payment;
use App\Models\AuditLog;
use Illuminate\Support\Facades\Auth;

class PaymentObserver
{
    public function created(Payment $payment): void
    {
        AuditLog::create([
            'action'   => 'created',
            'model'    => 'payment',
            'model_id' => (int) $payment->getKey(),
            'user_id'  => optional(Auth::user())->UserID,
            'meta'     => [
                'transaction_id' => $payment->TransactionID,
                'currency_id'    => $payment->CurrencyID,
                'amount'         => (float) $payment->Amount,
                'type'           => $payment->type_key ?? null,
            ],
            'created_at' => now(),
        ]);
    }

    public function deleted(Payment $payment): void
    {
        AuditLog::create([
            'action'   => 'deleted',
            'model'    => 'payment',
            'model_id' => (int) $payment->getKey(),
            'user_id'  => optional(Auth::user())->UserID,
            'meta'     => [
                'transaction_id' => $payment->TransactionID,
                'currency_id'    => $payment->CurrencyID,
                'amount'         => (float) $payment->Amount,
                'type'           => $payment->type_key ?? null,
            ],
            'created_at' => now(),
        ]);
    }
}