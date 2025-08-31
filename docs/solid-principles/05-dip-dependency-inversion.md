# 05 — Dependency Inversion Principle (DIP)

## الملخص
- **تعريف**: اعتمد على التجريدات لا على التفاصيل. الوحدات العليا لا يجب أن تعتمد على الوحدات الدنيا؛ كلاهما يعتمد على التجريدات.
- **هدف التعديل**: فك اقتران `ReportService` عن تفاصيل إنشاء مولدات التقارير، وربطها بواجهة مصنع يمكن تبديل تنفيذها بسهولة.

## ما الذي أضفناه؟
1) واجهة لمصنع التقارير:
```php
// app/Contracts/Reports/ReportGeneratorFactoryInterface.php
interface ReportGeneratorFactoryInterface {
    public function create(string $type): ReportGeneratorInterface;
    public function register(string $type, string $generatorClass): void;
    public function unregister(string $type): void;
    public function isRegistered(string $type): bool;
    public function getGeneratorClass(string $type): ?string;
    public function loadFromConfig(array $config): void;
    public function getAvailableTypes(): array;
    public function getReportsInfo(): array;
    public function getStats(): array;
}
```

2) تنفيذ يعتمد على الحاوية:
```php
// app/Services/Reports/LaravelReportFactory.php
class LaravelReportFactory implements ReportGeneratorFactoryInterface {
    public function __construct(private Container $container, private array $generators = []) {}
    public function create(string $type): ReportGeneratorInterface { /* make() + تحقق من الواجهة */ }
    public function register(string $type, string $generatorClass): void { /* تحقق + تسجيل */ }
    public function loadFromConfig(array $config): void { /* تحميل من config/reports.php */ }
    /* بقية الأساليب */
}
```

3) ملف إعدادات للربط بين الأنواع والأصناف:
```php
// config/reports.php
return [
    'transactions' => App\Services\Reports\TransactionReportGenerator::class,
    'account_balances' => App\Services\Reports\AccountBalanceReportGenerator::class,
    // ...
];
```

4) ربط الواجهة بالتنفيذ في الحاوية:
```php
// AppServiceProvider::register()
$this->app->singleton(ReportGeneratorFactoryInterface::class, function ($app) {
    $factory = new LaravelReportFactory($app);
    $factory->loadFromConfig(config('reports', []));
    return $factory;
});
```

5) تحديث ReportService لحقن المصنع بدل الاعتماد الثابت:
```php
class ReportService {
    public function __construct(private ReportGeneratorFactoryInterface $factory) {}
    public function generateReport(string $type, array $parameters = [], bool $useCache = true): array {
        $generator = $this->factory->create($type);
        // ...
    }
    public function exportReport(...) { $generator = $this->factory->create($type); /* ... */ }
    public function getAvailableReports(): array { return $this->factory->getReportsInfo(); }
    public function validateReportParameters(...) { $generator = $this->factory->create($type); /* ... */ }
}
```

## لماذا هذا يحقق DIP؟
- `ReportService` (وحدة عليا) يعتمد الآن على تجريد `ReportGeneratorFactoryInterface` بدل تفاصيل مصنع ثابت أو `new`.
- يمكن تبديل تنفيذ المصنع (مثلاً نسخة تستخدم ميزات أخرى أو مصدر تكوين مختلف) دون تعديل العملاء.

## الفوائد
- قابلية الاختبار: يمكن حقن Factory وهمي في الاختبارات بسهولة.
- المرونة: إضافة/تبديل مولدات تقارير عبر إعدادات config فقط.
- تقليل الاقتران: لا معرفة لتفاصيل الأصناف داخل الخدمة.

## تعليمات التهيئة والاستخدام
1) تأكد من تحميل الإعدادات: `config/reports.php`.
2) الحاوية تربط الواجهة تلقائيًا عبر `AppServiceProvider`.
3) الاستخدام يبقى كما هو:
```php
$service = app(\App\Services\Reports\ReportService::class);
$report = $service->generateReport('currency_summary', ['sort_by' => 'balance']);
```

## اختبار مختصر (اقتراح)
- حقن Factory وهمي في `ReportService` يُرجع مولدًا وهميًا ينفذ ReportGeneratorInterface، وتحقق من أن `generateReport` يستدعيه.
- تأكد أن `exportReport` يتحقق من `ExportableReportInterface` قبل التصدير.

## ملاحظات
- يمكن لاحقًا تجريد التخزين المؤقت والتسجيل أيضًا إن رغبت: إنشاء واجهات `CachePort` و`LoggerPort` وحقنها، لتطبيق DIP بشكل أوسع.