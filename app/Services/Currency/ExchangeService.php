<?php

namespace App\Services\Currency;

use App\Models\ExchangeRate;
use Carbon\Carbon;

class ExchangeService
{
    /**
     * يحوّل مبلغ من عملة إلى أخرى بتاريخ معين.
     */
    public function convert(float $amount, int $fromCurrencyId, int $toCurrencyId, string|\DateTimeInterface $date): float
    {
        if ($fromCurrencyId === $toCurrencyId) {
            return round($amount, 2);
        }

        $date = Carbon::parse($date)->toDateString();

        $rate = ExchangeRate::query()
            ->where('base_currency_id', $fromCurrencyId)
            ->where('quote_currency_id', $toCurrencyId)
            ->where('rate_date', '<=', $date)
            ->orderByDesc('rate_date')
            ->value('rate');

        if ($rate === null) {
            $reverse = ExchangeRate::query()
                ->where('base_currency_id', $toCurrencyId)
                ->where('quote_currency_id', $fromCurrencyId)
                ->where('rate_date', '<=', $date)
                ->orderByDesc('rate_date')
                ->value('rate');

            if ($reverse === null || (float)$reverse <= 0.0) {
                return round($amount, 2); // fallback بدون تحويل
            }
            $rate = 1 / (float)$reverse;
        }

        return round($amount * (float)$rate, 2);
    }
}