<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;

/**
 * أمر إدارة الكاش من سطر الأوامر
 */
class CacheManagement extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:manage 
                            {action : The action to perform (warm-up, clear, stats)}
                            {--type= : The cache type to operate on (accounts, products, currencies, warehouses, categories, all)}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Manage application cache (warm-up, clear, stats)';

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
        $action = $this->argument('action');
        $type = $this->option('type') ?? 'all';

        switch ($action) {
            case 'warm-up':
                return $this->warmUpCache();
            case 'clear':
                return $this->clearCache($type);
            case 'stats':
                return $this->showStats();
            default:
                $this->error("Unknown action: {$action}");
                $this->info("Available actions: warm-up, clear, stats");
                return 1;
        }
    }

    /**
     * تسخين الكاش
     */
    protected function warmUpCache(): int
    {
        $this->info('Starting cache warm-up...');
        
        try {
            $this->cacheService->warmUpCache();
            $this->info('✅ Cache warm-up completed successfully!');
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Cache warm-up failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * مسح الكاش
     */
    protected function clearCache(string $type): int
    {
        $this->info("Clearing {$type} cache...");
        
        try {
            switch ($type) {
                case 'accounts':
                    $this->cacheService->invalidateAccountsCache();
                    break;
                case 'products':
                    $this->cacheService->invalidateProductsCache();
                    break;
                case 'currencies':
                    $this->cacheService->invalidateCurrenciesCache();
                    break;
                case 'warehouses':
                    $this->cacheService->invalidateWarehousesCache();
                    break;
                case 'categories':
                    $this->cacheService->invalidateCategoriesCache();
                    break;
                case 'all':
                default:
                    $this->cacheService->invalidateAllCache();
                    break;
            }
            
            $this->info("✅ {$type} cache cleared successfully!");
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Cache clear failed: ' . $e->getMessage());
            return 1;
        }
    }

    /**
     * عرض إحصائيات الكاش
     */
    protected function showStats(): int
    {
        $this->info('Cache Statistics:');
        $this->line('');
        
        $stats = $this->cacheService->getCacheStats();
        
        $headers = ['Cache Key', 'Status', 'Size (bytes)'];
        $rows = [];
        
        foreach ($stats as $name => $data) {
            $rows[] = [
                $name,
                $data['exists'] ? '✅ Cached' : '❌ Not Cached',
                number_format($data['size'])
            ];
        }
        
        $this->table($headers, $rows);
        
        return 0;
    }
}