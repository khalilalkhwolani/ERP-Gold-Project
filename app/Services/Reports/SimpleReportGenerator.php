<?php

namespace App\Services\Reports;

use App\Services\Reports\AbstractReportGenerator;

/**
 * مولد تقرير بسيط لاختبار مبدأ LSP
 * يدعم JSON فقط ولا يحتاج معاملات معقدة
 */
class SimpleReportGenerator extends AbstractReportGenerator
{
    protected array $supportedFormats = ['json'];
    protected int $cacheDuration = 300; // 5 دقائق
    protected int $maxExecutionTime = 30; // 30 ثانية
    protected bool $cacheable = true;
    protected int $backgroundProcessingThreshold = 1000;

    public function getName(): string
    {
        return 'التقرير البسيط';
    }

    public function getDescription(): string
    {
        return 'تقرير بسيط يعرض إحصائيات أساسية للنظام';
    }

    public function getRequiredParameters(): array
    {
        return [
            'include_stats' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'تضمين الإحصائيات التفصيلية',
                'default' => true
            ]
        ];
    }

    public function getValidationRules(): array
    {
        return $this->getRequiredParameters();
    }

    public function generate(array $parameters = []): array
    {
        $includeStats = $parameters['include_stats'] ?? true;

        // بيانات بسيطة
        $data = [
            [
                'metric' => 'total_users',
                'value' => 100,
                'label' => 'إجمالي المستخدمين'
            ],
            [
                'metric' => 'active_sessions',
                'value' => 25,
                'label' => 'الجلسات النشطة'
            ],
            [
                'metric' => 'system_status',
                'value' => 'healthy',
                'label' => 'حالة النظام'
            ]
        ];

        $summary = [
            'total_metrics' => count($data),
            'generated_by' => 'SimpleReportGenerator',
            'includes_detailed_stats' => $includeStats
        ];

        if ($includeStats) {
            $summary['additional_info'] = 'تم تضمين الإحصائيات التفصيلية';
        }

        return $this->createReportStructure($parameters, $summary, $data);
    }

    public function getEstimatedDataSize(array $parameters): int
    {
        // حجم ثابت صغير
        return 100;
    }
}