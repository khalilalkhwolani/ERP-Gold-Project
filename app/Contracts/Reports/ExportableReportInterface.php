<?php

namespace App\Contracts\Reports;

interface ExportableReportInterface
{
    /**
     * الحصول على الصيغ المدعومة للتصدير
     */
    public function getSupportedFormats(): array;

    /**
     * فحص إذا كانت الصيغة مدعومة
     */
    public function supportsFormat(string $format): bool;

    /**
     * تصدير البيانات بصيغة معينة
     * يجب أن ترمي InvalidArgumentException إذا كانت الصيغة غير مدعومة
     */
    public function exportToFormat(array $data, string $format): string;
}