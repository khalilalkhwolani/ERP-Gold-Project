<?php

namespace App\Console\Commands;

use App\Services\CacheService;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\DB;

/**
 * أمر تحليل استخدام الكاش
 */
class CacheAnalyzeCommand extends Command
{
    protected $signature = 'cache:analyze {--detailed : Show detailed analysis}';
    protected $description = 'تحليل مفصل لاستخدام وأداء نظام التخزين المؤقت';

    protected CacheService $cacheService;

    public function __construct(CacheService $cacheService)
    {
        parent::__construct();
        $this->cacheService = $cacheService;
    }

    public function handle(): int
    {
        $this->info('🔬 تحليل نظام التخزين المؤقت');
        $this->newLine();

        $stats = $this->cacheService->getCacheStats();
        
        $this->analyzeOverallHealth($stats);
        $this->analyzeCacheEfficiency($stats);
        $this->analyzeDataDistribution($stats);
        
        if ($this->option('detailed')) {
            $this->detailedAnalysis($stats);
        }

        $this->provideRecommendations($stats);

        return self::SUCCESS;
    }

    protected function analyzeOverallHealth(array $stats): void
    {
        $this->info('🏥 الصحة العامة للنظام');
        $this->line(str_repeat('-', 40));

        $totalCaches = count($stats);
        $activeCaches = count(array_filter($stats, fn($data) => $data['exists']));
        $healthScore = ($activeCaches / $totalCaches) * 100;

        $healthStatus = match(true) {
            $healthScore >= 90 => ['🟢 ممتاز', 'success'],
            $healthScore >= 70 => ['🟡 جيد', 'comment'],
            $healthScore >= 50 => ['🟠 متوسط', 'warn'],
            default => ['🔴 ضعيف', 'error']
        };

        $this->line("   حالة النظام: {$healthStatus[0]} ({$healthScore}%)");
        $this->line("   الكاشات النشطة: {$activeCaches}/{$totalCaches}");
        
        if ($healthScore < 80) {
            $this->{$healthStatus[1]}("   تحذير: معدل نجاح الكاش أقل من المطلوب");
        }

        $this->newLine();
    }

    protected function analyzeCacheEfficiency(array $stats): void
    {
        $this->info('⚡ كفاءة الكاش');
        $this->line(str_repeat('-', 40));

        $totalSize = array_sum(array_column($stats, 'size'));
        $totalItems = array_sum(array_column($stats, 'items'));
        
        // حساب متوسط حجم العنصر
        $avgItemSize = $totalItems > 0 ? $totalSize / $totalItems : 0;
        
        // تحليل توزيع الأحجام
        $sizes = array_column($stats, 'size');
        $maxSize = max($sizes);
        $minSize = min(array_filter($sizes)); // تجاهل الأصفار
        
        $this->line("   إجمالي الحجم: " . $this->formatBytes($totalSize));
        $this->line("   متوسط حجم العنصر: " . $this->formatBytes($avgItemSize));
        $this->line("   أكبر كاش: " . $this->formatBytes($maxSize));
        $this->line("   أصغر كاش: " . $this->formatBytes($minSize));
        
        // تحليل الكفاءة
        $efficiency = $this->calculateEfficiency($stats);
        $this->line("   مؤشر الكفاءة: {$efficiency}%");
        
        $this->newLine();
    }

    protected function analyzeDataDistribution(array $stats): void
    {
        $this->info('📊 توزيع البيانات');
        $this->line(str_repeat('-', 40));

        $categories = [
            'accounts' => ['accounts_tree', 'accounts_suppliers', 'accounts_customers', 'accounts_cashbanks', 'accounts_all_active'],
            'products' => ['products_active'],
            'system' => ['currencies_all', 'warehouses_all', 'categories_all']
        ];

        foreach ($categories as $category => $cacheNames) {
            $categoryStats = array_intersect_key($stats, array_flip($cacheNames));
            $categorySize = array_sum(array_column($categoryStats, 'size'));
            $categoryItems = array_sum(array_column($categoryStats, 'items'));
            
            $categoryName = match($category) {
                'accounts' => 'الحسابات',
                'products' => 'المنتجات',
                'system' => 'النظام',
                default => $category
            };
            
            $this->line("   {$categoryName}: " . $this->formatBytes($categorySize) . " ({$categoryItems} عنصر)");
        }
        
        $this->newLine();
    }

    protected function detailedAnalysis(array $stats): void
    {
        $this->info('🔍 التحليل المفصل');
        $this->line(str_repeat('-', 40));

        $headers = ['الكاش', 'الحجم', 'العناصر', 'متوسط حجم العنصر', 'الكفاءة'];
        $rows = [];

        foreach ($stats as $name => $data) {
            if (!$data['exists']) continue;

            $avgItemSize = $data['items'] > 0 ? $data['size'] / $data['items'] : 0;
            $efficiency = $this->calculateCacheEfficiency($data);
            
            $rows[] = [
                $this->getCacheDisplayName($name),
                $this->formatBytes($data['size']),
                $data['items'],
                $this->formatBytes($avgItemSize),
                $efficiency . '%'
            ];
        }

        $this->table($headers, $rows);
        $this->newLine();
    }

    protected function provideRecommendations(array $stats): void
    {
        $this->info('💡 التوصيات والاقتراحات');
        $this->line(str_repeat('-', 40));

        $recommendations = [];
        $totalSize = array_sum(array_column($stats, 'size'));
        $activeCaches = count(array_filter($stats, fn($data) => $data['exists']));

        // توصيات بناءً على الحجم
        if ($totalSize > 1024 * 1024) { // أكثر من 1 MB
            $recommendations[] = [
                'type' => 'warn',
                'message' => 'حجم الكاش كبير جداً - فكر في تحسين TTL أو تقليل البيانات المخزنة'
            ];
        }

        // توصيات بناءً على معدل النجاح
        $hitRate = ($activeCaches / count($stats)) * 100;
        if ($hitRate < 80) {
            $recommendations[] = [
                'type' => 'error',
                'message' => 'معدل نجاح الكاش منخفض - قم بتسخين الكاش أو راجع إعدادات TTL'
            ];
        }

        // توصيات بناءً على توزيع البيانات
        $largestCache = array_reduce($stats, function($carry, $item) {
            return ($item['size'] > ($carry['size'] ?? 0)) ? $item : $carry;
        }, []);

        if (($largestCache['size'] ?? 0) > $totalSize * 0.5) {
            $recommendations[] = [
                'type' => 'comment',
                'message' => 'كاش واحد يستهلك أكثر من 50% من المساحة - راجع إمكانية تقسيمه'
            ];
        }

        // توصيات عامة
        if (count($stats) > 15) {
            $recommendations[] = [
                'type' => 'info',
                'message' => 'عدد الكاشات كبير - راجع الحاجة لكل منها'
            ];
        }

        // عرض التوصيات
        if (empty($recommendations)) {
            $this->info('   ✅ النظام يعمل بكفاءة عالية - لا توجد توصيات');
        } else {
            foreach ($recommendations as $rec) {
                $icon = match($rec['type']) {
                    'error' => '🔴',
                    'warn' => '🟡',
                    'comment' => '🟠',
                    'info' => '🔵',
                    default => '💡'
                };
                
                $this->{$rec['type']}("   {$icon} {$rec['message']}");
            }
        }

        $this->newLine();
        $this->info('📋 أوامر مفيدة:');
        $this->line('   • php artisan cache:warm-up --force  (تسخين الكاش)');
        $this->line('   • php artisan cache:clear-app        (مسح الكاش)');
        $this->line('   • php artisan cache:monitor --watch  (مراقبة مستمرة)');
    }

    protected function calculateEfficiency(array $stats): int
    {
        $totalScore = 0;
        $activeCount = 0;

        foreach ($stats as $data) {
            if (!$data['exists']) continue;
            
            $totalScore += $this->calculateCacheEfficiency($data);
            $activeCount++;
        }

        return $activeCount > 0 ? round($totalScore / $activeCount) : 0;
    }

    protected function calculateCacheEfficiency(array $cacheData): int
    {
        if (!$cacheData['exists'] || $cacheData['items'] == 0) {
            return 0;
        }

        // حساب الكفاءة بناءً على نسبة الحجم إلى العناصر
        $avgItemSize = $cacheData['size'] / $cacheData['items'];
        
        // كلما قل حجم العنصر الواحد، زادت الكفاءة
        $efficiency = match(true) {
            $avgItemSize < 1024 => 95,      // أقل من 1KB
            $avgItemSize < 5120 => 85,      // أقل من 5KB
            $avgItemSize < 10240 => 75,     // أقل من 10KB
            $avgItemSize < 51200 => 60,     // أقل من 50KB
            default => 40
        };

        return $efficiency;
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