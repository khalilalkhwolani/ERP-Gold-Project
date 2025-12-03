<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

class TransactionDetail extends Model
{
    // Match DB: table name is `transactiondetails`
    protected $table = 'transactiondetails';
    public $timestamps = false;

    protected $fillable = [
        'TransactionID',
        'ItemID',
        'Quantity',      // قطع أو وزن
        'Weight',        // عمود مطابق للقاعدة
        'GoldPricePerGram', // سعر الذهب للجرام الواحد
        'LaborCost',     // تكلفة المصنعية
        'StonePrice',    // سعر الأحجار
        'LineTotal',     // الإجمالي
        'CostAmount',    // تكلفة البضاعة المباعة (COGS)
    ];

    protected $casts = [
        'Quantity'        => 'decimal:3',
        'Weight'          => 'decimal:3',
        'GoldPricePerGram'=> 'decimal:2',
        'LaborCost'       => 'decimal:2',
        'StonePrice'      => 'decimal:2',
        'LineTotal'       => 'decimal:2',
    ];

    public function transaction(): BelongsTo
    {
        return $this->belongsTo(Transaction::class, 'TransactionID', 'TransactionID');
    }

    // Each detail references a concrete inventory item
    public function inventoryItem(): BelongsTo
    {
        return $this->belongsTo(InventoryItem::class, 'ItemID', 'ItemID');
    }
}
