<?php

namespace App\Console\Commands;

use App\Services\CacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;

/**
 * أمر مراقبة أداء الكاش
 */
class CacheMonitorCommand extends Command
{
    protected $signature = 'cache:monitor {--watch : Watch mode - continuous monitoring}';
    protected $description = 'مراقبة أداء نظام التخزين المؤقت';

    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    public function handle(): int
    {
        if ($this->option('watch')) {
            return $this->watchMode();
        }

        return $this->singleCheck();
    }

    protected function singleCheck(): int
    {
        $this->info('🔍 فحص أداء الكاش...');
        $this->newLine();

        $stats = $this->cacheService->getCacheStats();
        $this->displayPerformanceMetrics($stats);

        return self::SUCCESS;
    }

    protected function watchMode(): int
    {
        $this->info('👁️  وضع المراقبة المستمرة (اضغط Ctrl+C للخروج)');
        $this->newLine();

        while (true) {
            // مسح الشاشة
            system('cls');
            
            $this->info('🔍 مراقبة الكاش - ' . now()->format('Y-m-d H:i:s'));
            $this->line(str_repeat('=', 60));

            $stats = $this->cacheService->getCacheStats();
            $this->displayPerformanceMetrics($stats);

            $this->newLine();
            $this->comment('التحديث التالي خلال 10 ثوان...');

            sleep(10);
        }

        return self::SUCCESS;
    }

    protected function displayPerformanceMetrics(array $stats): void
    {
        $totalSize = 0;
        $totalItems = 0;
        $cachedCount = 0;
        $largestCache = ['name' => '', 'size' => 0];
        $mostPopulated = ['name' => '', 'items' => 0];

        foreach ($stats as $name => $data) {
            if ($data['exists']) {
                $cachedCount++;
                $totalSize += $data['size'];
                $totalItems += $data['items'];

                if ($data['size'] > $largestCache['size']) {
                    $largestCache = ['name' => $name, 'size' => $data['size']];
                }

                if ($data['items'] > $mostPopulated['items']) {
                    $mostPopulated = ['name' => $name, 'items' => $data['items']];
                }
            }
        }

        // عرض المقاييس الأساسية
        $this->table(
            ['المقياس', 'القيمة'],
            [
                ['إجمالي الكاشات', count($stats)],
                ['الكاشات النشطة', $cachedCount],
                ['معدل النجاح', round(($cachedCount / count($stats)) * 100, 1) . '%'],
                ['الحجم الإجمالي', $this->formatBytes($totalSize)],
                ['إجمالي العناصر', number_format($totalItems)],
                ['متوسط حجم الكاش', $cachedCount > 0 ? $this->formatBytes($totalSize / $cachedCount) : '0 B'],
                ['متوسط العناصر', $cachedCount > 0 ? round($totalItems / $cachedCount, 1) : 0],
            ]
        );

        // عرض أكبر الكاشات
        if ($largestCache['name']) {
            $this->newLine();
            $this->info('📊 تفاصيل الأداء:');
            $this->line("   • أكبر كاش: {$this->getCacheDisplayName($largestCache['name'])} ({$this->formatBytes($largestCache['size'])})");
            $this->line("   • أكثر كاش عناصر: {$this->getCacheDisplayName($mostPopulated['name'])} ({$mostPopulated['items']} عنصر)");
        }

        // تحذيرات الأداء
        $this->displayPerformanceWarnings($stats, $totalSize);
    }

    protected function displayPerformanceWarnings(array $stats, int $totalSize): void
    {
        $warnings = [];

        // تحذير من الحجم الكبير (أكثر من 1 MB)
        if ($totalSize > 1024 * 1024) {
            $warnings[] = '⚠️  حجم الكاش كبير جداً (' . $this->formatBytes($totalSize) . ')';
        }

        // تحذير من الكاشات المفقودة
        $missingCaches = array_filter($stats, fn($data) => !$data['exists']);
        if (count($missingCaches) > 0) {
            $warnings[] = '⚠️  ' . count($missingCaches) . ' كاش غير مخزن';
        }

        // تحذير من الكاشات الفارغة
        $emptyCaches = array_filter($stats, fn($data) => $data['exists'] && $data['items'] == 0);
        if (count($emptyCaches) > 0) {
            $warnings[] = '⚠️  ' . count($emptyCaches) . ' كاش فارغ';
        }

        if (!empty($warnings)) {
            $this->newLine();
            $this->warn('تحذيرات الأداء:');
            foreach ($warnings as $warning) {
                $this->line("   {$warning}");
            }
        }

        // توصيات التحسين
        $this->displayOptimizationTips($stats, $totalSize);
    }

    protected function displayOptimizationTips(array $stats, int $totalSize): void
    {
        $tips = [];

        // نصائح بناءً على الحجم
        if ($totalSize > 512 * 1024) { // أكثر من 512 KB
            $tips[] = '💡 فكر في تقليل TTL للكاشات الكبيرة';
        }

        // نصائح بناءً على معدل النجاح
        $hitRate = (count(array_filter($stats, fn($data) => $data['exists'])) / count($stats)) * 100;
        if ($hitRate < 80) {
            $tips[] = '💡 معدل النجاح منخفض - فكر في تسخين الكاش';
        }

        // نصائح عامة
        if (count($stats) > 10) {
            $tips[] = '💡 عدد الكاشات كبير - راجع الحاجة لكل منها';
        }

        if (!empty($tips)) {
            $this->newLine();
            $this->info('نصائح التحسين:');
            foreach ($tips as $tip) {
                $this->line("   {$tip}");
            }
        }
    }

    protected function formatBytes(int $bytes): string
    {
        if ($bytes >= 1024 * 1024) {
            return round($bytes / (1024 * 1024), 2) . ' MB';
        } elseif ($bytes >= 1024) {
            return round($bytes / 1024, 2) . ' KB';
        }
        return $bytes . ' B';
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