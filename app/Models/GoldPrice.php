<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;

class GoldPrice extends Model
{
    protected $table = 'gold_prices';
    protected $primaryKey = 'id';
    public $timestamps = false; // created_at only

    protected $fillable = [
        'price_date',
        'category_id',
        'buy_price_per_gram',
        'sell_price_per_gram',
        'user_id',
        'created_at',
    ];

    protected $casts = [
        'price_date' => 'date',
        'buy_price_per_gram' => 'decimal:2',
        'sell_price_per_gram' => 'decimal:2',
    ];

    public function category()
    {
        return $this->belongsTo(Category::class, 'category_id', 'CategoryID');
    }

    public function user()
    {
        return $this->belongsTo(User::class, 'user_id', 'UserID');
    }
}