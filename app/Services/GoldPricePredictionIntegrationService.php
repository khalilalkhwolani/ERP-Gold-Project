<?php

namespace App\Services;

use App\Models\GoldPricePrediction;
use App\Models\GoldPrice;
use App\Models\Category;
use App\Services\GoldPredictionService;
use App\Services\Pricing\GoldPricingService;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\DB;
use Carbon\Carbon;

/**
 * خدمة ربط توقعات أسعار الذهب بنظام التسعير الحالي
 */
class GoldPricePredictionIntegrationService
{
    private GoldPredictionService $predictionService;
    private GoldPricingService $pricingService;

    public function __construct(
        GoldPredictionService $predictionService,
        GoldPricingService $pricingService
    ) {
        $this->predictionService = $predictionService;
        $this->pricingService = $pricingService;
    }

    /**
     * تحويل توقعات الذكاء الاصطناعي إلى أسعار ذهب في النظام
     */
    public function convertPredictionsToGoldPrices(string $date, string $currency = 'YER'): array
    {
        try {
            // جلب التوقعات لليوم المحدد
            $predictions = GoldPricePrediction::getByDate($date, $currency);
            
            if ($predictions->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا توجد توقعات لهذا التاريخ',
                    'converted_count' => 0
                ];
            }

            // ربط العيارات بالفئات في النظام
            $karatCategoryMap = $this->getKaratCategoryMapping();
            $convertedCount = 0;

            DB::transaction(function () use ($predictions, $karatCategoryMap, $date, &$convertedCount) {
                foreach ($predictions as $prediction) {
                    $karat = $prediction->karat;
                    
                    if (!isset($karatCategoryMap[$karat])) {
                        Log::warning("No category mapping found for karat {$karat}");
                        continue;
                    }

                    $categoryId = $karatCategoryMap[$karat];
                    
                    // حساب سعر الشراء (عادة أقل من سعر البيع بهامش)
                    $sellPrice = $prediction->price_per_gram;
                    $buyPrice = $sellPrice * 0.95; // هامش 5%

                    // إنشاء أو تحديث سعر الذهب
                    GoldPrice::updateOrCreate(
                        [
                            'category_id' => $categoryId,
                            'price_date' => $date
                        ],
                        [
                            'buy_price_per_gram' => $buyPrice,
                            'sell_price_per_gram' => $sellPrice,
                            'user_id' => auth()->id(),
                            'created_at' => now()
                        ]
                    );

                    $convertedCount++;
                }
            });

            return [
                'success' => true,
                'message' => "تم تحويل {$convertedCount} توقع إلى أسعار ذهب",
                'converted_count' => $convertedCount
            ];

        } catch (\Exception $e) {
            Log::error('Failed to convert predictions to gold prices', [
                'date' => $date,
                'currency' => $currency,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في تحويل التوقعات: ' . $e->getMessage(),
                'converted_count' => 0
            ];
        }
    }

    /**
     * اقتراح تعديلات على الأسعار الحالية بناءً على التوقعات
     */
    public function suggestPriceAdjustments(string $currency = 'YER'): array
    {
        try {
            $today = Carbon::today()->toDateString();
            $tomorrow = Carbon::tomorrow()->toDateString();

            // جلب الأسعار الحالية
            $currentPrices = $this->pricingService->getAllGoldPrices($today);
            
            // جلب توقعات الغد
            $tomorrowPredictions = GoldPricePrediction::getByDate($tomorrow, $currency);

            if ($tomorrowPredictions->isEmpty()) {
                return [
                    'success' => false,
                    'message' => 'لا توجد توقعات لليوم التالي'
                ];
            }

            $suggestions = [];
            $karatCategoryMap = $this->getKaratCategoryMapping();

            foreach ($tomorrowPredictions as $prediction) {
                $karat = $prediction->karat;
                
                if (!isset($karatCategoryMap[$karat])) {
                    continue;
                }

                $categoryId = $karatCategoryMap[$karat];
                
                // البحث عن السعر الحالي
                $currentPrice = collect($currentPrices)->firstWhere('category_id', $categoryId);
                
                if (!$currentPrice || !$currentPrice['sell_price']) {
                    continue;
                }

                $currentSellPrice = $currentPrice['sell_price'];
                $predictedPrice = $prediction->price_per_gram;
                $difference = $predictedPrice - $currentSellPrice;
                $percentageChange = ($difference / $currentSellPrice) * 100;

                $suggestions[] = [
                    'category_id' => $categoryId,
                    'category_name' => $currentPrice['category_name'],
                    'karat' => $karat,
                    'current_sell_price' => $currentSellPrice,
                    'predicted_price' => $predictedPrice,
                    'difference' => $difference,
                    'percentage_change' => round($percentageChange, 2),
                    'suggestion' => $this->getPriceSuggestion($percentageChange),
                    'urgency' => $this->getUrgencyLevel(abs($percentageChange))
                ];
            }

            // ترتيب حسب أهمية التغيير
            usort($suggestions, function ($a, $b) {
                return abs($b['percentage_change']) <=> abs($a['percentage_change']);
            });

            return [
                'success' => true,
                'suggestions' => $suggestions,
                'summary' => $this->generateSuggestionsSummary($suggestions)
            ];

        } catch (\Exception $e) {
            Log::error('Failed to generate price suggestions', [
                'currency' => $currency,
                'error' => $e->getMessage()
            ]);

            return [
                'success' => false,
                'message' => 'حدث خطأ في إنشاء اقتراحات الأسعار'
            ];
        }
    }

    /**
     * ربط العيارات بفئات النظام
     */
    private function getKaratCategoryMapping(): array
    {
        $categories = Category::where('CategoryType', 'Purity')
            ->where('CategoryName', 'NOT LIKE', '%كسر%')
            ->where('CategoryName', 'NOT LIKE', '%scrap%')
            ->get(['CategoryID', 'CategoryName']);

        $mapping = [];
        
        foreach ($categories as $category) {
            $name = strtolower($category->CategoryName);
            
            if (strpos($name, '24') !== false || strpos($name, 'pure') !== false) {
                $mapping['24'] = $category->CategoryID;
            } elseif (strpos($name, '22') !== false) {
                $mapping['22'] = $category->CategoryID;
            } elseif (strpos($name, '21') !== false) {
                $mapping['21'] = $category->CategoryID;
            } elseif (strpos($name, '18') !== false) {
                $mapping['18'] = $category->CategoryID;
            }
        }

        return $mapping;
    }

    /**
     * إنشاء اقتراح بناءً على نسبة التغيير
     */
    private function getPriceSuggestion(float $percentageChange): string
    {
        if ($percentageChange > 5) {
            return 'يُنصح برفع السعر بشكل كبير';
        } elseif ($percentageChange > 2) {
            return 'يُنصح برفع السعر تدريجياً';
        } elseif ($percentageChange > 0.5) {
            return 'يُنصح برفع السعر قليلاً';
        } elseif ($percentageChange < -5) {
            return 'يُنصح بخفض السعر بشكل كبير';
        } elseif ($percentageChange < -2) {
            return 'يُنصح بخفض السعر تدريجياً';
        } elseif ($percentageChange < -0.5) {
            return 'يُنصح بخفض السعر قليلاً';
        } else {
            return 'السعر مناسب - لا حاجة للتغيير';
        }
    }

    /**
     * تحديد مستوى الأهمية
     */
    private function getUrgencyLevel(float $absPercentageChange): string
    {
        if ($absPercentageChange > 5) {
            return 'عاجل';
        } elseif ($absPercentageChange > 2) {
            return 'مهم';
        } elseif ($absPercentageChange > 0.5) {
            return 'عادي';
        } else {
            return 'منخفض';
        }
    }

    /**
     * إنشاء ملخص الاقتراحات
     */
    private function generateSuggestionsSummary(array $suggestions): array
    {
        $totalSuggestions = count($suggestions);
        $urgentCount = count(array_filter($suggestions, fn($s) => $s['urgency'] === 'عاجل'));
        $importantCount = count(array_filter($suggestions, fn($s) => $s['urgency'] === 'مهم'));
        
        $increaseCount = count(array_filter($suggestions, fn($s) => $s['difference'] > 0));
        $decreaseCount = count(array_filter($suggestions, fn($s) => $s['difference'] < 0));

        return [
            'total_suggestions' => $totalSuggestions,
            'urgent_count' => $urgentCount,
            'important_count' => $importantCount,
            'price_increase_count' => $increaseCount,
            'price_decrease_count' => $decreaseCount,
            'no_change_count' => $totalSuggestions - $increaseCount - $decreaseCount
        ];
    }
}
