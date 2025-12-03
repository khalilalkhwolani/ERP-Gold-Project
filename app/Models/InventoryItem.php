<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Database\Eloquent\Builder;

class InventoryItem extends Model
{
    use HasFactory;

    protected $table = 'inventory_items';
    protected $primaryKey = 'ItemID';
    public $timestamps = false;

    protected static function booted()
    {
        static::addGlobalScope('active', function (Builder $builder) {
            $builder->where('Status', '!=', 'DELETED');
        });
    }

    protected $fillable = [
        'ItemCode', 'ProductID', 'PurityID', 'WarehouseID', 'TotalWeight', 'PiecesCount',
        'StoneWeight', 'LaborCost', 'StonePrice', 'cost_price',
        'Status', 'DateAdded',
    ];

    protected $casts = [
        'TotalWeight' => 'decimal:3',
        'StoneWeight' => 'decimal:3',
        'PiecesCount' => 'integer',
        'LaborCost'   => 'decimal:2',
        'StonePrice'  => 'decimal:2',
        'DateAdded'   => 'datetime',
    ];

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class, 'ProductID', 'ProductID');
    }

    public function warehouse(): BelongsTo
    {
        return $this->belongsTo(Warehouse::class, 'WarehouseID', 'WarehouseID');
    }

    public function purity(): BelongsTo
    {
        return $this->belongsTo(Category::class, 'PurityID', 'CategoryID');
    }

    public function latestSaleReturnDetail(): HasOne
    {
        return $this->hasOne(TransactionDetail::class, 'ItemID', 'ItemID')
            ->whereHas('transaction', function ($query) {
                $query->where('TransactionType', 'SaleReturn');
            })
            ->latest('TransactionID');
    }

    public function transactionDetails()
    {
        return $this->hasMany(TransactionDetail::class, 'ItemID', 'ItemID');
    }

    public static function nextItemCode(): string
    {
        $prefix = 'ITEM-';
        $length = 6;
        $lastCode = static::withoutGlobalScope('active')
            ->where('ItemCode', 'like', $prefix . '%')
            ->orderByDesc('ItemID')
            ->value('ItemCode');

        $next = 1;
        if ($lastCode) {
            $suffix = substr($lastCode, strlen($prefix));
            $numeric = preg_replace('/\D/', '', $suffix);
            if ($numeric !== '') {
                $next = (int) $numeric + 1;
            }
        }

        do {
            $code = $prefix . str_pad($next, $length, '0', STR_PAD_LEFT);
            $exists = static::withoutGlobalScope('active')->where('ItemCode', $code)->exists();
            if (!$exists) {
                return $code;
            }
            $next++;
        } while (true);
    }
}