<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionItem extends Model
{
    protected $table = 'transaction_items';
    protected $primaryKey = 'ItemID';
    public $timestamps = false;

    protected $fillable = [
        'TransactionID',
        'ProductID',
        'Quantity',
        'UnitPrice',
        'TotalPrice',
        'Weight',
        'Notes'
    ];

    protected $casts = [
        'Quantity' => 'decimal:3',
        'UnitPrice' => 'decimal:2',
        'TotalPrice' => 'decimal:2',
        'Weight' => 'decimal:3'
    ];

    /**
     * Get the transaction that owns the item
     */
    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'TransactionID', 'TransactionID');
    }

    /**
     * Get the product that owns the item
     */
    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ProductID', 'ProductID');
    }
}