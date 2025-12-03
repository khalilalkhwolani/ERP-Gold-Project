<?php

namespace App\Console\Commands;

use App\Services\CacheService;
use Illuminate\Console\Command;

/**
 * أمر عرض إحصائيات الكاش
 */
class CacheStatsCommand extends Command
{
    protected $signature = 'cache:stats {--json : Output as JSON}';
    protected $description = 'عرض إحصائيات مفصلة عن حالة الكاش';

    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    public function handle(): int
    {
        try {
            $stats = $this->cacheService->getCacheStats();
            
            if ($this->option('json')) {
                $this->line(json_encode($stats, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE));
                return self::SUCCESS;
            }

            $this->displayStats($stats);
            return self::SUCCESS;
            
        } catch (\Exception $e) {
            $this->error("خطأ في جلب إحصائيات الكاش: " . $e->getMessage());
            return self::FAILURE;
        }
    }

    protected function displayStats(array $stats): void
    {
        $this->info('📊 إحصائيات الكاش');
        $this->newLine();

        $headers = ['نوع البيانات', 'الحالة', 'الحجم (KB)', 'العناصر'];
        $rows = [];

        $totalSize = 0;
        $totalCached = 0;
        $totalItems = 0;

        foreach ($stats as $name => $data) {
            $sizeKB = round($data['size'] / 1024, 2);
            $status = $data['exists'] ? '✅ مخزن' : '❌ غير مخزن';
            $items = $data['items'] ?? 0;
            
            $rows[] = [
                $this->getCacheDisplayName($name),
                $status,
                $data['exists'] ? $sizeKB : '-',
                $data['exists'] ? $items : '-'
            ];

            if ($data['exists']) {
                $totalSize += $data['size'];
                $totalCached++;
                $totalItems += $items;
            }
        }

        $this->table($headers, $rows);
        
        $this->newLine();
        $this->info("📈 ملخص الإحصائيات:");
        $this->line("   • إجمالي الكاشات: " . count($stats));
        $this->line("   • الكاشات المخزنة: {$totalCached}");
        $this->line("   • الحجم الإجمالي: " . round($totalSize / 1024, 2) . " KB");
        $this->line("   • إجمالي العناصر: {$totalItems}");
        
        $hitRate = count($stats) > 0 ? round(($totalCached / count($stats)) * 100, 1) : 0;
        $this->line("   • معدل النجاح: {$hitRate}%");
    }

    protected function getCacheDisplayName(string $name): string
    {
        $names = [
            'accounts_tree' => 'شجرة الحسابات',
            'accounts_suppliers' => 'الموردين',
            'accounts_customers' => 'العملاء',
            'accounts_cashbanks' => 'الصناديق والبنوك',
            'accounts_all_active' => 'جميع الحسابات النشطة',
            'products_active' => 'المنتجات النشطة',
            'currencies_all' => 'العملات',
            'warehouses_all' => 'المخازن',
            'categories_all' => 'الفئات'
        ];
        
        return $names[$name] ?? $name;
    }
}