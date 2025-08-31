<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use App\Contracts\Reports\ReportGeneratorFactoryInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReportService
{
    public function __construct(
        private readonly ReportGeneratorFactoryInterface $factory,
        // قابل للاستبدال لاحقًا لزيادة العزل إن رغبت: Cache/Logger abstraction
    ) {}

    /**
     * توليد تقرير
     */
    public function generateReport(string $type, array $parameters = [], bool $useCache = true): array
    {
        try {
            $generator = $this->factory->create($type);
            
            // إنشاء مفتاح التخزين المؤقت
            $cacheKey = $generator instanceof \App\Contracts\Reports\CacheableReportInterface 
                ? $generator->getCacheKey($parameters)
                : $this->generateCacheKey($type, $parameters);
            
            if ($useCache && Cache::has($cacheKey)) {
                Log::info("Report served from cache", ['type' => $type, 'cache_key' => $cacheKey]);
                $report = Cache::get($cacheKey);
                $report['performance']['cached'] = true;
                return $report;
            }

            // توليد التقرير
            $startTime = microtime(true);
            $memoryBefore = memory_get_usage(true);
            
            $report = $generator->generate($parameters);
            
            $executionTime = microtime(true) - $startTime;
            $memoryAfter = memory_get_usage(true);
            $memoryUsed = $memoryAfter - $memoryBefore;

            // إضافة معلومات الأداء
            $report['performance'] = [
                'execution_time' => round($executionTime, 4),
                'memory_usage' => $this->formatBytes($memoryUsed),
                'memory_peak' => $this->formatBytes(memory_get_peak_usage(true)),
                'cached' => false,
                'cache_key' => $useCache ? $cacheKey : null
            ];

            // حفظ في التخزين المؤقت
            if ($useCache) {
                $cacheExpiry = $generator instanceof \App\Contracts\Reports\CacheableReportInterface 
                    ? $generator->getCacheDuration()
                    : $this->getCacheExpiry($type);
                    
                if ($generator instanceof \App\Contracts\Reports\CacheableReportInterface && !$generator->isCacheable()) {
                    $useCache = false;
                } else {
                    Cache::put($cacheKey, $report, $cacheExpiry);
                    Log::info("Report cached", ['type' => $type, 'cache_key' => $cacheKey, 'expiry' => $cacheExpiry]);
                }
            }

            Log::info("Report generated successfully", [
                'type' => $type,
                'execution_time' => $executionTime,
                'memory_used' => $this->formatBytes($memoryUsed),
                'parameters' => $parameters
            ]);

            return $report;

        } catch (\Exception $e) {
            Log::error("Failed to generate report", [
                'type' => $type,
                'parameters' => $parameters,
                'error' => $e->getMessage(),
                'trace' => $e->getTraceAsString()
            ]);

            throw $e;
        }
    }

    /**
     * تصدير تقرير
     */
    public function exportReport(string $type, array $parameters = [], string $format = 'json'): string
    {
        $generator = $this->factory->create($type);
        
        // التحقق من دعم الصيغة إذا كان المولد يطبق ExportableReportInterface
        if ($generator instanceof \App\Contracts\Reports\ExportableReportInterface) {
            if (!$generator->supportsFormat($format)) {
                throw new \InvalidArgumentException(
                    "صيغة التصدير '{$format}' غير مدعومة. الصيغ المدعومة: " . 
                    implode(', ', $generator->getSupportedFormats())
                );
            }
        }
        
        $report = $this->generateReport($type, $parameters);
        
        // استخدام الطريقة الجديدة إذا كانت متاحة
        if ($generator instanceof \App\Contracts\Reports\ExportableReportInterface) {
            return $generator->exportToFormat($report, $format);
        }
        
        // العودة للطريقة القديمة للتوافق مع الإصدارات السابقة
        if (method_exists($generator, 'export')) {
            return $generator->export($report, $format);
        }
        
        throw new \BadMethodCallException("المولد لا يدعم التصدير");
    }

    /**
     * الحصول على معلومات التقارير المتاحة
     */
    public function getAvailableReports(): array
    {
        return $this->factory->getReportsInfo();
    }

    /**
     * التحقق من صحة معاملات التقرير
     * يطبق ISP: نتحقق فقط إذا كان المولد يدعم التحقق عبر الواجهة المخصصة
     */
    public function validateReportParameters(string $type, array $parameters): array
    {
        $generator = $this->factory->create($type);

        if ($generator instanceof \App\Contracts\Reports\ValidatableReportInterface) {
            return $generator->validateParameters($parameters);
        }

        // إذا لم يدعم التحقق، نُرجع نتيجة صالحة افتراضياً
        return [
            'valid' => true,
            'errors' => [],
            'warnings' => []
        ];
    }

    /**
     * مسح التخزين المؤقت للتقارير
     */
    public function clearReportCache(string $type = null): bool
    {
        try {
            if ($type) {
                $pattern = "report:{$type}:*";
                $cleared = $this->clearCacheByPattern($pattern);
                Log::info("Report cache cleared for type", ['type' => $type, 'cleared' => $cleared]);
            } else {
                $pattern = "report:*";
                $cleared = $this->clearCacheByPattern($pattern);
                Log::info("All report cache cleared", ['cleared' => $cleared]);
            }

            return $cleared;
        } catch (\Exception $e) {
            Log::error("Failed to clear report cache", [
                'type' => $type,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * الحصول على إحصائيات التخزين المؤقت
     */
    public function getCacheStats(): array
    {
        try {
            $keys = $this->getCacheKeys("report:*");
            $totalKeys = count($keys);
            $totalSize = 0;
            $typeStats = [];

            foreach ($keys as $key) {
                $data = Cache::get($key);
                if ($data) {
                    $size = strlen(serialize($data));
                    $totalSize += $size;

                    // استخراج نوع التقرير من المفتاح
                    if (preg_match('/^report:([^:]+):/', $key, $matches)) {
                        $type = $matches[1];
                        if (!isset($typeStats[$type])) {
                            $typeStats[$type] = ['count' => 0, 'size' => 0];
                        }
                        $typeStats[$type]['count']++;
                        $typeStats[$type]['size'] += $size;
                    }
                }
            }

            return [
                'total_cached_reports' => $totalKeys,
                'total_cache_size' => $this->formatBytes($totalSize),
                'cache_by_type' => array_map(function ($stats) {
                    return [
                        'count' => $stats['count'],
                        'size' => $this->formatBytes($stats['size'])
                    ];
                }, $typeStats)
            ];
        } catch (\Exception $e) {
            Log::error("Failed to get cache stats", ['error' => $e->getMessage()]);
            return [
                'total_cached_reports' => 0,
                'total_cache_size' => '0 B',
                'cache_by_type' => [],
                'error' => $e->getMessage()
            ];
        }
    }

    /**
     * جدولة تنظيف التخزين المؤقت
     */
    public function scheduleReportGeneration(string $type, array $parameters = [], string $schedule = 'daily'): bool
    {
        try {
            // هذه الوظيفة يمكن تطويرها لاحقاً لجدولة التقارير
            // حالياً نقوم بتوليد التقرير وحفظه في التخزين المؤقت
            $this->generateReport($type, $parameters, true);
            
            Log::info("Report scheduled for generation", [
                'type' => $type,
                'parameters' => $parameters,
                'schedule' => $schedule
            ]);

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to schedule report generation", [
                'type' => $type,
                'parameters' => $parameters,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * إنشاء مفتاح التخزين المؤقت
     */
    private function generateCacheKey(string $type, array $parameters): string
    {
        ksort($parameters); // ترتيب المعاملات للحصول على مفتاح ثابت
        $paramHash = md5(json_encode($parameters));
        return "report:{$type}:{$paramHash}";
    }

    /**
     * تحديد مدة التخزين المؤقت حسب نوع التقرير
     */
    private function getCacheExpiry(string $type): int
    {
        $defaultExpiry = 3600; // ساعة واحدة

        $expiryMap = [
            'transactions' => 1800,      // 30 دقيقة
            'account_balances' => 3600,  // ساعة واحدة
            'currency_summary' => 7200,  // ساعتان
            'monthly_summary' => 86400,  // 24 ساعة
        ];

        return $expiryMap[$type] ?? $defaultExpiry;
    }

    /**
     * تنسيق حجم الذاكرة
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }

    /**
     * مسح التخزين المؤقت بنمط معين
     */
    private function clearCacheByPattern(string $pattern): bool
    {
        try {
            $keys = $this->getCacheKeys($pattern);
            
            if (empty($keys)) {
                return true;
            }

            foreach ($keys as $key) {
                Cache::forget($key);
            }

            return true;
        } catch (\Exception $e) {
            Log::error("Failed to clear cache by pattern", [
                'pattern' => $pattern,
                'error' => $e->getMessage()
            ]);
            return false;
        }
    }

    /**
     * الحصول على مفاتيح التخزين المؤقت بنمط معين
     */
    private function getCacheKeys(string $pattern): array
    {
        try {
            // هذا يعتمد على نوع التخزين المؤقت المستخدم
            // للتطبيق البسيط، نستخدم array cache
            $store = Cache::getStore();
            
            if (method_exists($store, 'getRedis')) {
                // Redis cache
                return $store->getRedis()->keys($pattern);
            } else {
                // Array/File cache - نحتاج تطبيق مخصص
                return $this->getArrayCacheKeys($pattern);
            }
        } catch (\Exception $e) {
            Log::warning("Could not get cache keys", [
                'pattern' => $pattern,
                'error' => $e->getMessage()
            ]);
            return [];
        }
    }

    /**
     * الحصول على مفاتيح Array Cache (للتطوير المحلي)
     */
    private function getArrayCacheKeys(string $pattern): array
    {
        // هذا تطبيق مبسط للتطوير المحلي
        // في الإنتاج يفضل استخدام Redis
        $keys = [];
        $patternRegex = str_replace('*', '.*', preg_quote($pattern, '/'));
        
        // محاولة الحصول على المفاتيح من التخزين المؤقت
        // هذا قد لا يعمل مع جميع أنواع التخزين المؤقت
        try {
            $reflection = new \ReflectionClass(Cache::getStore());
            if ($reflection->hasProperty('storage')) {
                $property = $reflection->getProperty('storage');
                $property->setAccessible(true);
                $storage = $property->getValue(Cache::getStore());
                
                if (is_array($storage)) {
                    foreach (array_keys($storage) as $key) {
                        if (preg_match("/^{$patternRegex}$/", $key)) {
                            $keys[] = $key;
                        }
                    }
                }
            }
        } catch (\Exception $e) {
            // تجاهل الأخطاء وإرجاع مصفوفة فارغة
        }

        return $keys;
    }
}