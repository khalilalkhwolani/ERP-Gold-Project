<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use App\Contracts\Reports\ExportableReportInterface;
use App\Contracts\Reports\CacheableReportInterface;
use App\Contracts\Reports\ValidatableReportInterface;
use App\Contracts\Reports\PerformanceAwareReportInterface;
use InvalidArgumentException;

abstract class AbstractReportGenerator implements 
    ReportGeneratorInterface,
    ExportableReportInterface,
    CacheableReportInterface,
    ValidatableReportInterface,
    PerformanceAwareReportInterface
{
    /**
     * نوع التقرير
     */
    protected string $type;

    /**
     * إصدار التقرير
     */
    protected string $version = '1.0.0';

    /**
     * الصيغ المدعومة للتصدير
     */
    protected array $supportedFormats = ['json'];

    /**
     * مدة التخزين المؤقت بالثواني
     */
    protected int $cacheDuration = 3600;

    /**
     * هل التقرير قابل للتخزين المؤقت
     */
    protected bool $cacheable = true;

    /**
     * علامات التخزين المؤقت
     */
    protected array $cacheTags = [];

    /**
     * الحد الأقصى لزمن التنفيذ بالثواني
     */
    protected int $maxExecutionTime = 300;

    /**
     * الحد الأقصى لاستخدام الذاكرة بالبايت
     */
    protected int $maxMemoryUsage = 134217728; // 128MB

    /**
     * حد البيانات للمعالجة في الخلفية
     */
    protected int $backgroundProcessingThreshold = 10000;

    public function __construct()
    {
        $this->type = $this->getType();
        $this->cacheTags = [$this->type, 'reports'];
    }

    /**
     * توليد التقرير - يجب تطبيقها في الكلاسات المشتقة
     */
    abstract public function generate(array $parameters = []): array;

    /**
     * الحصول على اسم التقرير - يجب تطبيقها في الكلاسات المشتقة
     */
    abstract public function getName(): string;

    /**
     * الحصول على وصف التقرير - يجب تطبيقها في الكلاسات المشتقة
     */
    abstract public function getDescription(): string;

    /**
     * الحصول على نوع التقرير
     */
    public function getType(): string
    {
        if (!isset($this->type)) {
            // استخراج النوع من اسم الكلاس
            $className = class_basename(static::class);
            $this->type = strtolower(str_replace(['ReportGenerator', 'Report'], '', $className));
        }
        return $this->type;
    }

    /**
     * الحصول على إصدار التقرير
     */
    public function getVersion(): string
    {
        return $this->version;
    }

    /**
     * الحصول على المعاملات المطلوبة - تطبيق افتراضي
     */
    public function getRequiredParameters(): array
    {
        return [];
    }

    /**
     * التحقق من صحة المعاملات - تطبيق افتراضي
     */
    public function validateParameters(array $parameters): array
    {
        $rules = $this->getValidationRules();
        $errors = [];
        $warnings = [];

        foreach ($rules as $parameter => $rule) {
            $value = $parameters[$parameter] ?? null;

            // فحص المعاملات المطلوبة
            if ($rule['required'] && ($value === null || $value === '')) {
                $errors[] = "المعامل '{$parameter}' مطلوب";
                continue;
            }

            // تخطي التحقق إذا كان المعامل فارغ وغير مطلوب
            if ($value === null || $value === '') {
                continue;
            }

            // فحص نوع البيانات
            if (!$this->validateParameterType($value, $rule['type'])) {
                $errors[] = "المعامل '{$parameter}' يجب أن يكون من نوع {$rule['type']}";
            }

            // فحص القيود الإضافية
            if (isset($rule['min']) && is_numeric($value) && $value < $rule['min']) {
                $errors[] = "المعامل '{$parameter}' يجب أن يكون أكبر من أو يساوي {$rule['min']}";
            }

            if (isset($rule['max']) && is_numeric($value) && $value > $rule['max']) {
                $errors[] = "المعامل '{$parameter}' يجب أن يكون أقل من أو يساوي {$rule['max']}";
            }

            if (isset($rule['options']) && !in_array($value, $rule['options'])) {
                $errors[] = "المعامل '{$parameter}' يجب أن يكون أحد القيم: " . implode(', ', $rule['options']);
            }
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors,
            'warnings' => $warnings
        ];
    }

    /**
     * الحصول على قواعد التحقق - تطبيق افتراضي
     */
    public function getValidationRules(): array
    {
        return [];
    }

    /**
     * الحصول على رسائل الأخطاء المخصصة
     */
    public function getValidationMessages(): array
    {
        return [];
    }

    /**
     * الحصول على الصيغ المدعومة للتصدير
     */
    public function getSupportedFormats(): array
    {
        return $this->supportedFormats;
    }

    /**
     * فحص إذا كانت الصيغة مدعومة
     */
    public function supportsFormat(string $format): bool
    {
        return in_array(strtolower($format), array_map('strtolower', $this->supportedFormats));
    }

    /**
     * تصدير البيانات بصيغة معينة
     */
    public function exportToFormat(array $data, string $format): string
    {
        $format = strtolower($format);

        if (!$this->supportsFormat($format)) {
            throw new InvalidArgumentException(
                "صيغة التصدير '{$format}' غير مدعومة. الصيغ المدعومة: " . 
                implode(', ', $this->supportedFormats)
            );
        }

        return match ($format) {
            'json' => $this->exportToJson($data),
            'csv' => $this->exportToCsv($data),
            'xml' => $this->exportToXml($data),
            default => throw new InvalidArgumentException("صيغة غير مدعومة: {$format}")
        };
    }

    /**
     * الحصول على مدة التخزين المؤقت
     */
    public function getCacheDuration(): int
    {
        return $this->cacheDuration;
    }

    /**
     * الحصول على مفتاح التخزين المؤقت
     */
    public function getCacheKey(array $parameters): string
    {
        ksort($parameters);
        $paramHash = md5(json_encode($parameters));
        return "report:{$this->getType()}:{$this->getVersion()}:{$paramHash}";
    }

    /**
     * فحص إذا كان التقرير قابل للتخزين المؤقت
     */
    public function isCacheable(): bool
    {
        return $this->cacheable;
    }

    /**
     * الحصول على علامات التخزين المؤقت
     */
    public function getCacheTags(): array
    {
        return $this->cacheTags;
    }

    /**
     * الحصول على الحد الأقصى لزمن التنفيذ
     */
    public function getMaxExecutionTime(): int
    {
        return $this->maxExecutionTime;
    }

    /**
     * الحصول على الحد الأقصى لاستخدام الذاكرة
     */
    public function getMaxMemoryUsage(): int
    {
        return $this->maxMemoryUsage;
    }

    /**
     * فحص إذا كان التقرير يحتاج معالجة في الخلفية
     */
    public function requiresBackgroundProcessing(array $parameters): bool
    {
        $estimatedSize = $this->getEstimatedDataSize($parameters);
        return $estimatedSize > $this->backgroundProcessingThreshold;
    }

    /**
     * الحصول على تقدير حجم البيانات المتوقع - تطبيق افتراضي
     */
    public function getEstimatedDataSize(array $parameters): int
    {
        // تقدير افتراضي - يمكن تخصيصه في الكلاسات المشتقة
        return 1000;
    }

    /**
     * إنشاء هيكل التقرير الموحد
     */
    protected function createReportStructure(array $parameters, array $summary, array $data, array $performance = []): array
    {
        return [
            'report_name' => $this->getName(),
            'report_type' => $this->getType(),
            'report_version' => $this->getVersion(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => $summary,
            'data' => $data,
            'performance' => array_merge([
                'execution_time' => 0,
                'memory_usage' => '0 B',
                'data_count' => count($data),
                'cached' => false
            ], $performance)
        ];
    }

    /**
     * التحقق من نوع المعامل
     */
    private function validateParameterType($value, string $type): bool
    {
        return match ($type) {
            'string' => is_string($value),
            'integer', 'int' => is_int($value) || (is_string($value) && ctype_digit($value)),
            'numeric' => is_numeric($value),
            'boolean', 'bool' => is_bool($value) || in_array($value, [0, 1, '0', '1', 'true', 'false']),
            'date' => $this->isValidDate($value),
            'array' => is_array($value),
            default => true
        };
    }

    /**
     * فحص صحة التاريخ
     */
    private function isValidDate($date): bool
    {
        if (!is_string($date)) {
            return false;
        }

        try {
            $parsedDate = date_create($date);
            return $parsedDate !== false;
        } catch (\Exception $e) {
            return false;
        }
    }

    /**
     * تصدير إلى JSON
     */
    protected function exportToJson(array $data): string
    {
        return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
    }

    /**
     * تصدير إلى CSV - تطبيق افتراضي
     */
    protected function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        // استخراج العناوين من أول عنصر
        $firstItem = reset($data['data']);
        if (!is_array($firstItem)) {
            return '';
        }

        $headers = array_keys($firstItem);
        $csv = implode(',', $headers) . "\n";

        foreach ($data['data'] as $row) {
            $csvRow = [];
            foreach ($headers as $header) {
                $value = $row[$header] ?? '';
                // تنظيف القيم للـ CSV
                $csvRow[] = '"' . str_replace('"', '""', $value) . '"';
            }
            $csv .= implode(',', $csvRow) . "\n";
        }

        return $csv;
    }

    /**
     * تصدير إلى XML - تطبيق افتراضي
     */
    protected function exportToXml(array $data): string
    {
        $xml = new \SimpleXMLElement('<report></report>');
        $xml->addChild('name', htmlspecialchars($data['report_name'] ?? ''));
        $xml->addChild('type', htmlspecialchars($data['report_type'] ?? ''));
        $xml->addChild('generated_at', $data['generated_at'] ?? '');

        if (isset($data['summary'])) {
            $summaryNode = $xml->addChild('summary');
            $this->arrayToXml($data['summary'], $summaryNode);
        }

        if (isset($data['data'])) {
            $dataNode = $xml->addChild('data');
            foreach ($data['data'] as $item) {
                $itemNode = $dataNode->addChild('item');
                $this->arrayToXml($item, $itemNode);
            }
        }

        return $xml->asXML();
    }

    /**
     * تحويل مصفوفة إلى XML
     */
    private function arrayToXml(array $array, \SimpleXMLElement $xml): void
    {
        foreach ($array as $key => $value) {
            if (is_array($value)) {
                $child = $xml->addChild($key);
                $this->arrayToXml($value, $child);
            } else {
                $xml->addChild($key, htmlspecialchars($value));
            }
        }
    }
}