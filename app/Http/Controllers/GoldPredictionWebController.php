<?php

namespace App\Http\Controllers;

use App\Services\GoldPredictionService;
use App\Services\GoldPricePredictionIntegrationService;
use App\Models\GoldPricePrediction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Log;

class GoldPredictionWebController extends Controller
{
    private GoldPredictionService $predictionService;

    public function __construct(GoldPredictionService $predictionService)
    {
        $this->predictionService = $predictionService;
    }

    /**
     * عرض صفحة التوقعات الرئيسية
     */
    public function index(Request $request)
    {
        try {
            $days = $request->get('days', 7);
            $currency = $request->get('currency', 'YER'); // التركيز على الريال اليمني

            // جلب التوقعات المحفوظة (البيانات المجمعة للعرض)
            $predictions = $this->predictionService->getSavedPredictions($days, $currency);

            // جلب إحصائيات
            $stats = GoldPricePrediction::getStats();
            $apiHealth = $this->predictionService->checkApiHealth();

            return view('gold-predictions.index', compact(
                'predictions',
                'stats',
                'apiHealth',
                'days',
                'currency'
            ));

        } catch (\Exception $e) {
            Log::error('Error loading gold predictions page', ['error' => $e->getMessage()]);

            return view('gold-predictions.index', [
                'predictions' => [],
                'stats' => [],
                'apiHealth' => ['status' => 'unknown'],
                'days' => $days ?? 7,
                'currency' => $currency ?? 'YER',
                'error' => 'حدث خطأ في تحميل البيانات'
            ]);
        }
    }

    /**
     * عرض صفحة لوحة المعلومات
     */
    public function dashboard()
    {
        try {
            // جلب التوقعات لأسبوع (البيانات المسطحة)
            $weeklyPredictions = $this->predictionService->getSavedPredictionsFlat(7);

            // جلب الإحصائيات
            $stats = GoldPricePrediction::getStats();
            $apiHealth = $this->predictionService->checkApiHealth();

            // تحضير بيانات الرسم البياني
            $chartData = $this->prepareChartData($weeklyPredictions);

            return view('gold-predictions.dashboard', compact(
                'weeklyPredictions',
                'stats',
                'apiHealth',
                'chartData'
            ));

        } catch (\Exception $e) {
            Log::error('Error loading predictions dashboard', ['error' => $e->getMessage()]);

            return view('gold-predictions.dashboard', [
                'weeklyPredictions' => [],
                'stats' => [],
                'apiHealth' => ['status' => 'unknown'],
                'chartData' => [],
                'error' => 'حدث خطأ في تحميل لوحة المعلومات'
            ]);
        }
    }

    /**
     * تحضير بيانات الرسم البياني
     */
    private function prepareChartData(array $predictions): array
    {
        $chartData = [
            'labels' => [],
            'datasets' => [
                'karat_24_yer' => [],
                'karat_22_yer' => [],
                'karat_21_yer' => [],
                'karat_18_yer' => []
            ]
        ];

        // تجميع البيانات المسطحة حسب التاريخ والعيار
        $groupedData = [];
        foreach ($predictions as $prediction) {
            $date = $prediction['prediction_date']; // الآن هو string دائماً
            $karat = $prediction['karat'];
            $price = $prediction['price_per_gram'];

            if (!array_key_exists($date, $groupedData)) {
                $groupedData[$date] = [];
            }
            $groupedData[$date][$karat] = $price;
        }

        // تحضير بيانات الرسم البياني
        foreach ($groupedData as $date => $karatPrices) {
            $chartData['labels'][] = date('Y-m-d', strtotime($date));
            $chartData['datasets']['karat_24_yer'][] = $karatPrices['24'] ?? 0;
            $chartData['datasets']['karat_22_yer'][] = $karatPrices['22'] ?? 0;
            $chartData['datasets']['karat_21_yer'][] = $karatPrices['21'] ?? 0;
            $chartData['datasets']['karat_18_yer'][] = $karatPrices['18'] ?? 0;
        }

        return $chartData;
    }

    /**
     * AJAX endpoint للحصول على اقتراحات الأسعار
     */
    public function getPriceSuggestions(Request $request): JsonResponse
    {
        try {
            $currency = $request->get('currency', 'YER');

            $integrationService = app(GoldPricePredictionIntegrationService::class);
            $result = $integrationService->suggestPriceAdjustments($currency);

            if ($result['success']) {
                return response()->json([
                    'status' => 'success',
                    'data' => [
                        'suggestions' => $result['suggestions'],
                        'summary' => $result['summary'],
                        'currency' => $currency,
                        'generated_at' => now()->toISOString()
                    ]
                ]);
            } else {
                return response()->json([
                    'status' => 'error',
                    'message' => $result['message']
                ], 404);
            }

        } catch (\Exception $e) {
            Log::error('Error generating price adjustment suggestions', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في إنشاء اقتراحات الأسعار'
            ], 500);
        }
    }

    /**
     * AJAX endpoint لتحويل التوقعات إلى أسعار ذهب
     */
    public function convertPredictions(Request $request): JsonResponse
    {
        $request->validate([
            'date' => 'required|date',
            'currency' => 'string|in:SAR,YER,USD'
        ]);

        try {
            $date = $request->get('date');
            $currency = $request->get('currency', 'YER');

            $integrationService = app(GoldPricePredictionIntegrationService::class);
            $result = $integrationService->convertPredictionsToGoldPrices($date, $currency);

            return response()->json([
                'status' => $result['success'] ? 'success' : 'error',
                'message' => $result['message'],
                'data' => [
                    'converted_count' => $result['converted_count'],
                    'date' => $date,
                    'currency' => $currency
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error converting predictions to gold prices', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في تحويل التوقعات'
            ], 500);
        }
    }

    /**
     * AJAX endpoint لتطبيق اقتراحات الأسعار
     */
    public function applySuggestions(Request $request): JsonResponse
    {
        $request->validate([
            'suggestions' => 'required|array',
            'suggestions.*.category_id' => 'required|integer',
            'suggestions.*.predicted_price' => 'required|numeric|min:0',
            'apply_margin' => 'boolean'
        ]);

        try {
            $suggestions = $request->get('suggestions');
            $applyMargin = $request->get('apply_margin', true);
            $appliedCount = 0;

            foreach ($suggestions as $suggestion) {
                $sellPrice = $suggestion['predicted_price'];
                $buyPrice = $applyMargin ? $sellPrice * 0.95 : $sellPrice * 0.98;

                \App\Models\GoldPrice::updateOrCreate(
                    [
                        'category_id' => $suggestion['category_id'],
                        'price_date' => now()->toDateString()
                    ],
                    [
                        'buy_price_per_gram' => $buyPrice,
                        'sell_price_per_gram' => $sellPrice,
                        'user_id' => auth()->id(),
                        'created_at' => now()
                    ]
                );

                $appliedCount++;
            }

            return response()->json([
                'status' => 'success',
                'message' => "تم تطبيق {$appliedCount} اقتراح بنجاح",
                'data' => [
                    'applied_count' => $appliedCount,
                    'total_suggestions' => count($suggestions)
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error applying price suggestions', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في تطبيق اقتراحات الأسعار'
            ], 500);
        }
    }
}
