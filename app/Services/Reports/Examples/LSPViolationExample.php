<?php

namespace App\Services\Reports\Examples;

use App\Contracts\Reports\ReportGeneratorInterface;

/**
 * مثال على انتهاك مبدأ LSP
 * هذا المولد ينتهك LSP لأنه:
 * 1. يرمي استثناءات غير متوقعة
 * 2. يغير السلوك المتوقع للطرق
 * 3. لا يحترم العقد المحدد في الواجهة
 */
class LSPViolationExample implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        // انتهاك 1: رمي استثناء غير متوقع
        if (empty($parameters)) {
            throw new \RuntimeException("هذا المولد يتطلب معاملات دائماً!");
        }

        // انتهاك 2: إرجاع هيكل مختلف عن المتوقع
        return [
            'wrong_structure' => true,
            'data' => 'this is not an array',
            'missing_required_fields' => 'yes'
        ];
    }

    public function getName(): string
    {
        return 'مولد منتهك لـ LSP';
    }

    public function getDescription(): string
    {
        return 'مثال على مولد ينتهك مبدأ Liskov Substitution Principle';
    }

    public function getType(): string
    {
        return 'lsp_violation';
    }

    public function getVersion(): string
    {
        return '1.0.0';
    }

    public function getRequiredParameters(): array
    {
        // انتهاك 3: إرجاع هيكل مختلف عن المتوقع
        return [
            'this_is_wrong_structure',
            'should_be_associative_array'
        ];
    }
}