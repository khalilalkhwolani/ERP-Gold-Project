<?php

namespace App\Contracts\Reports;

interface PerformanceAwareReportInterface
{
    /**
     * الحصول على الحد الأقصى لزمن التنفيذ بالثواني
     */
    public function getMaxExecutionTime(): int;

    /**
     * الحصول على الحد الأقصى لاستخدام الذاكرة بالبايت
     */
    public function getMaxMemoryUsage(): int;

    /**
     * فحص إذا كان التقرير يحتاج معالجة في الخلفية
     */
    public function requiresBackgroundProcessing(array $parameters): bool;

    /**
     * الحصول على تقدير حجم البيانات المتوقع
     */
    public function getEstimatedDataSize(array $parameters): int;
}