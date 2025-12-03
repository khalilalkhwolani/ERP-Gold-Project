<?php

namespace App\Listeners;

use App\Events\ApplicationBooted;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * مستمع تسخين الكاش عند بدء التطبيق
 */
class WarmUpCacheOnBoot
{
    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        $this->cacheService = $cacheService;
    }

    /**
     * Handle the event.
     */
    public function handle(ApplicationBooted $event): void
    {
        // التحقق من إعدادات التسخين التلقائي
        if (!config('app_cache.auto_warm.enabled', true)) {
            return;
        }

        if (!config('app_cache.auto_warm.on_boot', false)) {
            return;
        }

        try {
            Log::info('Starting cache warm-up on application boot');
            
            if (config('app_cache.auto_warm.critical_only', true)) {
                // تسخين الكاشات الحرجة فقط
                $this->warmCriticalCaches();
            } else {
                // تسخين جميع الكاشات
                $this->cacheService->warmUpCache();
            }
            
            Log::info('Cache warm-up on boot completed');
            
        } catch (\Exception $e) {
            Log::error('Cache warm-up on boot failed', [
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * تسخين الكاشات الحرجة فقط
     */
    protected function warmCriticalCaches(): void
    {
        $criticalCaches = config('app_cache.critical_caches', [
            'accounts_suppliers',
            'accounts_customers',
            'currencies_all'
        ]);

        foreach ($criticalCaches as $cache) {
            try {
                switch ($cache) {
                    case 'accounts_suppliers':
                        $this->cacheService->getSuppliers();
                        break;
                    case 'accounts_customers':
                        $this->cacheService->getCustomers();
                        break;
                    case 'currencies_all':
                        $this->cacheService->getCurrencies();
                        break;
                }
            } catch (\Exception $e) {
                Log::error("Failed to warm critical cache on boot: {$cache}", [
                    'error' => $e->getMessage()
                ]);
            }
        }
    }
}