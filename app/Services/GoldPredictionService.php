<?php

namespace App\Services;

use App\Models\GoldPricePrediction;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Carbon\Carbon;
use Exception;

class GoldPredictionService
{
    private $flaskApiUrl;
    private $timeout;

    public function __construct()
    {
        $this->flaskApiUrl = config('services.gold_prediction.api_url', 'http://127.0.0.1:5000');
        $this->timeout = config('services.gold_prediction.timeout', 30);
    }

    /**
     * الحصول على توقعات جديدة من Flask API
     */
    public function fetchPredictions(int $days = 7): array
    {
        try {
            Log::info("Fetching gold price predictions for {$days} days");

            $response = Http::timeout($this->timeout)
                ->post("{$this->flaskApiUrl}/predict", [
                    'days' => $days
                ]);

            if (!$response->successful()) {
                throw new Exception("Flask API returned error: " . $response->status());
            }

            $data = $response->json();

            if ($data['status'] !== 'success' || !isset($data['predictions'])) {
                throw new Exception("Invalid response format from Flask API");
            }

            Log::info("Successfully fetched predictions", ['count' => count($data['predictions'])]);

            return $data['predictions'];

        } catch (Exception $e) {
            Log::error("Failed to fetch predictions from Flask API", [
                'error' => $e->getMessage(),
                'days' => $days
            ]);
            throw $e;
        }
    }

    /**
     * حفظ التوقعات في قاعدة البيانات
     */
    public function savePredictions(array $predictions): int
    {
        $savedCount = 0;
        $baseDate = Carbon::today();

        foreach ($predictions as $index => $prediction) {
            $predictionDate = $baseDate->copy()->addDays($index + 1);

            // حفظ توقعات العملة السعودية
            $this->savePredictionSet($prediction, $predictionDate, 'SAR', $prediction['karats_sar'], $index + 1);
            
            // حفظ توقعات العملة اليمنية
            $this->savePredictionSet($prediction, $predictionDate, 'YER', $prediction['karats_yer'], $index + 1);

            $savedCount += 8; // 4 عيارات × 2 عملة
        }

        Log::info("Saved predictions to database", ['count' => $savedCount]);

        return $savedCount;
    }

    /**
     * حفظ مجموعة توقعات لعملة واحدة
     */
    private function savePredictionSet(array $prediction, Carbon $date, string $currency, array $karats, int $daysAhead): void
    {
        foreach ($karats as $karat => $price) {
            // تحويل karat إلى نص للتوافق مع ENUM في قاعدة البيانات
            $karatString = (string) $karat;

            GoldPricePrediction::updateOrCreate(
                [
                    'prediction_date' => $date,
                    'karat' => $karatString,
                    'currency' => $currency,
                    'prediction_source' => 'AI_MODEL'
                ],
                [
                    'price_per_gram' => $price,
                    'price_ounce_usd' => $prediction['price_ounce_usd'],
                    'gold_pound_price' => $currency === 'SAR' ? $prediction['gold_pound_sar'] : $prediction['gold_pound_yer'],
                    'days_ahead' => $daysAhead,
                    'metadata' => [
                        'day_label' => $prediction['day'],
                        'fetched_at' => now()->toISOString()
                    ]
                ]
            );
        }
    }

    /**
     * الحصول على التوقعات المحفوظة
     */
    public function getSavedPredictions(int $days = 7, string $currency = null): array
    {
        $predictions = GoldPricePrediction::getLatest($days, $currency);
        
        return $this->formatPredictionsForDisplay($predictions);
    }

    /**
     * تنسيق التوقعات للعرض
     */
    private function formatPredictionsForDisplay($predictions): array
    {
        $formatted = [];

        foreach ($predictions->groupBy('prediction_date') as $date => $dayPredictions) {
            // التأكد من أن $date هو string وليس Carbon object
            $dateString = $date instanceof Carbon ? $date->toDateString() : (string) $date;

            $formatted[] = [
                'date' => $dateString,
                'day_label' => $this->getDayLabel($dayPredictions->first(), $dateString),
                'predictions' => $dayPredictions->groupBy('currency')->map(function ($currencyPredictions) {
                    return $currencyPredictions->keyBy('karat')->map(function ($prediction) {
                        return [
                            'price' => $prediction->price_per_gram,
                            'gold_pound_price' => $prediction->gold_pound_price ?? null,
                            'price_ounce_usd' => $prediction->price_ounce_usd ?? null
                        ];
                    });
                })
            ];
        }

        return $formatted;
    }

    /**
     * الحصول على تسمية اليوم
     */
    private function getDayLabel($prediction, string $dateString): string
    {
        // محاولة الحصول على day_label من metadata
        if ($prediction && $prediction->metadata && is_array($prediction->metadata)) {
            if (isset($prediction->metadata['day_label'])) {
                return $prediction->metadata['day_label'];
            }
        }

        // إنشاء تسمية افتراضية
        try {
            return "يوم " . Carbon::parse($dateString)->format('d/m');
        } catch (\Exception $e) {
            return "يوم " . date('d/m', strtotime($dateString));
        }
    }

    /**
     * تنسيق التوقعات للـ dashboard (تنسيق مسطح)
     */
    public function getSavedPredictionsFlat(int $days = 7, string $currency = null): array
    {
        $predictions = GoldPricePrediction::getLatest($days, $currency);

        return $predictions->map(function ($prediction) {
            return [
                'karat' => $prediction->karat,
                'price_per_gram' => $prediction->price_per_gram,
                'currency' => $prediction->currency,
                'prediction_date' => $prediction->prediction_date->toDateString(), // تحويل Carbon إلى string
                'gold_pound_price' => $prediction->gold_pound_price,
                'price_ounce_usd' => $prediction->price_ounce_usd,
                'days_ahead' => $prediction->days_ahead,
                'created_at' => $prediction->created_at
            ];
        })->toArray();
    }

    /**
     * تحديث التوقعات (جلب جديد وحفظ)
     */
    public function updatePredictions(int $days = 7): array
    {
        try {
            // جلب التوقعات الجديدة
            $predictions = $this->fetchPredictions($days);
            
            // حفظها في قاعدة البيانات
            $savedCount = $this->savePredictions($predictions);
            
            // تنظيف التوقعات القديمة
            $deletedCount = GoldPricePrediction::cleanOldPredictions(30);
            
            return [
                'success' => true,
                'saved_count' => $savedCount,
                'deleted_old_count' => $deletedCount,
                'predictions' => $this->getSavedPredictions($days)
            ];

        } catch (Exception $e) {
            Log::error("Failed to update predictions", ['error' => $e->getMessage()]);
            
            return [
                'success' => false,
                'error' => $e->getMessage(),
                'predictions' => $this->getSavedPredictions($days) // إرجاع البيانات المحفوظة سابقاً
            ];
        }
    }

    /**
     * فحص حالة Flask API
     */
    public function checkApiHealth(): array
    {
        try {
            $response = Http::timeout(5)->get("{$this->flaskApiUrl}/health");
            
            return [
                'status' => $response->successful() ? 'online' : 'offline',
                'response_time' => $response->transferStats?->getTransferTime() ?? 0,
                'last_check' => now()->toISOString()
            ];

        } catch (Exception $e) {
            return [
                'status' => 'offline',
                'error' => $e->getMessage(),
                'last_check' => now()->toISOString()
            ];
        }
    }
}
