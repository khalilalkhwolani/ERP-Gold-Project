<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * أمر مسح الكاش
 */
class CacheClear extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:clear-app 
                            {type? : Type of cache to clear (accounts, products, currencies, all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Clear application cache';

    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    /**
     * Execute the console command.
     */
    public function handle()
    {
        $type = $this->argument('type') ?? 'all';

        $this->info("🗑️  Clearing cache: {$type}");

        try {
            $startTime = microtime(true);
            $cleared = [];
            
            switch ($type) {
                case 'accounts':
                    $cleared = $this->clearAccountCaches();
                    break;
                case 'products':
                    $cleared = $this->clearProductCaches();
                    break;
                case 'currencies':
                    $cleared = $this->clearCurrencyCaches();
                    break;
                case 'all':
                default:
                    $cleared = $this->clearAllCaches();
                    break;
            }
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->info("✅ Cache cleared in {$duration} seconds");
            $this->info("📋 Cleared caches: " . implode(', ', $cleared));
            
            Log::info('Cache cleared', [
                'type' => $type,
                'cleared' => $cleared,
                'duration' => $duration
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('❌ Cache clear failed: ' . $e->getMessage());
            
            Log::error('Cache clear failed', [
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            
            return 1;
        }
    }

    /**
     * مسح كاشات الحسابات
     */
    protected function clearAccountCaches(): array
    {
        $caches = [
            'accounts_tree',
            'accounts_suppliers',
            'accounts_customers',
            'accounts_cashbanks',
            'accounts_all_active'
        ];

        foreach ($caches as $cache) {
            $this->cacheService->invalidateCache($cache);
        }

        return $caches;
    }

    /**
     * مسح كاشات المنتجات
     */
    protected function clearProductCaches(): array
    {
        $caches = ['products_active'];

        foreach ($caches as $cache) {
            $this->cacheService->invalidateCache($cache);
        }

        return $caches;
    }

    /**
     * مسح كاشات العملات
     */
    protected function clearCurrencyCaches(): array
    {
        $caches = ['currencies_all'];

        foreach ($caches as $cache) {
            $this->cacheService->invalidateCache($cache);
        }

        return $caches;
    }

    /**
     * مسح جميع الكاشات
     */
    protected function clearAllCaches(): array
    {
        $allCaches = array_merge(
            $this->clearAccountCaches(),
            $this->clearProductCaches(),
            $this->clearCurrencyCaches(),
            ['warehouses_all', 'categories_all']
        );

        // مسح الكاشات الإضافية
        $this->cacheService->invalidateCache('warehouses_all');
        $this->cacheService->invalidateCache('categories_all');

        return $allCaches;
    }
}