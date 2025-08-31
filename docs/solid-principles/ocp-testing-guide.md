# 🧪 دليل اختبار OCP - Open/Closed Principle

## 📋 نظرة عامة

هذا الدليل يوضح كيفية اختبار نظام التقارير القابل للتوسيع بعد تطبيق مبدأ OCP.

---

## 🔧 اختبار API Endpoints

### 1. الحصول على قائمة التقارير المتاحة

```bash
# عرض جميع التقارير المتاحة
curl -X GET http://localhost/api/reports \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "success": true,
    "message": "تم الحصول على قائمة التقارير بنجاح",
    "data": {
        "transactions": {
            "name": "تقرير المعاملات",
            "description": "تقرير شامل لجميع المعاملات المالية...",
            "parameters": {
                "start_date": {
                    "type": "date",
                    "required": false,
                    "description": "تاريخ البداية (YYYY-MM-DD)"
                }
            }
        },
        "account_balances": {
            "name": "تقرير أرصدة الحسابات",
            "description": "تقرير شامل لأرصدة جميع الحسابات...",
            "parameters": {...}
        }
    }
}
```

### 2. توليد تقرير المعاملات

```bash
# توليد تقرير المعاملات مع فلاتر
curl -X GET "http://localhost/api/reports/transactions/generate?start_date=2025-01-01&end_date=2025-01-31&account_id=1" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "success": true,
    "message": "تم توليد التقرير بنجاح",
    "data": {
        "report_name": "تقرير المعاملات",
        "generated_at": "2025-08-30T04:00:00.000000Z",
        "parameters": {
            "start_date": "2025-01-01",
            "end_date": "2025-01-31",
            "account_id": "1"
        },
        "summary": {
            "total_transactions": 150,
            "total_amount": 25000.50,
            "average_amount": 166.67,
            "transactions_by_type": {
                "debit": 75,
                "credit": 75
            }
        },
        "data": [...],
        "performance": {
            "execution_time": 0.0234,
            "memory_usage": "2.5 MB",
            "cached": false
        }
    }
}
```

### 3. توليد تقرير أرصدة الحسابات

```bash
# توليد تقرير الأرصدة
curl -X GET "http://localhost/api/reports/account_balances/generate?account_type=asset&is_active=true" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 4. توليد تقرير ملخص العملات

```bash
# توليد تقرير العملات
curl -X GET "http://localhost/api/reports/currency_summary/generate?is_active=true&sort_by=balance" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 5. توليد التقرير الشهري

```bash
# توليد التقرير الشهري لشهر يناير 2025
curl -X GET "http://localhost/api/reports/monthly_summary/generate?year=2025&month=1" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 6. تصدير التقارير

```bash
# تصدير تقرير المعاملات بصيغة CSV
curl -X GET "http://localhost/api/reports/transactions/export?format=csv&start_date=2025-01-01&end_date=2025-01-31" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -o transactions_report.csv

# تصدير تقرير الأرصدة بصيغة XML
curl -X GET "http://localhost/api/reports/account_balances/export?format=xml&account_type=asset" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -o balances_report.xml
```

### 7. معاينة التقارير

```bash
# معاينة سريعة لتقرير المعاملات
curl -X GET "http://localhost/api/reports/transactions/preview?start_date=2025-01-01" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 8. إدارة التخزين المؤقت

```bash
# إحصائيات التخزين المؤقت
curl -X GET http://localhost/api/reports/cache/stats \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# مسح التخزين المؤقت لتقرير معين
curl -X DELETE "http://localhost/api/reports/cache?type=transactions" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# مسح جميع التقارير المؤقتة
curl -X DELETE http://localhost/api/reports/cache \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

## 🧪 اختبار الخدمات (Services)

### اختبار ReportFactory

```php
<?php
// في Laravel Tinker: php artisan tinker

use App\Services\Reports\ReportFactory;

// عرض جميع أنواع التقارير المتاحة
$types = ReportFactory::getAvailableTypes();
dd($types);
// النتيجة المتوقعة: ['transactions', 'account_balances', 'currency_summary', 'monthly_summary']

// إنشاء مولد تقرير المعاملات
$generator = ReportFactory::create('transactions');
dd($generator->getName());
// النتيجة المتوقعة: "تقرير المعاملات"

// الحصول على معلومات جميع التقارير
$reportsInfo = ReportFactory::getReportsInfo();
dd($reportsInfo);
```

### اختبار ReportService

```php
<?php
// في Laravel Tinker

use App\Services\Reports\ReportService;

$reportService = new ReportService();

// توليد تقرير المعاملات
$report = $reportService->generateReport('transactions', [
    'start_date' => '2025-01-01',
    'end_date' => '2025-01-31'
]);
dd($report['summary']);

// التحقق من صحة المعاملات
$validation = $reportService->validateReportParameters('transactions', [
    'start_date' => '2025-01-01',
    'end_date' => '2024-12-31' // خطأ: تاريخ البداية بعد النهاية
]);
dd($validation);
// النتيجة المتوقعة: ['valid' => false, 'errors' => [...]]

// تصدير تقرير
$csvData = $reportService->exportReport('transactions', [
    'start_date' => '2025-01-01'
], 'csv');
echo $csvData;
```

### اختبار مولدات التقارير المختلفة

```php
<?php
// اختبار TransactionReportGenerator

use App\Services\Reports\TransactionReportGenerator;

$generator = new TransactionReportGenerator();

// توليد تقرير بمعاملات مختلفة
$report = $generator->generate([
    'start_date' => '2025-01-01',
    'end_date' => '2025-01-31',
    'type' => 'debit',
    'min_amount' => 100
]);
dd($report['summary']);

// تصدير بصيغ مختلفة
$jsonData = $generator->export($report, 'json');
$csvData = $generator->export($report, 'csv');
$xmlData = $generator->export($report, 'xml');
```

---

## 🔍 اختبار إضافة تقرير جديد (OCP في العمل)

### 1. إنشاء تقرير جديد بدون تعديل الكود الموجود

```php
<?php
// إنشاء ملف: app/Services/Reports/UserActivityReportGenerator.php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Support\Facades\DB;

class UserActivityReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        // منطق توليد تقرير نشاط المستخدمين
        $users = DB::table('users')
            ->select('UserID', 'FullName', 'UserName', 'IsActive')
            ->get();

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => [
                'total_users' => $users->count(),
                'active_users' => $users->where('IsActive', true)->count()
            ],
            'data' => $users->toArray()
        ];
    }

    public function getName(): string
    {
        return 'تقرير نشاط المستخدمين';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لنشاط وحالة جميع المستخدمين في النظام';
    }

    public function getRequiredParameters(): array
    {
        return [
            'is_active' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'فلترة حسب حالة المستخدم'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];
        
        if (isset($parameters['is_active']) && !is_bool($parameters['is_active'])) {
            $errors[] = 'حالة المستخدم يجب أن تكون true أو false';
        }

        return [
            'valid' => empty($errors),
            'errors' => $errors
        ];
    }

    public function export(array $data, string $format = 'json'): string
    {
        switch (strtolower($format)) {
            case 'json':
                return json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE);
            case 'csv':
                $csv = "User ID,Full Name,Username,Active\n";
                foreach ($data['data'] as $user) {
                    $csv .= "{$user->UserID},{$user->FullName},{$user->UserName}," . 
                           ($user->IsActive ? 'Yes' : 'No') . "\n";
                }
                return $csv;
            default:
                throw new \InvalidArgumentException("Unsupported format: {$format}");
        }
    }
}
```

### 2. تسجيل التقرير الجديد

```php
<?php
// في Laravel Tinker أو في Service Provider

use App\Services\Reports\ReportFactory;
use App\Services\Reports\UserActivityReportGenerator;

// تسجيل التقرير الجديد - لا نحتاج تعديل أي كود موجود!
ReportFactory::register('user_activity', UserActivityReportGenerator::class);

// التحقق من التسجيل
$types = ReportFactory::getAvailableTypes();
dd($types);
// النتيجة المتوقعة: [..., 'user_activity']

// اختبار التقرير الجديد
$reportService = new App\Services\Reports\ReportService();
$report = $reportService->generateReport('user_activity');
dd($report);
```

### 3. اختبار التقرير الجديد عبر API

```bash
# اختبار التقرير الجديد
curl -X GET http://localhost/api/reports/user_activity/generate \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# تصدير التقرير الجديد
curl -X GET "http://localhost/api/reports/user_activity/export?format=csv" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -o user_activity_report.csv
```

---

## 📊 اختبار الأداء

### قياس زمن توليد التقارير

```bash
# قياس زمن توليد تقرير المعاملات
time curl -X GET "http://localhost/api/reports/transactions/generate?start_date=2025-01-01" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"

# قياس زمن التصدير
time curl -X GET "http://localhost/api/reports/transactions/export?format=csv&start_date=2025-01-01" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -o /dev/null
```

### اختبار التخزين المؤقت

```php
<?php
// في Laravel Tinker

use App\Services\Reports\ReportService;

$reportService = new ReportService();

// التوليد الأول (بدون تخزين مؤقت)
$start = microtime(true);
$report1 = $reportService->generateReport('transactions', ['start_date' => '2025-01-01'], true);
$time1 = microtime(true) - $start;
echo "First generation: {$time1} seconds\n";

// التوليد الثاني (من التخزين المؤقت)
$start = microtime(true);
$report2 = $reportService->generateReport('transactions', ['start_date' => '2025-01-01'], true);
$time2 = microtime(true) - $start;
echo "Second generation (cached): {$time2} seconds\n";

echo "Speed improvement: " . round($time1 / $time2, 2) . "x faster\n";
```

---

## 🔍 اختبار الأخطاء

### 1. اختبار نوع تقرير غير موجود

```bash
curl -X GET http://localhost/api/reports/nonexistent/generate \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "success": false,
    "message": "نوع تقرير غير صالح",
    "error": "Unknown report type: nonexistent"
}
```

### 2. اختبار معاملات غير صالحة

```bash
curl -X GET "http://localhost/api/reports/transactions/generate?start_date=invalid-date" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "success": false,
    "message": "معاملات غير صالحة",
    "errors": ["تاريخ البداية غير صالح"]
}
```

### 3. اختبار صيغة تصدير غير مدعومة

```bash
curl -X GET "http://localhost/api/reports/transactions/export?format=pdf" \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "success": false,
    "message": "نوع تقرير أو صيغة تصدير غير صالحة",
    "error": "Unsupported export format: pdf"
}
```

---

## ✅ قائمة التحقق من OCP

### نظام التقارير
- [ ] إضافة تقرير جديد بدون تعديل الكود الموجود ✅
- [ ] جميع التقارير تطبق نفس الواجهة (ReportGeneratorInterface) ✅
- [ ] ReportFactory يدير التقارير بشكل ديناميكي ✅
- [ ] ReportService يعمل مع أي تقرير جديد بدون تعديل ✅

### الواجهات (Interfaces)
- [ ] ReportGeneratorInterface محددة بوضوح ✅
- [ ] جميع المولدات تطبق الواجهة بشكل صحيح ✅
- [ ] إمكانية إضافة methods جديدة للواجهة دون كسر الكود ✅

### Factory Pattern
- [ ] ReportFactory يدعم التسجيل الديناميكي ✅
- [ ] إمكانية إلغاء تسجيل التقارير ✅
- [ ] معلومات التقارير متاحة بشكل ديناميكي ✅

### التوسعة
- [ ] إضافة صيغ تصدير جديدة بسهولة ✅
- [ ] إضافة معاملات جديدة للتقارير ✅
- [ ] إضافة ميزات جديدة للخدمة دون تعديل الموجود ✅

---

## 🚀 النتائج المتوقعة

بعد تطبيق OCP بنجاح، يجب أن تحصل على:

### 1. مرونة في التوسيع
- إضافة تقارير جديدة في دقائق
- عدم الحاجة لتعديل الكود الموجود

### 2. سهولة الصيانة
- كل تقرير منفصل ومستقل
- تعديل تقرير لا يؤثر على الآخرين

### 3. إعادة الاستخدام
- نفس البنية لجميع التقارير
- مشاركة منطق التخزين المؤقت والتصدير

### 4. قابلية الاختبار
- اختبار كل تقرير بشكل منفصل
- Mock interfaces بسهولة

---

**تاريخ الإنشاء:** 30 أغسطس 2025  
**الحالة:** جاهز للاختبار ✅  
**المرحلة التالية:** LSP - Liskov Substitution Principle