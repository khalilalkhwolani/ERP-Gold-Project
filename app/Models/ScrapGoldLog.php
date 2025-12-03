<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Factories\HasFactory;
use Illuminate\Database\Eloquent\Model;

class ScrapGoldLog extends Model
{
    use HasFactory;

    // اسم الجدول في قاعدة البيانات
    protected $table = 'scrap_gold_log';

    // المفتاح الأساسي
    protected $primaryKey = 'LogID';


    public $timestamps = false;

    protected $fillable = [
        'TransactionID',
        'AccountID',
        'LogDate',
        'PurityID',
        'Weight',
        'BuyPricePerGram',
        'TotalValue',
        'Notes',
        'UserID',
    ];

    protected $casts = [
        'LogDate' => 'datetime',

    ];


}
