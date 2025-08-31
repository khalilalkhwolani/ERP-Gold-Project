# 04 — Interface Segregation Principle (ISP)

## الملخص
- **تعريف**: لا ينبغي إجبار العملاء على الاعتماد على واجهات (أو أساليب) لا يستخدمونها.
- **التطبيق في المشروع**: فصل قدرات تقارير النظام إلى واجهات صغيرة ومتخصصة بدل واجهة واحدة كبيرة، وجعل الخدمات تتعامل فقط مع الواجهة التي تحتاجها.

## الواجهات المتخصصة في التقارير
- **ReportGeneratorInterface**: مسؤول عن `generate` وتعريف بيانات التعريف مثل الاسم والوصف والمعاملات المطلوبة.
- **ValidatableReportInterface**: مسؤول عن التحقق من صحة المعاملات (`validateParameters`, `getValidationRules`, `getValidationMessages`).
- **ExportableReportInterface**: مسؤول عن التصدير وتحديد الصيغ المدعومة (`getSupportedFormats`, `supportsFormat`, `exportToFormat`).
- **CacheableReportInterface**: مسؤول عن سياسات التخزين المؤقت (`getCacheDuration`, `getCacheKey`, `isCacheable`, `getCacheTags`).
- **PerformanceAwareReportInterface**: مسؤول عن حدود الأداء والتقديرات (`getMaxExecutionTime`, `getMaxMemoryUsage`, `requiresBackgroundProcessing`, `getEstimatedDataSize`).

هذه الواجهات موجودة مسبقًا داخل `app/Contracts/Reports`، وتم تحديث الاستهلاك بما يتوافق مع ISP.

## ما التغيير الذي أُجري؟
في `ReportService` تم تعديل طريقة التحقق من المعاملات لتستخدم واجهة التحقق فقط عند توفرها:

### قبل (ينتهك ISP ضمنيًا لأن كل مولد يُتوقع أن يوفّر التحقق)
```php
public function validateReportParameters(string $type, array $parameters): array
{
    $generator = ReportFactory::create($type);
    return $generator->validateParameters($parameters);
}
```

### بعد (تطبيق ISP)
```php
public function validateReportParameters(string $type, array $parameters): array
{
    $generator = ReportFactory::create($type);

    if ($generator instanceof \App\Contracts\Reports\ValidatableReportInterface) {
        return $generator->validateParameters($parameters);
    }

    return [
        'valid' => true,
        'errors' => [],
        'warnings' => []
    ];
}
```
- الآن، لا نُلزم جميع مولدات التقارير بامتلاك أساليب تحقق. من يدعم التحقق يعلن ذلك عبر الواجهة المتخصصة.

## لماذا هذا يحقق ISP؟
- **فصل المسؤوليات**: كل قدرة في واجهة متخصصة مستقلة.
- **خفض الاقتران**: `ReportService` لا يعتمد إلا على الواجهة التي يحتاجها وقت التنفيذ.
- **قابلية التوسّع**: إضافة قدرات جديدة لا تؤثر إلا على العملاء المهتمين بها.

## توصيات لتحسين الالتزام بالـ ISP (اختياري لاحقًا)
يمكن جعل مولدات التقارير تصرّح صراحة بالواجهات التي تدعمها، أو ترث قاعدة جاهزة:

### خيار 1: التصريح الصريح بالواجهات المدعومة
```php
use App\Contracts\Reports\{ReportGeneratorInterface, ValidatableReportInterface, ExportableReportInterface, CacheableReportInterface};

class AccountBalanceReportGenerator implements
    ReportGeneratorInterface,
    ValidatableReportInterface,
    ExportableReportInterface,
    CacheableReportInterface
{
    // generate/getName/getDescription/getRequiredParameters...
    // validateParameters/getValidationRules/getValidationMessages...
    // getSupportedFormats/supportsFormat/exportToFormat...
    // getCacheDuration/getCacheKey/isCacheable/getCacheTags...
}
```

### خيار 2: الوراثة من قاعدة توفر تطبيقات افتراضية (محفّز لإعادة الاستخدام)
```php
abstract class AbstractReportGenerator implements
    ReportGeneratorInterface,
    ExportableReportInterface,
    CacheableReportInterface,
    ValidatableReportInterface,
    PerformanceAwareReportInterface
{
    // يوفر تطبيقات افتراضية قابلة للتخصيص
}

class AccountBalanceReportGenerator extends AbstractReportGenerator
{
    public function generate(array $parameters = []): array { /* ... */ }
    public function getName(): string { /* ... */ }
    public function getDescription(): string { /* ... */ }
    // تخصيص ما يلزم فقط
}
```
- كلا الخيارين صحيح؛ الوراثة من `AbstractReportGenerator` تقلل التكرار، بينما التصريح الصريح يبقي المرونة كاملة.

## الاستهلاك الآمن في الخدمات (التزام ISP)
- `ReportService::exportReport` يتحقق من `ExportableReportInterface` قبل التصدير.
- `ReportService::generateReport` يستخدم قدرات التخزين المؤقت فقط لو كانت مدعومة (`CacheableReportInterface`).
- الآن `validateReportParameters` يتحقق من `ValidatableReportInterface` أولًا.

## كيفية الاستخدام والاختبار
1. توليد تقرير:
```php
$service = app(\App\Services\Reports\ReportService::class);
$report = $service->generateReport('account_balance', ['is_active' => true]);
```

2. التحقق من المعاملات:
```php
$validation = $service->validateReportParameters('account_balance', ['is_active' => true]);
// يعيد نتيجة مفصلة إذا كان المولد يدعم ValidatableReportInterface
```

3. التصدير (يتحقق من الواجهة أولًا):
```php
$export = $service->exportReport('currency_summary', ['sort_by' => 'balance'], 'csv');
```

4. اختبار سريع عبر PHPUnit (إرشاد):
- أضف اختبارًا يؤكد أن `validateReportParameters` لا يرمي استثناءً لمولد لا يطبق الواجهة ويعيد `{ valid: true }`.
- أضف اختبارًا يؤكد أن المولدات التي تطبق `ValidatableReportInterface` يتم استدعاء التحقق الخاصة بها.

## ملاحظات التوافق
- لا يوجد كسر للتوافق: بقي الاستدعاء كما هو، لكننا أضفنا تفويضًا شرطيًا للواجهات المتخصصة.
- `ReportService::exportReport` يحافظ على طريقة قديمة `export` إن وُجدت لضمان دعم قديم.

## الخلاصة
- تم تطبيق ISP عبر جعل خدمة التقارير تعتمد فقط على الواجهات المتخصصة عند الحاجة.
- يُنصح لاحقًا بتحديث مولدات التقارير للتصريح صراحة بالواجهات التي تدعمها أو الوراثة من `AbstractReportGenerator` لتقليل التكرار وتعزيز الالتزام بالمبدأ.