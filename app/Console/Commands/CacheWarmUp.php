<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * أمر تسخين الكاش اليدوي
 */
class CacheWarmUp extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:warm-up 
                            {--critical : Warm up only critical caches}
                            {--force : Force refresh existing caches}';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm up application cache manually';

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
        $criticalOnly = $this->option('critical');
        $force = $this->option('force');

        $this->info('🔥 Starting cache warm-up...');
        if ($criticalOnly) {
            $this->info('📋 Mode: Critical caches only');
        }
        if ($force) {
            $this->info('⚡ Mode: Force refresh');
        }

        try {
            $startTime = microtime(true);
            
            if ($criticalOnly) {
                $this->warmCriticalCaches($force);
            } else {
                $this->cacheService->warmUpCache($force);
            }
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->info("✅ Cache warm-up completed in {$duration} seconds");
            
            Log::info('Manual cache warm-up completed', [
                'duration' => $duration,
                'critical_only' => $criticalOnly,
                'force' => $force
            ]);
            
            return 0;
            
        } catch (\Exception $e) {
            $this->error('❌ Cache warm-up failed: ' . $e->getMessage());
            
            Log::error('Manual cache warm-up failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }

    /**
     * تسخين الكاشات الحرجة فقط
     */
    protected function warmCriticalCaches(bool $force): void
    {
        $criticalCaches = config('app_cache.critical_caches', [
            'accounts_suppliers',
            'accounts_customers', 
            'currencies_all'
        ]);

        $bar = $this->output->createProgressBar(count($criticalCaches));
        $bar->start();

        foreach ($criticalCaches as $cache) {
            try {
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
                
                $bar->advance();
                
            } catch (\Exception $e) {
                $this->error("Failed to warm cache: {$cache}");
                Log::error("Failed to warm critical cache: {$cache}", [
                    'error' => $e->getMessage()
                ]);
            }
        }

        $bar->finish();
        $this->newLine();
    }
}