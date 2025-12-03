<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\GoldPredictionService;
use App\Models\GoldPricePrediction;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Log;

class GoldPredictionController extends Controller
{
    private GoldPredictionService $predictionService;

    public function __construct(GoldPredictionService $predictionService)
    {
        $this->predictionService = $predictionService;
    }

    /**
     * الحصول على التوقعات المحفوظة
     */
    public function index(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'days' => 'integer|min:1|max:30',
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
            $days = $request->get('days', 7);
            $currency = $request->get('currency');

            $predictions = $this->predictionService->getSavedPredictions($days, $currency);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'predictions' => $predictions,
                    'meta' => [
                        'days_requested' => $days,
                        'currency_filter' => $currency,
                        'total_records' => count($predictions)
                    ]
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching saved predictions', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في جلب التوقعات المحفوظة'
            ], 500);
        }
    }

    /**
     * تحديث التوقعات (جلب جديد من Flask API)
     */
    public function update(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'days' => 'integer|min:1|max:30'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $days = $request->get('days', 7);

            $result = $this->predictionService->updatePredictions($days);

            if ($result['success']) {
                return response()->json([
                    'status' => 'success',
                    'message' => 'تم تحديث التوقعات بنجاح',
                    'data' => [
                        'predictions' => $result['predictions'],
                        'meta' => [
                            'saved_count' => $result['saved_count'],
                            'deleted_old_count' => $result['deleted_old_count'],
                            'updated_at' => now()->toISOString()
                        ]
                    ]
                ]);
            } else {
                return response()->json([
                    'status' => 'partial_success',
                    'message' => 'فشل في جلب توقعات جديدة، تم إرجاع البيانات المحفوظة سابقاً',
                    'data' => [
                        'predictions' => $result['predictions'],
                        'error' => $result['error']
                    ]
                ], 206); // Partial Content
            }

        } catch (\Exception $e) {
            Log::error('Error updating predictions', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في تحديث التوقعات'
            ], 500);
        }
    }

    /**
     * الحصول على إحصائيات التوقعات
     */
    public function stats(): JsonResponse
    {
        try {
            $stats = GoldPricePrediction::getStats();
            $apiHealth = $this->predictionService->checkApiHealth();

            return response()->json([
                'status' => 'success',
                'data' => [
                    'database_stats' => $stats,
                    'api_health' => $apiHealth,
                    'generated_at' => now()->toISOString()
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error fetching prediction stats', ['error' => $e->getMessage()]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في جلب الإحصائيات'
            ], 500);
        }
    }

    /**
     * حذف التوقعات القديمة
     */
    public function cleanup(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'days_to_keep' => 'integer|min:1|max:365'
        ]);

        if ($validator->fails()) {
            return response()->json([
                'status' => 'error',
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 400);
        }

        try {
            $daysToKeep = $request->get('days_to_keep', 30);
            $deletedCount = GoldPricePrediction::cleanOldPredictions($daysToKeep);

            return response()->json([
                'status' => 'success',
                'message' => 'تم تنظيف التوقعات القديمة بنجاح',
                'data' => [
                    'deleted_count' => $deletedCount,
                    'days_kept' => $daysToKeep
                ]
            ]);

        } catch (\Exception $e) {
            Log::error('Error cleaning up old predictions', [
                'error' => $e->getMessage(),
                'request' => $request->all()
            ]);

            return response()->json([
                'status' => 'error',
                'message' => 'حدث خطأ في تنظيف التوقعات القديمة'
            ], 500);
        }
    }

    /**
     * فحص حالة Flask API
     */
    public function healthCheck(): JsonResponse
    {
        try {
            $health = $this->predictionService->checkApiHealth();

            return response()->json([
                'status' => 'success',
                'data' => $health
            ]);

        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في فحص حالة API',
                'error' => $e->getMessage()
            ], 500);
        }
    }
}
