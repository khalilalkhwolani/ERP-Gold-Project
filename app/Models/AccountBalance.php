<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class AccountBalance extends Model
{
    use HasFactory;

    protected $table = 'account_balances';
    public $incrementing = false;
    protected $primaryKey = null;
    public $timestamps = true;
    public const CREATED_AT = null;
    public const UPDATED_AT = 'updated_at';

    protected $fillable = [
        'AccountID',
        'CurrencyID',
        'CurrentBalance',
        'updated_at',
    ];

    protected $casts = [
        'AccountID' => 'integer',
        'CurrencyID' => 'integer',
        'CurrentBalance' => 'decimal:4',
    ];

    public function account()
    {
        return $this->belongsTo(Account::class, 'AccountID', 'AccountID');
    }

    public function currency()
    {
        return $this->belongsTo(Currency::class, 'CurrencyID', 'CurrencyID');
    }

    public function scopeByAccountId($query, $accountId)
    {
        return $query->where('AccountID', $accountId);
    }

    public function scopeByCurrencyId($query, $currencyId)
    {
        return $query->where('CurrencyID', $currencyId);
    }

    public function scopeByAccountAndCurrency($query, $accountId, $currencyId)
    {
        return $query->where('AccountID', $accountId)->where('CurrencyID', $currencyId);
    }
}