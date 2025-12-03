<?php

namespace App\Console\Commands;

use Illuminate\Console\Command;
use App\Services\CacheService;
use Illuminate\Support\Facades\Log;

/**
 * أمر تسخين الكاش المجدول
 */
class WarmUpCache extends Command
{
    /**
     * The name and signature of the console command.
     *
     * @var string
     */
    protected $signature = 'cache:warm-up-scheduled';

    /**
     * The console command description.
     *
     * @var string
     */
    protected $description = 'Warm up application cache (scheduled task)';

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
        $this->info('Starting scheduled cache warm-up...');
        Log::info('Scheduled cache warm-up started');
        
        try {
            $startTime = microtime(true);
            
            $this->cacheService->warmUpCache();
            
            $endTime = microtime(true);
            $duration = round($endTime - $startTime, 2);
            
            $this->info("✅ Scheduled cache warm-up completed in {$duration} seconds");
            Log::info("Scheduled cache warm-up completed", ['duration' => $duration]);
            
            return 0;
        } catch (\Exception $e) {
            $this->error('❌ Scheduled cache warm-up failed: ' . $e->getMessage());
            Log::error('Scheduled cache warm-up failed', [
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);
            
            return 1;
        }
    }
}