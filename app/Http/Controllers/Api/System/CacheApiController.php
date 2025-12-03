<?php

namespace App\Http\Controllers\Api\System;

use App\Http\Controllers\Controller;
use App\Services\CacheService;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Gate;
use Illuminate\Support\Facades\Log;

/**
 * API Controller for Cache Management Operations
 *
 * This controller provides API endpoints for managing system cache,
 * including statistics, clearing cache, and cache health monitoring.
 *
 * @package App\Http\Controllers\Api
 * @author Gold Trading System
 * @version 1.0
 *
 * @api {group} Cache API endpoints for cache management and monitoring
 */
class CacheApiController extends Controller
{
    /**
     * Cache service instance
     *
     * @var CacheService
     */
    protected CacheService $cacheService;

    /**
     * Constructor - Inject CacheService dependency
     *
     * @param CacheService $cacheService The cache service
     */
    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Get cache statistics and performance metrics
     *
     * This endpoint returns comprehensive cache statistics including
     * hit rates, memory usage, and performance metrics.
     *
     * @api {get} /api/cache/stats Get Cache Statistics
     * @apiName GetCacheStats
     * @apiGroup Cache
     * @apiVersion 1.0.0
     * @apiHeader {String} Authorization Bearer JWT token
     * @apiPermission admin
     *
     * @apiSuccess {Boolean} success Operation success status
     * @apiSuccess {Object} data Cache statistics object
     * @apiSuccess {String} message Success message
     *
     * @apiSuccessExample {json} Success Response:
     *     HTTP/1.1 200 OK
     *     {
     *       "success": true,
     *       "data": {
     *         "hit_rate": 85.5,
     *         "memory_usage": "45MB",
     *         "total_keys": 1250,
     *         "expired_keys": 23
     *       },
     *       "message": "Cache statistics retrieved successfully"
     *     }
     *
     * @apiError {Boolean} success Operation failure status
     * @apiError {String} message Error message
     * @apiError {String} error Detailed error information
     *
     * @return JsonResponse JSON response with cache statistics or error
     */
    public function stats(): JsonResponse
    {
        try {
            // Get cache statistics from service
            $stats = $this->cacheService->getCacheStats();

            return response()->json([
                'success' => true,
                'data' => $stats,
                'message' => 'Cache statistics retrieved successfully'
            ]);

        } catch (\Exception $e) {
            // Log error for debugging
            Log::error('API: Failed to get cache stats', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve cache statistics',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تسخين الكاش
     */
    public function warmUp(Request $request): JsonResponse
    {
        abort_unless(Gate::allows('Manage_Settings'), 403);

        try {
            $criticalOnly = $request->boolean('critical_only', false);
            $force = $request->boolean('force', false);
            
            $startTime = microtime(true);
            
            if ($criticalOnly) {
                $this->warmCriticalCaches($force);
                $message = 'Critical caches warmed up successfully';
            } else {
                $this->cacheService->warmUpCache($force);
                $message = 'All caches warmed up successfully';
            }
            
            $duration = round(microtime(true) - $startTime, 2);
            
            Log::info('API: Cache warm-up completed', [
                'critical_only' => $criticalOnly,
                'force' => $force,
                'duration' => $duration
            ]);
            
            return response()->json([
                'success' => true,
                'message' => $message,
                'duration' => $duration
            ]);
            
        } catch (\Exception $e) {
            Log::error('API: Cache warm-up failed', [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Cache warm-up failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * مسح الكاش
     */
    public function clear(Request $request): JsonResponse
    {
        abort_unless(Gate::allows('Manage_Settings'), 403);

        try {
            $type = $request->input('type', 'all');
            $startTime = microtime(true);
            
            $cleared = [];
            
            switch ($type) {
                case 'accounts':
                    $this->cacheService->invalidateAccountsCache();
                    $cleared = ['accounts'];
                    break;
                    
                case 'products':
                    $this->cacheService->invalidateProductsCache();
                    $cleared = ['products'];
                    break;
                    
                case 'currencies':
                    $this->cacheService->invalidateCurrenciesCache();
                    $cleared = ['currencies'];
                    break;
                    
                case 'warehouses':
                    $this->cacheService->invalidateWarehousesCache();
                    $cleared = ['warehouses'];
                    break;
                    
                case 'categories':
                    $this->cacheService->invalidateCategoriesCache();
                    $cleared = ['categories'];
                    break;
                    
                default:
                    $this->cacheService->invalidateAllCache();
                    $cleared = ['all'];
                    break;
            }
            
            $duration = round(microtime(true) - $startTime, 2);
            
            Log::info('API: Cache cleared', [
                'type' => $type,
                'cleared' => $cleared,
                'duration' => $duration
            ]);
            
            return response()->json([
                'success' => true,
                'message' => 'Cache cleared successfully',
                'cleared' => $cleared,
                'duration' => $duration
            ]);
            
        } catch (\Exception $e) {
            Log::error('API: Cache clear failed', [
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Cache clear failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على بيانات مخزنة مؤقتاً
     */
    public function getData(Request $request): JsonResponse
    {
        try {
            $type = $request->input('type');
            $refresh = $request->boolean('refresh', false);
            
            $data = match($type) {
                'suppliers' => $this->cacheService->getSuppliers($refresh),
                'customers' => $this->cacheService->getCustomers($refresh),
                'cashbanks' => $this->cacheService->getCashAndBanks($refresh),
                'currencies' => $this->cacheService->getCurrencies($refresh),
                'products' => $this->cacheService->getActiveProducts($refresh),
                'warehouses' => $this->cacheService->getWarehouses($refresh),
                'categories' => $this->cacheService->getCategories($refresh),
                'accounts_tree' => $this->cacheService->getAccountsTree($refresh),
                default => null
            };
            
            if ($data === null) {
                return response()->json([
                    'success' => false,
                    'message' => 'Invalid data type requested'
                ], 400);
            }
            
            return response()->json([
                'success' => true,
                'data' => $data,
                'type' => $type,
                'from_cache' => !$refresh
            ]);
            
        } catch (\Exception $e) {
            Log::error('API: Failed to get cached data', [
                'type' => $request->input('type'),
                'error' => $e->getMessage()
            ]);
            
            return response()->json([
                'success' => false,
                'message' => 'Failed to retrieve data',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تسخين الكاشات الحرجة
     */
    protected function warmCriticalCaches(bool $force = false): void
    {
        $criticalCaches = [
            'accounts_suppliers',
            'accounts_customers',
            'currencies_all'
        ];

        foreach ($criticalCaches as $cache) {
            switch ($cache) {
                case 'accounts_suppliers':
                    $this->cacheService->getSuppliers($force);
                    break;
                case 'accounts_customers':
                    $this->cacheService->getCustomers($force);
                    break;
                case 'currencies_all':
                    $this->cacheService->getCurrencies($force);
                    break;
            }
        }
    }
}