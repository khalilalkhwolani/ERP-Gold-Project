<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class Category extends Model
{
    use HasFactory;

    protected $table = 'categories';
    protected $primaryKey = 'CategoryID';
    public $timestamps = false;

    protected $fillable = [
        'CategoryName',
        'CategoryType',
        'BuyPricePerGram',
        'SellPricePerGram',
    ];

    protected $casts = [
        'BuyPricePerGram' => 'decimal:2',
        'SellPricePerGram' => 'decimal:2',
    ];

    // Scopes للتصفية حسب النوع
    public function scopePurities($query)
    {
        return $query->where('CategoryType', 'Purity');
    }

    public function scopeProductTypes($query)
    {
        return $query->where('CategoryType', 'ProductType');
    }

    // Accessor للحصول على اسم النوع بالعربية
    public function getCategoryTypeNameAttribute()
    {
        return $this->CategoryType === 'Purity' ? 'عيار' : 'نوع منتج';
    }

    // علاقات
    public function productsAsPurity()
    {
        return $this->hasMany(Product::class, 'PurityID', 'CategoryID');
    }

    public function productsAsType()
    {
        return $this->hasMany(Product::class, 'ProductTypeID', 'CategoryID');
    }
}