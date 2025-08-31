# سياسات التفويض (Policies)

هذا الملف يوضح لماذا نستخدم سياسات التفويض، وكيف تعمل داخل النظام، وأين تم ربطها، وكيفية استخدامها في الكنترولرز والواجهات.

## لماذا استخدمنا السياسات؟
- **فصل منطق التفويض عن الكنترولرز**: نبقي قرارات الصلاحيات في مكان واحد سهل الصيانة.
- **التوافق مع الصلاحيات الموجودة**: نربط السياسات مباشرةً بأسماء الصلاحيات المخزنة في `permissions` وارتباطها عبر `grouppermissions`.
- **الأمان والوضوح**: منع الوصول غير المصرّح به بشكل مركزي وقابل للاختبار.

## كيف تعمل السياسات هنا؟
- كل مستخدم ينتمي إلى مجموعة `UserGroup` (الحقل `users.GroupID`).
- كل مجموعة لها صلاحيات متعددة `Permission` عبر جدول الربط `grouppermissions`.
- الدالة `User::hasPermission($name)` تتحقّق إن كان للمستخدم (من خلال مجموعته) صلاحية بالاسم.
- تم تفعيل تجاوز "المشرف الأعلى" عبر `Gate::before` لمن لديهم معرّفات في `SUPER_ADMIN_IDS` في ملف `.env` (مثلاً: `SUPER_ADMIN_IDS=1,2`).
- تم تسجيل جميع السياسات وربطها بالموديلات في `App\Providers\AuthServiceProvider`، وتم تفعيل المزوّد في `bootstrap/providers.php`.

## أين تم ربطها؟
- `bootstrap/providers.php` يحتوي:
  - `App\Providers\AuthServiceProvider::class`
- `App\Providers\AuthServiceProvider` يربط الموديلات بالسياسات:
  - `ProductPolicy`, `TransactionPolicy`, `PaymentPolicy`, `AccountPolicy`, `AccountBalancePolicy`, `CurrencyPolicy`, `CategoryPolicy`, `UserPolicy`, `UserGroupPolicy`, `PermissionPolicy`, `TransactionDetailPolicy`.
- كذلك يفعّل تجاوز المشرف الأعلى:
```php
Gate::before(function ($user, $ability) {
    return method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin() ? true : null;
});
```

## خريطة الصلاحيات لكل موديل
- المنتج ProductPolicy
  - viewAny/view: Manage_Products
  - create: Inventory_Create
  - update: Inventory_Edit
  - delete: Inventory_Delete

- المعاملات TransactionPolicy
  - viewAny/view: Access_Transactions
  - create: Transactions_Create أو Create_Sale_Invoice أو Create_Purchase_Invoice
  - delete: Transactions_Delete

- المدفوعات PaymentPolicy
  - viewAny/view: Receive_Payments
  - create: Payments_Create أو Receive_Payments
  - delete: Payments_Delete

- الحسابات AccountPolicy
  - viewAny/view: Manage_Accounts
  - create: Accounts_Create
  - update: Accounts_Edit
  - delete: Accounts_Delete

- أرصدة الحسابات AccountBalancePolicy
  - viewAny/view: Manage_Accounts

- العملات CurrencyPolicy
  - viewAny/view: Manage_Settings
  - create: Currencies_Create
  - update: Currencies_Edit
  - delete: Currencies_Delete

- التصنيفات CategoryPolicy
  - viewAny/view: Manage_Settings
  - create: Categories_Create
  - update: Categories_Edit
  - delete: Categories_Delete

- المستخدمون UserPolicy
  - viewAny/view: Manage_Users
  - create: Users_Create
  - update: Users_Edit
  - delete: Users_Delete

- المجموعات (الأدوار) UserGroupPolicy
  - viewAny/view: Manage_Settings
  - create: Roles_Create
  - update: Roles_Edit
  - delete: Roles_Delete

- تفاصيل المعاملة TransactionDetailPolicy
  - viewAny/view: Access_Transactions

- الصلاحيات PermissionPolicy
  - viewAny/view/create/update/delete: Manage_Settings

## كيف أستخدم السياسات؟
### في الكنترولرز
- استخدام authorize داخل الأفعال لحماية العمليات:
```php
use App\Models\Product;

public function create() {
    $this->authorize('create', Product::class);
    // ...
}

public function update(Product $product) {
    $this->authorize('update', $product);
    // ...
}
```

### في الواجهات (Blade)
- إظهار/إخفاء الأزرار أو الروابط بناءً على التفويض:
```blade
@can('create', App\Models\Product::class)
  <a href="{{ route('inventory.create') }}" class="btn btn-primary">إضافة منتج</a>
@endcan

@cannot('delete', $product)
  <span class="text-muted">لا تملك صلاحية الحذف</span>
@endcannot
```

### في المسارات (اختياري)
- يمكنك استخدام Middleware `can` لسياسة محددة:
```php
Route::post('/products', [ProductController::class, 'store'])
    ->middleware('can:create,App\\Models\\Product');

Route::delete('/products/{product}', [ProductController::class, 'destroy'])
    ->middleware('can:delete,product');
```

## أسئلة شائعة وملاحظات
- تغيير اسم صلاحية يتطلب تحديث السجلات في `permissions` وربما تحديث السياسات إن كان الاسم مذكوراً صراحة.
- لإضافة صلاحيات قراءة فقط لقوائم/شاشات معيّنة، أضف صلاحية جديدة (مثل: `Inventory_View`) ثم حدّث السياسات وفقاً لذلك.
- لإضافة صلاحية جديدة:
  1) أضفها إلى جدول `permissions`.
  2) اربطها بالمجموعات المناسبة عبر `grouppermissions`.
  3) إن احتجت منطقاً جديداً، حدث السياسة المعنية لاستخدام الاسم الجديد.
- تأكد من ضبط `.env` على `SUPER_ADMIN_IDS` (مثال: `1,2`) إذا رغبت بتجاوز كامل للمشرفين الكبار.

## اختبار سريع للعمل
- كمستخدم عادي بلا صلاحيات: يجب رفض الوصول للأقسام المحمية.
- كمستخدم بصلاحية `Manage_Products`: تظهر عناصر المخزون والأزرار المرتبطة.
- كمستخدم Super Admin (ضمن SUPER_ADMIN_IDS): يجب أن يعمل كل شيء دون قيود.

هذا التوثيق يغطي السبب من استخدام السياسات، آلية عملها، مكان ربطها، وطريقة استخدامها عمليًا في النظام.