<?php

namespace App\Http\Controllers\System;

use App\Http\Controllers\Controller;
use App\Services\CacheService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Log;

/**
 * كنترولر إدارة الكاش
 * 
 * يوفر واجهات لإدارة ومراقبة نظام التخزين المؤقت
 */
class CacheController extends Controller
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * عرض لوحة تحكم الكاش
     */
    public function dashboard()
    {
        $stats = $this->cacheService->getCacheStats();
        
        return view('admin.cache.dashboard', compact('stats'));
    }

    /**
     * تسخين الكاش (تحميل جميع البيانات مسبقاً)
     */
    public function warmUp(Request $request)
    {
        try {
            // Optional date for gold price warmup
            $date = $request->input('date');
            $this->cacheService->warmUpCache();
            if ($date) {
                $this->cacheService->warmGoldPricesForDate($date);
            }
            
            return response()->json([
                'success' => true,
                'message' => 'تم تسخين الكاش بنجاح'
            ]);
        } catch (\Exception $e) {
            Log::error('Cache warm-up failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في تسخين الكاش: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * مسح كاش محدد
     */
    public function clear(Request $request)
    {
        $type = $request->input('type', 'all');
        
        try {
            switch ($type) {
                case 'accounts':
                    $this->cacheService->invalidateAccountsCache();
                    $message = 'تم مسح كاش الحسابات';
                    break;
                case 'products':
                    $this->cacheService->invalidateProductsCache();
                    $message = 'تم مسح كاش المنتجات';
                    break;
                case 'currencies':
                    $this->cacheService->invalidateCurrenciesCache();
                    $message = 'تم مسح كاش العملات';
                    break;
                case 'warehouses':
                    $this->cacheService->invalidateWarehousesCache();
                    $message = 'تم مسح كاش المخازن';
                    break;
                case 'categories':
                    $this->cacheService->invalidateCategoriesCache();
                    $message = 'تم مسح كاش الفئات';
                    break;
                case 'all':
                default:
                    $this->cacheService->invalidateAllCache();
                    $message = 'تم مسح جميع الكاش';
                    break;
            }
            
            return response()->json([
                'success' => true,
                'message' => $message
            ]);
        } catch (\Exception $e) {
            Log::error('Cache clear failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في مسح الكاش: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على إحصائيات الكاش
     */
    public function stats()
    {
        $stats = $this->cacheService->getCacheStats();
        
        return response()->json([
            'success' => true,
            'data' => $stats
        ]);
    }

    /**
     * البحث في البيانات المخزنة مؤقتاً
     */
    public function search(Request $request)
    {
        $query = $request->input('q', '');
        $type = $request->input('type', 'accounts');
        
        if (empty($query)) {
            return response()->json([
                'success' => false,
                'message' => 'يجب إدخال نص للبحث'
            ]);
        }
        
        try {
            $results = match($type) {
                'accounts' => $this->cacheService->searchAccounts($query),
                'products' => $this->cacheService->searchProducts($query),
                default => collect([])
            };
            
            return response()->json([
                'success' => true,
                'data' => $results->take(20)->values()
            ]);
        } catch (\Exception $e) {
            Log::error('Cache search failed: ' . $e->getMessage());
            
            return response()->json([
                'success' => false,
                'message' => 'فشل في البحث: ' . $e->getMessage()
            ], 500);
        }
    }
}