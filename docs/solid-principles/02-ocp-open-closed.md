# 2️⃣ Open/Closed Principle (OCP) - مبدأ المفتوح/المغلق

## 🎯 تعريف المبدأ

**"الكلاسات يجب أن تكون مفتوحة للتوسيع، مغلقة للتعديل"**

هذا يعني أنه يمكن إضافة وظائف جديدة دون تعديل الكود الموجود، وذلك من خلال:
- **Interfaces** (الواجهات)
- **Abstract Classes** (الكلاسات المجردة)
- **Strategy Pattern** (نمط الاستراتيجية)
- **Factory Pattern** (نمط المصنع)

---

## 🔍 تحليل الوضع الحالي في مشروع XAU

### ❌ المشاكل الموجودة:

#### 1. نظام التقارير غير قابل للتوسيع:
```php
// مشكلة: إضافة تقرير جديد يتطلب تعديل الكود الموجود
class ReportController 
{
    public function generateReport($type) 
    {
        if ($type === 'transactions') {
            // منطق تقرير المعاملات
        } elseif ($type === 'payments') {
            // منطق تقرير المدفوعات
        } elseif ($type === 'accounts') {
            // منطق تقرير الحسابات
        }
        // لإضافة تقرير جديد، نحتاج تعديل هذا الكود!
    }
}
```

#### 2. نظام الإشعارات محدود:
```php
// مشكلة: إضافة طريقة إشعار جديدة تتطلب تعديل الكود
class NotificationService 
{
    public function send($type, $message) 
    {
        if ($type === 'email') {
            // إرسال بريد إلكتروني
        } elseif ($type === 'sms') {
            // إرسال رسالة نصية
        }
        // لإضافة WhatsApp مثلاً، نحتاج تعديل هذا الكود!
    }
}
```

#### 3. نظام المدفوعات غير مرن:
```php
// مشكلة: إضافة بوابة دفع جديدة تتطلب تعديل الكود
class PaymentProcessor 
{
    public function process($gateway, $amount) 
    {
        if ($gateway === 'paypal') {
            // معالجة PayPal
        } elseif ($gateway === 'stripe') {
            // معالجة Stripe
        }
        // لإضافة بوابة جديدة، نحتاج تعديل هذا الكود!
    }
}
```

---

## 🏗️ الحل المطبق - تطبيق OCP

### 1. نظام التقارير القابل للتوسيع

#### ✅ إنشاء Report Interface:
```php
<?php

namespace App\Contracts\Reports;

interface ReportGeneratorInterface
{
    /**
     * توليد التقرير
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
     * الحصول على المعاملات المطلوبة
     */
    public function getRequiredParameters(): array;

    /**
     * التحقق من صحة المعاملات
     */
    public function validateParameters(array $parameters): array;

    /**
     * تصدير التقرير بصيغة معينة
     */
    public function export(array $data, string $format = 'json'): string;
}
```

#### ✅ تطبيق التقارير المختلفة:

##### TransactionReportGenerator:
```php
<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use App\Models\Transaction;
use Carbon\Carbon;

class TransactionReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        $query = Transaction::query();

        // تطبيق الفلاتر
        if (isset($parameters['start_date'])) {
            $query->where('created_at', '>=', $parameters['start_date']);
        }

        if (isset($parameters['end_date'])) {
            $query->where('created_at', '<=', $parameters['end_date']);
        }

        if (isset($parameters['account_id'])) {
            $query->where('account_id', $parameters['account_id']);
        }

        if (isset($parameters['currency_id'])) {
            $query->where('currency_id', $parameters['currency_id']);
        }

        $transactions = $query->with(['account', 'currency'])->get();

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => [
                'total_transactions' => $transactions->count(),
                'total_amount' => $transactions->sum('amount'),
                'date_range' => [
                    'from' => $parameters['start_date'] ?? null,
                    'to' => $parameters['end_date'] ?? null
                ]
            ],
            'data' => $transactions->map(function ($transaction) {
                return [
                    'id' => $transaction->id,
                    'account' => $transaction->account->name ?? 'N/A',
                    'currency' => $transaction->currency->CurrencyCode ?? 'N/A',
                    'amount' => $transaction->amount,
                    'type' => $transaction->type,
                    'description' => $transaction->description,
                    'date' => $transaction->created_at->toDateString(),
                ];
            })->toArray()
        ];
    }

    public function getName(): string
    {
        return 'تقرير المعاملات';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لجميع المعاملات المالية مع إمكانية الفلترة حسب التاريخ والحساب والعملة';
    }

    public function getRequiredParameters(): array
    {
        return [
            'start_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ البداية (YYYY-MM-DD)'
            ],
            'end_date' => [
                'type' => 'date',
                'required' => false,
                'description' => 'تاريخ النهاية (YYYY-MM-DD)'
            ],
            'account_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف الحساب'
            ],
            'currency_id' => [
                'type' => 'integer',
                'required' => false,
                'description' => 'معرف العملة'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];

        if (isset($parameters['start_date']) && !$this->isValidDate($parameters['start_date'])) {
            $errors[] = 'تاريخ البداية غير صالح';
        }

        if (isset($parameters['end_date']) && !$this->isValidDate($parameters['end_date'])) {
            $errors[] = 'تاريخ النهاية غير صالح';
        }

        if (isset($parameters['start_date'], $parameters['end_date'])) {
            if (Carbon::parse($parameters['start_date'])->gt(Carbon::parse($parameters['end_date']))) {
                $errors[] = 'تاريخ البداية يجب أن يكون قبل تاريخ النهاية';
            }
        }

        if (isset($parameters['account_id']) && !is_numeric($parameters['account_id'])) {
            $errors[] = 'معرف الحساب يجب أن يكون رقماً';
        }

        if (isset($parameters['currency_id']) && !is_numeric($parameters['currency_id'])) {
            $errors[] = 'معرف العملة يجب أن يكون رقماً';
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
                return $this->exportToCsv($data);
            
            case 'xml':
                return $this->exportToXml($data);
            
            default:
                throw new \InvalidArgumentException("Unsupported export format: {$format}");
        }
    }

    private function isValidDate(string $date): bool
    {
        try {
            Carbon::parse($date);
            return true;
        } catch (\Exception $e) {
            return false;
        }
    }

    private function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "ID,Account,Currency,Amount,Type,Description,Date\n";
        
        foreach ($data['data'] as $row) {
            $csv .= sprintf(
                "%s,%s,%s,%s,%s,%s,%s\n",
                $row['id'],
                $row['account'],
                $row['currency'],
                $row['amount'],
                $row['type'],
                str_replace(',', ';', $row['description']),
                $row['date']
            );
        }

        return $csv;
    }

    private function exportToXml(array $data): string
    {
        $xml = new \SimpleXMLElement('<report></report>');
        $xml->addChild('name', $data['report_name']);
        $xml->addChild('generated_at', $data['generated_at']);
        
        $summary = $xml->addChild('summary');
        $summary->addChild('total_transactions', $data['summary']['total_transactions']);
        $summary->addChild('total_amount', $data['summary']['total_amount']);
        
        $transactions = $xml->addChild('transactions');
        foreach ($data['data'] as $transaction) {
            $transactionNode = $transactions->addChild('transaction');
            foreach ($transaction as $key => $value) {
                $transactionNode->addChild($key, htmlspecialchars($value));
            }
        }

        return $xml->asXML();
    }
}
```

##### AccountBalanceReportGenerator:
```php
<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use App\Models\Account;
use App\Models\AccountBalance;

class AccountBalanceReportGenerator implements ReportGeneratorInterface
{
    public function generate(array $parameters = []): array
    {
        $validated = $this->validateParameters($parameters);
        
        if (!$validated['valid']) {
            throw new \InvalidArgumentException('Invalid parameters: ' . implode(', ', $validated['errors']));
        }

        $query = Account::with(['balances.currency']);

        // تطبيق الفلاتر
        if (isset($parameters['account_type'])) {
            $query->where('account_type', $parameters['account_type']);
        }

        if (isset($parameters['is_active'])) {
            $query->where('is_active', $parameters['is_active']);
        }

        $accounts = $query->get();

        $totalBalances = [];
        $accountsData = [];

        foreach ($accounts as $account) {
            $accountBalances = [];
            
            foreach ($account->balances as $balance) {
                $currencyCode = $balance->currency->CurrencyCode ?? 'N/A';
                $accountBalances[] = [
                    'currency' => $currencyCode,
                    'balance' => $balance->current_balance,
                    'updated_at' => $balance->updated_at->toDateString()
                ];

                // تجميع الأرصدة الإجمالية
                if (!isset($totalBalances[$currencyCode])) {
                    $totalBalances[$currencyCode] = 0;
                }
                $totalBalances[$currencyCode] += $balance->current_balance;
            }

            $accountsData[] = [
                'id' => $account->id,
                'name' => $account->name,
                'type' => $account->account_type,
                'identifier' => $account->identifier,
                'is_active' => $account->is_active,
                'balances' => $accountBalances
            ];
        }

        return [
            'report_name' => $this->getName(),
            'generated_at' => now()->toISOString(),
            'parameters' => $parameters,
            'summary' => [
                'total_accounts' => $accounts->count(),
                'active_accounts' => $accounts->where('is_active', true)->count(),
                'total_balances_by_currency' => $totalBalances
            ],
            'data' => $accountsData
        ];
    }

    public function getName(): string
    {
        return 'تقرير أرصدة الحسابات';
    }

    public function getDescription(): string
    {
        return 'تقرير شامل لأرصدة جميع الحسابات مع تجميع الأرصدة حسب العملة';
    }

    public function getRequiredParameters(): array
    {
        return [
            'account_type' => [
                'type' => 'string',
                'required' => false,
                'description' => 'نوع الحساب (asset, liability, equity, revenue, expense)'
            ],
            'is_active' => [
                'type' => 'boolean',
                'required' => false,
                'description' => 'حالة الحساب (true للفعال، false لغير الفعال)'
            ]
        ];
    }

    public function validateParameters(array $parameters): array
    {
        $errors = [];
        $validAccountTypes = ['asset', 'liability', 'equity', 'revenue', 'expense'];

        if (isset($parameters['account_type']) && !in_array($parameters['account_type'], $validAccountTypes)) {
            $errors[] = 'نوع الحساب غير صالح. الأنواع المسموحة: ' . implode(', ', $validAccountTypes);
        }

        if (isset($parameters['is_active']) && !is_bool($parameters['is_active'])) {
            $errors[] = 'حالة الحساب يجب أن تكون true أو false';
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
                return $this->exportToCsv($data);
            
            default:
                throw new \InvalidArgumentException("Unsupported export format: {$format}");
        }
    }

    private function exportToCsv(array $data): string
    {
        if (empty($data['data'])) {
            return '';
        }

        $csv = "Account ID,Account Name,Type,Identifier,Active,Currency,Balance,Updated At\n";
        
        foreach ($data['data'] as $account) {
            foreach ($account['balances'] as $balance) {
                $csv .= sprintf(
                    "%s,%s,%s,%s,%s,%s,%s,%s\n",
                    $account['id'],
                    $account['name'],
                    $account['type'],
                    $account['identifier'],
                    $account['is_active'] ? 'Yes' : 'No',
                    $balance['currency'],
                    $balance['balance'],
                    $balance['updated_at']
                );
            }
        }

        return $csv;
    }
}
```

#### ✅ Report Factory:
```php
<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use InvalidArgumentException;

class ReportFactory
{
    /**
     * مولدات التقارير المسجلة
     */
    private static array $generators = [
        'transactions' => TransactionReportGenerator::class,
        'account_balances' => AccountBalanceReportGenerator::class,
        'currency_summary' => CurrencySummaryReportGenerator::class,
        'monthly_summary' => MonthlySummaryReportGenerator::class,
    ];

    /**
     * إنشاء مولد تقرير
     */
    public static function create(string $type): ReportGeneratorInterface
    {
        if (!isset(self::$generators[$type])) {
            throw new InvalidArgumentException("Unknown report type: {$type}");
        }

        $generatorClass = self::$generators[$type];
        
        if (!class_exists($generatorClass)) {
            throw new InvalidArgumentException("Report generator class not found: {$generatorClass}");
        }

        $generator = new $generatorClass();

        if (!$generator instanceof ReportGeneratorInterface) {
            throw new InvalidArgumentException("Report generator must implement ReportGeneratorInterface");
        }

        return $generator;
    }

    /**
     * تسجيل مولد تقرير جديد
     */
    public static function register(string $type, string $generatorClass): void
    {
        if (!class_exists($generatorClass)) {
            throw new InvalidArgumentException("Generator class not found: {$generatorClass}");
        }

        if (!is_subclass_of($generatorClass, ReportGeneratorInterface::class)) {
            throw new InvalidArgumentException("Generator class must implement ReportGeneratorInterface");
        }

        self::$generators[$type] = $generatorClass;
    }

    /**
     * الحصول على جميع أنواع التقارير المتاحة
     */
    public static function getAvailableTypes(): array
    {
        return array_keys(self::$generators);
    }

    /**
     * الحصول على معلومات جميع التقارير
     */
    public static function getReportsInfo(): array
    {
        $reports = [];

        foreach (self::$generators as $type => $generatorClass) {
            try {
                $generator = new $generatorClass();
                $reports[$type] = [
                    'name' => $generator->getName(),
                    'description' => $generator->getDescription(),
                    'parameters' => $generator->getRequiredParameters()
                ];
            } catch (\Exception $e) {
                $reports[$type] = [
                    'name' => 'خطأ في التحميل',
                    'description' => 'فشل في تحميل معلومات التقرير: ' . $e->getMessage(),
                    'parameters' => []
                ];
            }
        }

        return $reports;
    }

    /**
     * إلغاء تسجيل مولد تقرير
     */
    public static function unregister(string $type): void
    {
        unset(self::$generators[$type]);
    }
}
```

#### ✅ Report Service:
```php
<?php

namespace App\Services\Reports;

use App\Contracts\Reports\ReportGeneratorInterface;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;

class ReportService
{
    /**
     * توليد تقرير
     */
    public function generateReport(string $type, array $parameters = [], bool $useCache = true): array
    {
        try {
            $generator = ReportFactory::create($type);
            
            // إنشاء مفتاح التخزين المؤقت
            $cacheKey = $this->generateCacheKey($type, $parameters);
            
            if ($useCache && Cache::has($cacheKey)) {
                Log::info("Report served from cache", ['type' => $type, 'cache_key' => $cacheKey]);
                return Cache::get($cacheKey);
            }

            // توليد التقرير
            $startTime = microtime(true);
            $report = $generator->generate($parameters);
            $executionTime = microtime(true) - $startTime;

            // إضافة معلومات الأداء
            $report['performance'] = [
                'execution_time' => round($executionTime, 4),
                'memory_usage' => $this->formatBytes(memory_get_peak_usage(true)),
                'cached' => false
            ];

            // حفظ في التخزين المؤقت لمدة ساعة
            if ($useCache) {
                Cache::put($cacheKey, $report, 3600);
            }

            Log::info("Report generated successfully", [
                'type' => $type,
                'execution_time' => $executionTime,
                'parameters' => $parameters
            ]);

            return $report;

        } catch (\Exception $e) {
            Log::error("Failed to generate report", [
                'type' => $type,
                'parameters' => $parameters,
                'error' => $e->getMessage()
            ]);

            throw $e;
        }
    }

    /**
     * تصدير تقرير
     */
    public function exportReport(string $type, array $parameters = [], string $format = 'json'): string
    {
        $generator = ReportFactory::create($type);
        $report = $this->generateReport($type, $parameters);
        
        return $generator->export($report, $format);
    }

    /**
     * الحصول على معلومات التقارير المتاحة
     */
    public function getAvailableReports(): array
    {
        return ReportFactory::getReportsInfo();
    }

    /**
     * التحقق من صحة معاملات التقرير
     */
    public function validateReportParameters(string $type, array $parameters): array
    {
        $generator = ReportFactory::create($type);
        return $generator->validateParameters($parameters);
    }

    /**
     * مسح التخزين المؤقت للتقارير
     */
    public function clearReportCache(string $type = null): bool
    {
        if ($type) {
            $pattern = "report:{$type}:*";
        } else {
            $pattern = "report:*";
        }

        $keys = Cache::getRedis()->keys($pattern);
        
        if (empty($keys)) {
            return true;
        }

        return Cache::getRedis()->del($keys) > 0;
    }

    /**
     * إنشاء مفتاح التخزين المؤقت
     */
    private function generateCacheKey(string $type, array $parameters): string
    {
        ksort($parameters); // ترتيب المعاملات للحصول على مفتاح ثابت
        $paramHash = md5(json_encode($parameters));
        return "report:{$type}:{$paramHash}";
    }

    /**
     * تنسيق حجم الذاكرة
     */
    private function formatBytes(int $bytes, int $precision = 2): string
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
            $bytes /= 1024;
        }
        
        return round($bytes, $precision) . ' ' . $units[$i];
    }
}
```

#### ✅ Report Controller:
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Reports\ReportService;
use Illuminate\Http\Request;
use Illuminate\Http\Response;

class ReportController extends Controller
{
    private ReportService $reportService;

    public function __construct(ReportService $reportService)
    {
        $this->reportService = $reportService;
    }

    /**
     * الحصول على قائمة التقارير المتاحة
     */
    public function index()
    {
        try {
            $reports = $this->reportService->getAvailableReports();
            
            return response()->json([
                'success' => true,
                'data' => $reports
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في الحصول على قائمة التقارير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * توليد تقرير
     */
    public function generate(Request $request, string $type)
    {
        try {
            // التحقق من صحة المعاملات
            $validation = $this->reportService->validateReportParameters($type, $request->all());
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            // توليد التقرير
            $useCache = $request->boolean('use_cache', true);
            $report = $this->reportService->generateReport($type, $request->all(), $useCache);

            return response()->json([
                'success' => true,
                'data' => $report
            ]);

        } catch (\InvalidArgumentException $e) {
            return response()->json([
                'success' => false,
                'message' => 'نوع تقرير غير صالح',
                'error' => $e->getMessage()
            ], 400);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في توليد التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * تصدير تقرير
     */
    public function export(Request $request, string $type)
    {
        $request->validate([
            'format' => 'required|in:json,csv,xml'
        ]);

        try {
            // التحقق من صحة المعاملات
            $validation = $this->reportService->validateReportParameters($type, $request->except('format'));
            
            if (!$validation['valid']) {
                return response()->json([
                    'success' => false,
                    'message' => 'معاملات غير صالحة',
                    'errors' => $validation['errors']
                ], 422);
            }

            // تصدير التقرير
            $format = $request->input('format', 'json');
            $exportedData = $this->reportService->exportReport($type, $request->except('format'), $format);

            // تحديد نوع المحتوى وامتداد الملف
            $contentType = $this->getContentType($format);
            $filename = "{$type}_report_" . date('Y-m-d_H-i-s') . ".{$format}";

            return response($exportedData, 200)
                ->header('Content-Type', $contentType)
                ->header('Content-Disposition', "attachment; filename=\"{$filename}\"");

        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في تصدير التقرير',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * مسح التخزين المؤقت للتقارير
     */
    public function clearCache(Request $request)
    {
        try {
            $type = $request->input('type');
            $cleared = $this->reportService->clearReportCache($type);

            return response()->json([
                'success' => true,
                'message' => $cleared ? 'تم مسح التخزين المؤقت بنجاح' : 'لا توجد بيانات مؤقتة لمسحها'
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في مسح التخزين المؤقت',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * الحصول على نوع المحتوى حسب الصيغة
     */
    private function getContentType(string $format): string
    {
        return match ($format) {
            'json' => 'application/json',
            'csv' => 'text/csv',
            'xml' => 'application/xml',
            default => 'text/plain'
        };
    }
}
```

---

## 📁 هيكل الملفات الجديد للتقارير

```
app/
├── Contracts/
│   └── Reports/
│       └── ReportGeneratorInterface.php         # واجهة التقارير
├── Services/
│   └── Reports/
│       ├── ReportService.php                    # خدمة التقارير الرئيسية
│       ├── ReportFactory.php                    # مصنع التقارير
│       ├── TransactionReportGenerator.php       # تقرير المعاملات
│       ├── AccountBalanceReportGenerator.php    # تقرير الأرصدة
│       ├── CurrencySummaryReportGenerator.php   # تقرير العملات
│       └── MonthlySummaryReportGenerator.php    # التقرير الشهري
└── Http/
    └── Controllers/
        └── Api/
            └── ReportController.php              # تحكم التقارير
```

---

## ✅ فوائد تطبيق OCP في نظام التقارير

### 1. إضافة تقارير جديدة بدون تعديل الكود الموجود
```php
// إضافة تقرير جديد - لا نحتاج تعديل أي كود موجود!
class CustomReportGenerator implements ReportGeneratorInterface 
{
    // تطبيق الواجهة
}

// تسجيل التقرير الجديد
ReportFactory::register('custom_report', CustomReportGenerator::class);
```

### 2. مرونة في التصدير
- إضافة صيغ تصدير جديدة دون تعديل الكود
- كل تقرير يمكنه تخصيص طريقة التصدير

### 3. سهولة الاختبار
- اختبار كل تقرير بشكل منفصل
- Mock interfaces بسهولة

### 4. إعادة الاستخدام
- استخدام نفس الواجهة لتقارير مختلفة
- مشاركة منطق التخزين المؤقت والتصدير

---

**تاريخ التطبيق:** 30 أغسطس 2025  
**الحالة:** جاري التطبيق... 🔄  
**التالي:** إنشاء باقي التقارير ونظام الإشعارات