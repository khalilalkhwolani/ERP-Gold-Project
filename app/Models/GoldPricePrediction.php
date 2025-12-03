<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Factories\HasFactory;
use Carbon\Carbon;

class GoldPricePrediction extends Model
{
    use HasFactory;

    protected $fillable = [
        'prediction_date',
        'price_per_gram',
        'karat',
        'currency',
        'price_ounce_usd',
        'gold_pound_price',
        'prediction_source',
        'days_ahead',
        'metadata'
    ];

    protected $casts = [
        'prediction_date' => 'date',
        'price_per_gram' => 'decimal:2',
        'price_ounce_usd' => 'decimal:2',
        'gold_pound_price' => 'decimal:2',
        'metadata' => 'array',
        'created_at' => 'datetime',
        'updated_at' => 'datetime'
    ];

    /**
     * الحصول على التوقعات لتاريخ معين
     */
    public static function getByDate($date, $currency = null)
    {
        $query = static::where('prediction_date', $date);

        if ($currency) {
            $query->where('currency', $currency);
        }

        return $query->orderBy('karat', 'desc')->get();
    }

    /**
     * الحصول على أحدث التوقعات
     */
    public static function getLatest($days = 7, $currency = null)
    {
        // البحث عن التوقعات من غداً فما فوق (لأن التوقعات للأيام المستقبلية)
        $startDate = Carbon::today()->addDay();
        $endDate = Carbon::today()->addDays($days + 1);

        $query = static::where('prediction_date', '>=', $startDate)
                      ->where('prediction_date', '<=', $endDate);

        if ($currency) {
            $query->where('currency', $currency);
        }

        return $query->orderBy('prediction_date')
                    ->orderBy('karat', 'desc')
                    ->get();
    }

    /**
     * حذف التوقعات القديمة
     */
    public static function cleanOldPredictions($daysToKeep = 30)
    {
        return static::where('created_at', '<', Carbon::now()->subDays($daysToKeep))->delete();
    }

    /**
     * الحصول على إحصائيات التوقعات
     */
    public static function getStats()
    {
        try {
            $latestDate = static::max('prediction_date');

            return [
                'total_predictions' => static::count(),
                'latest_prediction_date' => $latestDate ? $latestDate : null,
                'currencies_count' => static::distinct('currency')->count(),
                'sources_count' => static::distinct('prediction_source')->count()
            ];
        } catch (\Exception $e) {
            return [
                'total_predictions' => 0,
                'latest_prediction_date' => null,
                'currencies_count' => 0,
                'sources_count' => 0
            ];
        }
    }
}
