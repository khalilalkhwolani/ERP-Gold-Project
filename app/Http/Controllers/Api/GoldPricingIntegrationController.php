<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GoldPricePredictionIntegrationService;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class GoldPricingIntegrationController extends Controller
{
    private GoldPricePredictionIntegrationService $integrationService;

    public function __construct(GoldPricePredictionIntegrationService $integrationService)
    {
        $this->integrationService = $integrationService;
    }

    /**
     * تحويل توقعات الذكاء الاصطناعي إلى أسعار ذهب في النظام
     */
    public function convertPredictionsToGoldPrices(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'date' => 'required|date|after_or_equal:today|before:' . now()->addDays(30)->format('Y-m-d'),
            'currency' => 'required|string|in:SAR,YER,USD',
            'karat' => 'sometimes|string|in:18,21,22,24',
            'force_update' => 'sometimes|boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors(),
                'details' => [
                    'allowed_currencies' => ['SAR', 'YER', 'USD'],
                    'allowed_karats' => ['18', '21', '22', '24'],
                    'date_range' => 'من اليوم حتى 30 يوم قادم'
                ]
            ], 422);
        }

        try {
            $date = $request->get('date');
            $currency = $request->get('currency', 'YER');
            $forceUpdate = $request->boolean('force_update', false);

            Log::info('Converting predictions to gold prices', [
                'date' => $date,
                'currency' => $currency,
                'force_update' => $forceUpdate,
                'user_id' => auth()->id()
            ]);

            $result = $this->integrationService->convertPredictionsToGoldPrices($date, $currency, $forceUpdate);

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
     * الحصول على اقتراحات تعديل الأسعار
     */
    public function getPriceAdjustmentSuggestions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'currency' => 'string|in:SAR,YER,USD'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $currency = $request->get('currency', 'YER');

            $result = $this->integrationService->suggestPriceAdjustments($currency);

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
     * تطبيق اقتراحات الأسعار تلقائياً
     */
    public function applyPriceSuggestions(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'suggestions' => 'required|array',
            'suggestions.*.category_id' => 'required|integer',
            'suggestions.*.predicted_price' => 'required|numeric|min:0',
            'apply_margin' => 'boolean'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 400);
        }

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
