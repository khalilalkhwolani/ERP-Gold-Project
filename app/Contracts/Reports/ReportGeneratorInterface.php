<?php

namespace App\Contracts\Reports;

interface ReportGeneratorInterface
{
    /**
     * توليد التقرير
     * يجب أن ترجع دائماً نفس هيكل البيانات:
     * [
     *     'report_name' => string,
     *     'generated_at' => string (ISO 8601),
     *     'parameters' => array,
     *     'summary' => array,
     *     'data' => array,
     *     'performance' => array (اختياري)
     * ]
     */
    public function generate(array $parameters = []): array;

    /**
     * الحصول على اسم التقرير
     */
    public function getName(): string;

    /**
     * الحصول على وصف التقرير
     */
    public function getDescription(): string;

    /**
     * الحصول على نوع التقرير
     */
    public function getType(): string;

    /**
     * الحصول على إصدار التقرير
     */
    public function getVersion(): string;

    /**
     * الحصول على المعاملات المطلوبة
     * يجب أن ترجع دائماً نفس هيكل البيانات:
     * [
     *     'parameter_name' => [
     *         'type' => string,
     *         'required' => bool,
     *         'description' => string,
     *         'default' => mixed (اختياري)
     *     ]
     * ]
     */
    public function getRequiredParameters(): array;
}