# Validation & Security Overview

هذا المستند يوضح طبقات التحقق (Validation) والحماية (Security) الحالية في النظام مع الإشارة للملفات ذات الصلة وخطوات التشغيل.

## المحتويات
- المصادقة (Authentication)
- تقييد المعدّل (Rate Limiting)
- التحقق من المدخلات (Input Validation)
- قواعد الأعمال الحرجة (Business Rules Validation)
- حماية الواجهات (Web Security)
- طبقة قاعدة البيانات (DB Constraints & Indexes)
- اختبارات وجودة (Testing)
- تشغيل/ملاحظات تشغيلية (Ops Notes)
- تحسينات مستقبلية مقترحة

---

## المصادقة (Authentication)
- **تسجيل الدخول (ويب)**: `App\Http\Controllers\AuthController@showLogin/login/logout`
  - ترقية تلقائية لكلمة المرور من MD5 إلى bcrypt عند أول دخول ناجح.
  - استخدام جلسات Laravel القياسية.
- **تسجيل الدخول (API + JWT)**: `App\Http\Controllers\Api\AuthController`
  - تحقق كلمة المرور بالـ bcrypt.
  - إنشاء JWT عبر `php-open-source-saver/jwt-auth`، ونقاط `/login`, `/refresh`, `/logout`, `/me`.
  - رفض المستخدم غير الفعّال.

## تقييد المعدّل (Rate Limiting)
- **Limiter باسم login**: مهيأ في `App\Providers\AppServiceProvider::boot()`
  - 5 محاولات/دقيقة مع استجابة JSON للطلبات المتوقعة JSON ورسالة خطأ للويب.
- **API routes**: في `routes/api.php`
  - `/login` تحت `throttle:login`
  - `/refresh` تحت `throttle:30,1`
  - `/me` تحت `throttle:60,1`
  - `/logout` تحت `throttle:30,1`

## التحقق من المدخلات (Input Validation)
- **FormRequests**
  - `App\Http\Requests\LoginRequest` (ويب)
  - `App\Http\Requests\ApiLoginRequest` (API)
  - `App\Http\Requests\PaymentStoreRequest` (جديد)
    - قواعد: `type in [receipt,disbursement,transfer]`, أرقام الحسابات، التاريخ، المبلغ ≥ 0.01، العملة، الوصف ≤ 255، `transaction_id` اختياري.
  - `App\Http\Requests\TransactionStoreRequest` (جديد)
    - قواعد: `type in [Sale,Purchase]`, `AccountID`, `CurrencyID`, `TransactionDate`، ملاحظات اختيارية.
    - عناصر الفاتورة: مصفوفة عناصر مع `ProductID`, `Quantity ≥ 0.0001`, `UnitPrice ≥ 0`, `GoldWeight ≥ 0`.
    - دفعة مقدّمة: `upfront.amount ≥ 0`, `upfront.cash_account_id` اختياري.
- **داخل الكنترولرز (validate())**
  - `App\Http\Controllers\InventoryController@store/update`: تحقق من الحقول الأساسية للمنتج، مع توليد `ProductCode` إذا لزم.
  - `App\Http\Controllers\AccountController@store`: تحقق من اسم الحساب والنوع والحالة.

## قواعد الأعمال الحرجة (Business Rules Validation)
- **Payments**: `App\Http\Controllers\PaymentController@store`
  - فرض نوع الحساب بحسب نوع السند:
    - receipt: from=Customer, to=Cashbox/Bank
    - disbursement: from=Cashbox/Bank, to=Supplier
    - transfer: from/to كلاهما Cashbox/Bank
  - عند تمرير `transaction_id`:
    - حل المعرّف من `TransactionID` أو `TransactionNumber`.
    - منع الدفع لفاتورة مدفوعة بالكامل، وعدم تجاوز المتبقي.
    - فرض تطابق عملة السند مع عملة الفاتورة.
  - صناديق/بنوك: منع أخطاء العملة (إذا كان الحساب أحادي العملة لا يُقبل إدخال عملة مختلفة). وللتحويل يشترط توافر العملة في الحسابين.
  - تحديث أرصدة الحسابات و`PaidAmount` ذرّيًا داخل معاملة DB.
- **Transactions**: `App\Http\Controllers\TransactionController@store`
  - حساب إجمالي الفاتورة بخانة `LineTotal` لكل عنصر.
  - توليد رقم فاتورة `INV-YYYY-SEQ`.
  - سياسة المخزون: إذا `allow_negative_stock=0` في `system_settings` يتم منع البيع الذي يؤدي لمخزون/وزن سالب قبل التنفيذ.
  - التحقق من أن حساب العميل/المورد نشط.
  - دفعة مقدّمة: تطبيق قيود الرصيد وتسجيل حركة دفع مرتبطة وتحديث `PaidAmount`.

## حماية الواجهات (Web Security)
- **CSRF**: نماذج Blade تستخدم `@csrf` (مثال: `resources/views/auth/login.blade.php`).
- **XSS**: استخدام `{{ }}` لعرض القيم افتراضيًا مع هروب.
- **جلسات**: عند تسجيل الدخول يتم `session()->regenerate()` لمنع fixation.

## طبقة قاعدة البيانات (DB Constraints & Indexes)
- **فهارس**: عبر `database/migrations/2025_08_29_000001_add_indexes_core_tables.php`
  - accounts: `(AccountType, IsActive)`
  - payments: `PaymentDate`, `FromAccountID`, `ToAccountID`, `CurrencyID`
  - transactions: `TransactionDate`, `AccountID`, `(AccountID, TransactionType)`
  - products: `CategoryID`
  - account_balances: `updated_at` عند توفره
- **CHECK constraints**: عبر `2025_08_29_000002_add_checks_prevent_negative_and_nonnegative_money.php`
  - transactions: `TotalAmount >= 0 AND PaidAmount >= 0`
  - payments: `Amount >= 0`
  - products: `StockByUnit >= 0 AND StockByWeight >= 0`
  - account_balances: `CurrentBalance >= -999999999999.9999`
  - ملاحظة: تعتمد على MySQL 8+. في MariaDB/SQLite قد تختلف السلوكيات.
- **إعدادات النظام**: `2025_08_29_000003_add_optional_system_settings_table.php`
  - جدول `system_settings` مع مفتاح أساسي `key` وقيمة نصية.

## اختبارات وجودة (Testing)
- ملفات اختبار موجودة:
  - `tests/Feature/PaymentFlowTest.php`
  - `tests/Feature/TransactionFlowTest.php`
- يُنصح بإضافة حالات فشل التحقق (قيم سالبة، عملات غير متوافقة، حسابات غير نشطة، صناديق أحادية العملة…)

## تشغيل/ملاحظات تشغيلية (Ops Notes)
1. تنفيذ الترحيلات في الإنتاج:
   - نسخ احتياطي كامل.
   - `php artisan down`
   - `php artisan migrate --force`
   - `php artisan up`
2. فحوصات مسبقة قبل تفعيل CHECK/UNIQUE/FK (إن أضيفت لاحقًا): تأكد من خلو البيانات من الأيتام والقيم السالبة.
3. JWT: تأكد من إعدادات `config/jwt.php` والمفاتيح، وتفعيل blacklist إذا استُخدم `invalidate`.

## تحسينات مستقبلية مقترحة
- **Authorization (Policies/Gates)**: ضبط صلاحيات CRUD للمدفوعات والفواتير.
- **UNIQUE & FK**: إضافة تفرد وفهارس علاقات (مثلاً: `products(ProductCode)`, `transactions(TransactionNumber)`, و FK للعلاقات الأساسية).
- **Sanitization/Normalization**: قص المسافات وتطبيع الإدخال عبر Middleware أو داخل FormRequests.
- **Observability**: تسجيل تدقيق (Audit) لحركات مالية حساسة.

---

## مراجع سريعة للملفات
- Controllers: `app/Http/Controllers/*`
- FormRequests: `app/Http/Requests/*`
- Routes: `routes/web.php`, `routes/api.php`
- ServiceProvider (Rate Limiter): `app/Providers/AppServiceProvider.php`
- Views (login): `resources/views/auth/login.blade.php`
- Migrations: `database/migrations/*`
- Tests: `tests/Feature/*`