<?php

namespace App\Contracts\Reports;

interface ValidatableReportInterface
{
    /**
     * التحقق من صحة المعاملات
     * يجب أن ترجع دائماً نفس هيكل البيانات:
     * [
     *     'valid' => bool,
     *     'errors' => array,
     *     'warnings' => array (اختياري)
     * ]
     */
    public function validateParameters(array $parameters): array;

    /**
     * الحصول على قواعد التحقق
     */
    public function getValidationRules(): array;

    /**
     * الحصول على رسائل الأخطاء المخصصة
     */
    public function getValidationMessages(): array;
}