<?php

namespace App\Services\Reports\Examples;

use App\Services\Reports\AbstractReportGenerator;

/**
 * مثال على مولد يحترم مبدأ LSP
 * هذا المولد يحترم LSP لأنه:
 * 1. يحترم العقد المحدد في الواجهة
 * 2. يمكن استبداله مع أي مولد آخر
 * 3. يحافظ على السلوك المتوقع
 */
class LSPCompliantExample extends AbstractReportGenerator
{
    protected array $supportedFormats = ['json', 'csv'];
    protected int $cacheDuration = 600; // 10 دقائق
    protected bool $cacheable = true;

    public function getName(): string
    {
        return 'مولد محترم لـ LSP';
    }

    public function getDescription(): string
    {
        return 'مثال على مولد يحترم مبدأ Liskov Substitution Principle';
    }

    public function getRequiredParameters(): array
    {
        return [
            'sample_size' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'حجم العينة',
                'default' => 10,
                'min' => 1,
                'max' => 100
            ],
            'include_metadata' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'تضمين البيانات الوصفية',
                'default' => false
            ]
        ];
    }

    public function generate(array $parameters = []): array
    {
        // احترام العقد: دائماً إرجاع الهيكل الصحيح
        $sampleSize = $parameters['sample_size'] ?? 10;
        $includeMetadata = $parameters['include_metadata'] ?? false;

        $data = [];
        for ($i = 1; $i <= $sampleSize; $i++) {
            $item = [
                'id' => $i,
                'name' => "عنصر {$i}",
                'value' => rand(1, 100),
                'created_at' => now()->subDays(rand(0, 30))->toDateString()
            ];

            if ($includeMetadata) {
                $item['metadata'] = [
                    'source' => 'LSPCompliantExample',
                    'quality_score' => rand(70, 100) / 100
                ];
            }

            $data[] = $item;
        }

        $summary = [
            'total_items' => count($data),
            'sample_size' => $sampleSize,
            'includes_metadata' => $includeMetadata,
            'average_value' => count($data) > 0 ? array_sum(array_column($data, 'value')) / count($data) : 0
        ];

        // استخدام الطريقة الموحدة من الكلاس الأساسي
        return $this->createReportStructure($parameters, $summary, $data);
    }

    public function getEstimatedDataSize(array $parameters): int
    {
        $sampleSize = $parameters['sample_size'] ?? 10;
        $includeMetadata = $parameters['include_metadata'] ?? false;
        
        $baseSize = $sampleSize * 50; // 50 بايت لكل عنصر
        
        if ($includeMetadata) {
            $baseSize *= 1.3; // زيادة 30% للبيانات الوصفية
        }
        
        return (int) $baseSize;
    }

    protected function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "ID,Name,Value,Created_At\n";
        
        foreach ($data['data'] as $row) {
            $csv .= sprintf(
                "%s,\"%s\",%s,%s\n",
                $row['id'],
                str_replace('"', '""', $row['name']),
                $row['value'],
                $row['created_at']
            );
        }

        return $csv;
    }
}