<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class ExchangeRate extends Model
{
    protected $table = 'exchange_rates';
    public $timestamps = true;

    protected $fillable = [
        'base_currency_id',
        'quote_currency_id',
        'rate',
        'sell_price','sell_min','sell_max',
        'buy_price','buy_min','buy_max',
        'rate_date',
        'source',
        'is_manual',
        'notes',
    ];

    protected $casts = [
        'rate' => 'decimal:8',
        'sell_price' => 'decimal:8',
        'sell_min' => 'decimal:8',
        'sell_max' => 'decimal:8',
        'buy_price' => 'decimal:8',
        'buy_min' => 'decimal:8',
        'buy_max' => 'decimal:8',
        'rate_date' => 'date',
        'is_manual' => 'boolean',
    ];

    public function baseCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'base_currency_id', 'CurrencyID');
    }

    public function quoteCurrency(): BelongsTo
    {
        return $this->belongsTo(Currency::class, 'quote_currency_id', 'CurrencyID');
    }
}