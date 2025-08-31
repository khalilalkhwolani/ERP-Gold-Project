<?php

namespace App\Contracts\Reports;

interface CacheableReportInterface
{
    /**
     * الحصول على مدة التخزين المؤقت بالثواني
     */
    public function getCacheDuration(): int;

    /**
     * الحصول على مفتاح التخزين المؤقت
     */
    public function getCacheKey(array $parameters): string;

    /**
     * فحص إذا كان التقرير قابل للتخزين المؤقت
     */
    public function isCacheable(): bool;

    /**
     * الحصول على العلامات (tags) للتخزين المؤقت
     */
    public function getCacheTags(): array;
}