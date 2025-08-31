<?php

namespace App\Contracts\Reports;

interface ReportGeneratorFactoryInterface
{
    /**
     * إنشاء مولد تقرير حسب النوع
     */
    public function create(string $type): ReportGeneratorInterface;

    /**
     * تسجيل مولد تقرير
     */
    public function register(string $type, string $generatorClass): void;

    /**
     * إلغاء تسجيل مولد تقرير
     */
    public function unregister(string $type): void;

    /**
     * فحص إذا كان النوع مسجلاً
     */
    public function isRegistered(string $type): bool;

    /**
     * الحصول على اسم الكلاس للنمط
     */
    public function getGeneratorClass(string $type): ?string;

    /**
     * تحميل المولدات من إعدادات (type => class)
     */
    public function loadFromConfig(array $config): void;

    /**
     * جميع الأنواع المتاحة
     */
    public function getAvailableTypes(): array;

    /**
     * معلومات جميع التقارير
     */
    public function getReportsInfo(): array;

    /**
     * إحصائيات عامة عن حالة التسجيل
     */
    public function getStats(): array;
}