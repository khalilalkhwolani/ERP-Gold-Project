<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use App\Contracts\Reports\ExportableReportInterface;
use App\Contracts\Reports\CacheableReportInterface;
use App\Contracts\Reports\ValidatableReportInterface;
use App\Contracts\Reports\PerformanceAwareReportInterface;
use App\Contracts\Reports\ReportGeneratorFactoryInterface;

/**
 * خدمة اختبار مبدأ LSP
 * تتحقق من أن جميع مولدات التقارير قابلة للاستبدال
 */
class LSPTestService
{
    private ReportService $reportService;
    private ReportGeneratorFactoryInterface $factory;
    private array $testResults = [];

    public function __construct(ReportService $reportService, ReportGeneratorFactoryInterface $factory)
    {
        $this->reportService = $reportService;
        $this->factory = $factory;
    }

    /**
     * تشغيل جميع اختبارات LSP
     */
    public function runAllTests(): array
    {
        $this->testResults = [];
        
        $reportTypes = $this->factory->getAvailableTypes();
        
        foreach ($reportTypes as $type) {
            $this->testResults[$type] = $this->testReportGenerator($type);
        }

        return [
            'summary' => $this->generateTestSummary(),
            'details' => $this->testResults,
            'lsp_compliance' => $this->checkLSPCompliance()
        ];
    }

    /**
     * اختبار مولد تقرير واحد
     */
    public function testReportGenerator(string $type): array
    {
        $results = [
            'type' => $type,
            'tests' => [],
            'passed' => 0,
            'failed' => 0,
            'errors' => []
        ];

        try {
            $generator = $this->factory->create($type);
            
            // اختبار الواجهة الأساسية
            $results['tests']['basic_interface'] = $this->testBasicInterface($generator);
            
            // اختبار التصدير
            $results['tests']['export_interface'] = $this->testExportInterface($generator);
            
            // اختبار التخزين المؤقت
            $results['tests']['cache_interface'] = $this->testCacheInterface($generator);
            
            // اختبار التحقق
            $results['tests']['validation_interface'] = $this->testValidationInterface($generator);
            
            // اختبار الأداء
            $results['tests']['performance_interface'] = $this->testPerformanceInterface($generator);
            
            // اختبار الاستبدال
            $results['tests']['substitution_test'] = $this->testSubstitution($generator);
            
            // حساب النتائج
            foreach ($results['tests'] as $test) {
                if ($test['passed']) {
                    $results['passed']++;
                } else {
                    $results['failed']++;
                    $results['errors'] = array_merge($results['errors'], $test['errors']);
                }
            }
            
        } catch (\Exception $e) {
            $results['errors'][] = "فشل في إنشاء المولد: " . $e->getMessage();
            $results['failed'] = count($results['tests']);
        }

        return $results;
    }

    /**
     * اختبار الواجهة الأساسية
     */
    private function testBasicInterface(ReportGeneratorInterface $generator): array
    {
        $errors = [];
        $passed = true;

        try {
            // اختبار الطرق الأساسية
            $name = $generator->getName();
            if (empty($name) || !is_string($name)) {
                $errors[] = "getName() يجب أن ترجع نص غير فارغ";
                $passed = false;
            }

            $description = $generator->getDescription();
            if (empty($description) || !is_string($description)) {
                $errors[] = "getDescription() يجب أن ترجع نص غير فارغ";
                $passed = false;
            }

            $type = $generator->getType();
            if (empty($type) || !is_string($type)) {
                $errors[] = "getType() يجب أن ترجع نص غير فارغ";
                $passed = false;
            }

            $version = $generator->getVersion();
            if (empty($version) || !is_string($version)) {
                $errors[] = "getVersion() يجب أن ترجع نص غير فارغ";
                $passed = false;
            }

            $parameters = $generator->getRequiredParameters();
            if (!is_array($parameters)) {
                $errors[] = "getRequiredParameters() يجب أن ترجع مصفوفة";
                $passed = false;
            }

            // اختبار توليد التقرير
            $report = $generator->generate([]);
            if (!$this->validateReportStructure($report)) {
                $errors[] = "هيكل التقرير المُرجع غير صحيح";
                $passed = false;
            }

        } catch (\Exception $e) {
            $errors[] = "خطأ في الواجهة الأساسية: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * اختبار واجهة التصدير
     */
    private function testExportInterface($generator): array
    {
        $errors = [];
        $passed = true;

        if (!($generator instanceof ExportableReportInterface)) {
            return ['passed' => true, 'errors' => ['المولد لا يطبق ExportableReportInterface - هذا مقبول']];
        }

        try {
            $supportedFormats = $generator->getSupportedFormats();
            if (!is_array($supportedFormats) || empty($supportedFormats)) {
                $errors[] = "getSupportedFormats() يجب أن ترجع مصفوفة غير فارغة";
                $passed = false;
            }

            // اختبار دعم الصيغ
            foreach ($supportedFormats as $format) {
                if (!$generator->supportsFormat($format)) {
                    $errors[] = "supportsFormat() لا تعمل بشكل صحيح للصيغة: {$format}";
                    $passed = false;
                }
            }

            // اختبار التصدير
            $dummyData = ['report_name' => 'test', 'data' => [['test' => 'value']]];
            foreach ($supportedFormats as $format) {
                $exported = $generator->exportToFormat($dummyData, $format);
                if (empty($exported)) {
                    $errors[] = "التصدير للصيغة {$format} أرجع نتيجة فارغة";
                    $passed = false;
                }
            }

            // اختبار صيغة غير مدعومة
            try {
                $generator->exportToFormat($dummyData, 'unsupported_format');
                $errors[] = "يجب أن ترمي استثناء للصيغة غير المدعومة";
                $passed = false;
            } catch (\InvalidArgumentException $e) {
                // هذا متوقع
            }

        } catch (\Exception $e) {
            $errors[] = "خطأ في واجهة التصدير: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * اختبار واجهة التخزين المؤقت
     */
    private function testCacheInterface($generator): array
    {
        $errors = [];
        $passed = true;

        if (!($generator instanceof CacheableReportInterface)) {
            return ['passed' => true, 'errors' => ['المولد لا يطبق CacheableReportInterface - هذا مقبول']];
        }

        try {
            $cacheDuration = $generator->getCacheDuration();
            if (!is_int($cacheDuration) || $cacheDuration < 0) {
                $errors[] = "getCacheDuration() يجب أن ترجع رقم صحيح موجب";
                $passed = false;
            }

            $cacheKey = $generator->getCacheKey(['test' => 'value']);
            if (empty($cacheKey) || !is_string($cacheKey)) {
                $errors[] = "getCacheKey() يجب أن ترجع نص غير فارغ";
                $passed = false;
            }

            $isCacheable = $generator->isCacheable();
            if (!is_bool($isCacheable)) {
                $errors[] = "isCacheable() يجب أن ترجع قيمة منطقية";
                $passed = false;
            }

            $cacheTags = $generator->getCacheTags();
            if (!is_array($cacheTags)) {
                $errors[] = "getCacheTags() يجب أن ترجع مصفوفة";
                $passed = false;
            }

        } catch (\Exception $e) {
            $errors[] = "خطأ في واجهة التخزين المؤقت: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * اختبار واجهة التحقق
     */
    private function testValidationInterface($generator): array
    {
        $errors = [];
        $passed = true;

        if (!($generator instanceof ValidatableReportInterface)) {
            return ['passed' => true, 'errors' => ['المولد لا يطبق ValidatableReportInterface - هذا مقبول']];
        }

        try {
            $validationRules = $generator->getValidationRules();
            if (!is_array($validationRules)) {
                $errors[] = "getValidationRules() يجب أن ترجع مصفوفة";
                $passed = false;
            }

            $validationMessages = $generator->getValidationMessages();
            if (!is_array($validationMessages)) {
                $errors[] = "getValidationMessages() يجب أن ترجع مصفوفة";
                $passed = false;
            }

            // اختبار التحقق
            $validationResult = $generator->validateParameters([]);
            if (!$this->validateValidationResult($validationResult)) {
                $errors[] = "validateParameters() لا ترجع الهيكل الصحيح";
                $passed = false;
            }

        } catch (\Exception $e) {
            $errors[] = "خطأ في واجهة التحقق: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * اختبار واجهة الأداء
     */
    private function testPerformanceInterface($generator): array
    {
        $errors = [];
        $passed = true;

        if (!($generator instanceof PerformanceAwareReportInterface)) {
            return ['passed' => true, 'errors' => ['المولد لا يطبق PerformanceAwareReportInterface - هذا مقبول']];
        }

        try {
            $maxExecutionTime = $generator->getMaxExecutionTime();
            if (!is_int($maxExecutionTime) || $maxExecutionTime <= 0) {
                $errors[] = "getMaxExecutionTime() يجب أن ترجع رقم صحيح موجب";
                $passed = false;
            }

            $maxMemoryUsage = $generator->getMaxMemoryUsage();
            if (!is_int($maxMemoryUsage) || $maxMemoryUsage <= 0) {
                $errors[] = "getMaxMemoryUsage() يجب أن ترجع رقم صحيح موجب";
                $passed = false;
            }

            $requiresBackground = $generator->requiresBackgroundProcessing([]);
            if (!is_bool($requiresBackground)) {
                $errors[] = "requiresBackgroundProcessing() يجب أن ترجع قيمة منطقية";
                $passed = false;
            }

            $estimatedSize = $generator->getEstimatedDataSize([]);
            if (!is_int($estimatedSize) || $estimatedSize < 0) {
                $errors[] = "getEstimatedDataSize() يجب أن ترجع رقم صحيح غير سالب";
                $passed = false;
            }

        } catch (\Exception $e) {
            $errors[] = "خطأ في واجهة الأداء: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * اختبار الاستبدال (LSP الأساسي)
     */
    private function testSubstitution($generator): array
    {
        $errors = [];
        $passed = true;

        try {
            // اختبار أن المولد يمكن استخدامه في ReportService
            $report = $this->reportService->generateReport($generator->getType(), [], false);
            
            if (!$this->validateReportStructure($report)) {
                $errors[] = "التقرير المُولد عبر ReportService لا يحتوي على الهيكل الصحيح";
                $passed = false;
            }

            // اختبار أن جميع المولدات تنتج نفس الهيكل الأساسي
            $requiredFields = ['report_name', 'report_type', 'generated_at', 'parameters', 'summary', 'data'];
            foreach ($requiredFields as $field) {
                if (!isset($report[$field])) {
                    $errors[] = "الحقل المطلوب '{$field}' مفقود من التقرير";
                    $passed = false;
                }
            }

        } catch (\Exception $e) {
            $errors[] = "فشل اختبار الاستبدال: " . $e->getMessage();
            $passed = false;
        }

        return ['passed' => $passed, 'errors' => $errors];
    }

    /**
     * التحقق من هيكل التقرير
     */
    private function validateReportStructure(array $report): bool
    {
        $requiredFields = ['report_name', 'generated_at', 'parameters', 'summary', 'data'];
        
        foreach ($requiredFields as $field) {
            if (!isset($report[$field])) {
                return false;
            }
        }

        return is_string($report['report_name']) &&
               is_string($report['generated_at']) &&
               is_array($report['parameters']) &&
               is_array($report['summary']) &&
               is_array($report['data']);
    }

    /**
     * التحقق من نتيجة التحقق
     */
    private function validateValidationResult(array $result): bool
    {
        return isset($result['valid']) &&
               isset($result['errors']) &&
               is_bool($result['valid']) &&
               is_array($result['errors']);
    }

    /**
     * إنشاء ملخص الاختبارات
     */
    private function generateTestSummary(): array
    {
        $totalTests = 0;
        $totalPassed = 0;
        $totalFailed = 0;
        $totalErrors = [];

        foreach ($this->testResults as $result) {
            $totalTests += count($result['tests']);
            $totalPassed += $result['passed'];
            $totalFailed += $result['failed'];
            $totalErrors = array_merge($totalErrors, $result['errors']);
        }

        return [
            'total_generators' => count($this->testResults),
            'total_tests' => $totalTests,
            'total_passed' => $totalPassed,
            'total_failed' => $totalFailed,
            'success_rate' => $totalTests > 0 ? round(($totalPassed / $totalTests) * 100, 2) : 0,
            'total_errors' => count($totalErrors)
        ];
    }

    /**
     * فحص امتثال LSP
     */
    private function checkLSPCompliance(): array
    {
        $compliance = [
            'fully_compliant' => [],
            'partially_compliant' => [],
            'non_compliant' => [],
            'overall_compliance' => 'unknown'
        ];

        foreach ($this->testResults as $type => $result) {
            $successRate = count($result['tests']) > 0 ? ($result['passed'] / count($result['tests'])) * 100 : 0;
            
            if ($successRate >= 95) {
                $compliance['fully_compliant'][] = $type;
            } elseif ($successRate >= 70) {
                $compliance['partially_compliant'][] = $type;
            } else {
                $compliance['non_compliant'][] = $type;
            }
        }

        // تحديد الامتثال العام
        $totalGenerators = count($this->testResults);
        $fullyCompliant = count($compliance['fully_compliant']);
        
        if ($fullyCompliant === $totalGenerators) {
            $compliance['overall_compliance'] = 'excellent';
        } elseif ($fullyCompliant >= $totalGenerators * 0.8) {
            $compliance['overall_compliance'] = 'good';
        } elseif ($fullyCompliant >= $totalGenerators * 0.5) {
            $compliance['overall_compliance'] = 'fair';
        } else {
            $compliance['overall_compliance'] = 'poor';
        }

        return $compliance;
    }
}