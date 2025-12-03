<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;
use Symfony\Component\HttpFoundation\Response;

/**
 * Middleware للتأكد من تسخين الكاش
 * 
 * يتحقق من وجود البيانات الأساسية في الكاش ويقوم بتسخينها عند الحاجة
 */
class EnsureCacheWarmed
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle an incoming request.
     *
     * @param  \Closure(\Illuminate\Http\Request): (\Symfony\Component\HttpFoundation\Response)  $next
     */
    public function handle(Request $request, Closure $next): Response
    {
        // التحقق من وجود البيانات الأساسية في الكاش
        $stats = $this->cacheService->getCacheStats();
        
        $criticalCaches = ['accounts_suppliers', 'accounts_customers', 'currencies_all'];
        $missingCaches = [];
        
        foreach ($criticalCaches as $cache) {
            if (!$stats[$cache]['exists']) {
                $missingCaches[] = $cache;
            }
        }
        
        // إذا كانت هناك كاشات مفقودة، قم بتسخين الكاش
        if (!empty($missingCaches)) {
            Log::info('EnsureCacheWarmed: Missing critical caches, warming up...', [
                'missing' => $missingCaches,
                'route' => $request->route()?->getName()
            ]);
            
            try {
                // تسخين سريع للبيانات المفقودة فقط
                foreach ($missingCaches as $cache) {
                    $this->warmSpecificCache($cache);
                }
            } catch (\Exception $e) {
                Log::error('EnsureCacheWarmed: Failed to warm cache', [
                    'error' => $e->getMessage(),
                    'missing' => $missingCaches
                ]);
            }
        }

        return $next($request);
    }

    /**
     * تسخين كاش محدد
     */
    protected function warmSpecificCache(string $cacheKey): void
    {
        switch ($cacheKey) {
            case 'accounts_suppliers':
                $this->cacheService->getSuppliers();
                break;
            case 'accounts_customers':
                $this->cacheService->getCustomers();
                break;
            case 'accounts_cashbanks':
                $this->cacheService->getCashAndBanks();
                break;
            case 'currencies_all':
                $this->cacheService->getCurrencies();
                break;
            case 'products_active':
                $this->cacheService->getActiveProducts();
                break;
            case 'warehouses_all':
                $this->cacheService->getWarehouses();
                break;
            case 'categories_all':
                $this->cacheService->getCategories();
                break;
        }
    }
}