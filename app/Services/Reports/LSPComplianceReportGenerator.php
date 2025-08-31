<?php

namespace App\Services\Reports;

use App\Services\Reports\AbstractReportGenerator;
use App\Services\Reports\LSPTestService;

/**
 * مولد تقرير امتثال LSP
 * يولد تقريراً شاملاً عن مدى امتثال جميع مولدات التقارير لمبدأ LSP
 */
class LSPComplianceReportGenerator extends AbstractReportGenerator
{
    protected array $supportedFormats = ['json', 'csv', 'xml'];
    protected int $cacheDuration = 1800; // 30 دقيقة
    protected int $maxExecutionTime = 60; // دقيقة واحدة
    protected bool $cacheable = true;

    private LSPTestService $lspTestService;

    public function __construct()
    {
        parent::__construct();
        $this->lspTestService = new LSPTestService(app(ReportService::class));
    }

    public function getName(): string
    {
        return 'تقرير امتثال LSP';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل عن مدى امتثال جميع مولدات التقارير لمبدأ Liskov Substitution Principle';
    }

    public function getRequiredParameters(): array
    {
        return [
            'include_details' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'تضمين التفاصيل الكاملة للاختبارات',
                'default' => true
            ],
            'test_specific_generator' => [
                'type' => 'string',
                'required' => false,
                'description' => 'اختبار مولد محدد فقط'
            ],
            'include_recommendations' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'تضمين التوصيات للتحسين',
                'default' => true
            ]
        ];
    }

    public function generate(array $parameters = []): array
    {
        $includeDetails = $parameters['include_details'] ?? true;
        $specificGenerator = $parameters['test_specific_generator'] ?? null;
        $includeRecommendations = $parameters['include_recommendations'] ?? true;

        // تشغيل الاختبارات
        if ($specificGenerator) {
            $testResults = [$specificGenerator => $this->lspTestService->testReportGenerator($specificGenerator)];
            $summary = $this->generateSingleGeneratorSummary($testResults[$specificGenerator]);
        } else {
            $fullResults = $this->lspTestService->runAllTests();
            $testResults = $fullResults['details'];
            $summary = $fullResults['summary'];
            $summary['lsp_compliance'] = $fullResults['lsp_compliance'];
        }

        // إعداد البيانات
        $data = [];
        
        foreach ($testResults as $generatorType => $result) {
            $generatorData = [
                'generator_type' => $generatorType,
                'total_tests' => count($result['tests']),
                'passed_tests' => $result['passed'],
                'failed_tests' => $result['failed'],
                'success_rate' => count($result['tests']) > 0 ? round(($result['passed'] / count($result['tests'])) * 100, 2) : 0,
                'compliance_level' => $this->getComplianceLevel($result),
                'error_count' => count($result['errors'])
            ];

            if ($includeDetails) {
                $generatorData['test_details'] = $result['tests'];
                $generatorData['errors'] = $result['errors'];
            }

            if ($includeRecommendations) {
                $generatorData['recommendations'] = $this->generateRecommendations($result);
            }

            $data[] = $generatorData;
        }

        // إضافة معلومات إضافية للملخص
        $summary['report_generated_at'] = now()->toISOString();
        $summary['total_generators_tested'] = count($testResults);
        $summary['parameters_used'] = $parameters;

        if ($includeRecommendations) {
            $summary['general_recommendations'] = $this->generateGeneralRecommendations($testResults);
        }

        return $this->createReportStructure($parameters, $summary, $data);
    }

    public function getEstimatedDataSize(array $parameters): int
    {
        $includeDetails = $parameters['include_details'] ?? true;
        $specificGenerator = $parameters['test_specific_generator'] ?? null;
        
        $baseSize = $specificGenerator ? 500 : 2000; // حجم أساسي
        
        if ($includeDetails) {
            $baseSize *= 3; // التفاصيل تزيد الحجم 3 أضعاف
        }
        
        return $baseSize;
    }

    private function generateSingleGeneratorSummary(array $result): array
    {
        return [
            'total_tests' => count($result['tests']),
            'total_passed' => $result['passed'],
            'total_failed' => $result['failed'],
            'success_rate' => count($result['tests']) > 0 ? round(($result['passed'] / count($result['tests'])) * 100, 2) : 0,
            'total_errors' => count($result['errors'])
        ];
    }

    private function getComplianceLevel(array $result): string
    {
        $successRate = count($result['tests']) > 0 ? ($result['passed'] / count($result['tests'])) * 100 : 0;
        
        return match (true) {
            $successRate >= 95 => 'ممتاز',
            $successRate >= 85 => 'جيد جداً',
            $successRate >= 70 => 'جيد',
            $successRate >= 50 => 'مقبول',
            default => 'يحتاج تحسين'
        };
    }

    private function generateRecommendations(array $result): array
    {
        $recommendations = [];
        
        if ($result['failed'] > 0) {
            $recommendations[] = 'يوجد اختبارات فاشلة تحتاج إلى إصلاح';
        }
        
        if (count($result['errors']) > 0) {
            $recommendations[] = 'يوجد أخطاء في التطبيق تحتاج إلى معالجة';
        }
        
        // فحص اختبارات محددة
        foreach ($result['tests'] as $testName => $testResult) {
            if (!$testResult['passed']) {
                switch ($testName) {
                    case 'basic_interface':
                        $recommendations[] = 'تحقق من تطبيق الواجهة الأساسية بشكل صحيح';
                        break;
                    case 'export_interface':
                        $recommendations[] = 'تحسين تطبيق واجهة التصدير';
                        break;
                    case 'cache_interface':
                        $recommendations[] = 'مراجعة تطبيق واجهة التخزين المؤقت';
                        break;
                    case 'validation_interface':
                        $recommendations[] = 'تحسين آلية التحقق من المعاملات';
                        break;
                    case 'performance_interface':
                        $recommendations[] = 'مراجعة معايير الأداء';
                        break;
                    case 'substitution_test':
                        $recommendations[] = 'هذا المولد لا يمكن استبداله بسهولة - مراجعة مبدأ LSP';
                        break;
                }
            }
        }
        
        if (empty($recommendations)) {
            $recommendations[] = 'المولد يعمل بشكل ممتاز ويحترم مبدأ LSP';
        }
        
        return $recommendations;
    }

    private function generateGeneralRecommendations(array $testResults): array
    {
        $recommendations = [];
        $totalGenerators = count($testResults);
        $fullyCompliant = 0;
        $hasErrors = 0;
        
        foreach ($testResults as $result) {
            $successRate = count($result['tests']) > 0 ? ($result['passed'] / count($result['tests'])) * 100 : 0;
            if ($successRate >= 95) {
                $fullyCompliant++;
            }
            if (count($result['errors']) > 0) {
                $hasErrors++;
            }
        }
        
        $complianceRate = ($fullyCompliant / $totalGenerators) * 100;
        
        if ($complianceRate >= 90) {
            $recommendations[] = 'ممتاز! معظم المولدات تحترم مبدأ LSP';
        } elseif ($complianceRate >= 70) {
            $recommendations[] = 'جيد، لكن يمكن تحسين بعض المولدات';
        } else {
            $recommendations[] = 'يحتاج النظام إلى مراجعة شاملة لتطبيق LSP';
        }
        
        if ($hasErrors > 0) {
            $recommendations[] = "يوجد {$hasErrors} مولد يحتوي على أخطاء تحتاج إلى إصلاح";
        }
        
        $recommendations[] = 'استخدم AbstractReportGenerator كأساس للمولدات الجديدة';
        $recommendations[] = 'تأكد من اختبار جميع المولدات الجديدة قبل النشر';
        $recommendations[] = 'راجع الواجهات بانتظام للتأكد من التوافق';
        
        return $recommendations;
    }

    protected function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "Generator_Type,Total_Tests,Passed_Tests,Failed_Tests,Success_Rate,Compliance_Level,Error_Count\n";
        
        foreach ($data['data'] as $row) {
            $csv .= sprintf(
                "%s,%s,%s,%s,%s%%,\"%s\",%s\n",
                $row['generator_type'],
                $row['total_tests'],
                $row['passed_tests'],
                $row['failed_tests'],
                $row['success_rate'],
                $row['compliance_level'],
                $row['error_count']
            );
        }

        return $csv;
    }
}