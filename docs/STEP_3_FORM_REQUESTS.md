# الخطوة 3: نقل التحقق إلى FormRequest

هذه الخطوة تنقل قواعد التحقق (Validation) من داخل المتحكمات إلى أصناف مستقلة من النوع `FormRequest` لزيادة القابلية للصيانة والاختبار وتوحيد الرسائل.

## ما أُنجز
- إنشاء المجلد: `app/Http/Requests/`
- إضافة:
  - `app/Http/Requests/LoginRequest.php` (لوجيك الويب)
  - `app/Http/Requests/ApiLoginRequest.php` (لوجيك API)
- تعديل المتحكمات لاستخدام الـ FormRequest:
  - `App/Http/Controllers/AuthController@login`
  - `App/Http/Controllers/Api/AuthController@login`

## الأصناف الجديدة

### 1) LoginRequest (ويب)
```php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'اسم المستخدم',
            'password' => 'كلمة المرور',
            'remember' => 'تذكرني',
        ];
    }
}
```

### 2) ApiLoginRequest (API)
```php
namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class ApiLoginRequest extends FormRequest
{
    public function authorize(): bool { return true; }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'اسم المستخدم',
            'password' => 'كلمة المرور',
        ];
    }
}
```

## تعديلات المتحكمات

- الويب: `App/Http/Controllers/AuthController.php`
```php
public function login(\App\Http\Requests\LoginRequest $request)
{
    $credentials = $request->validated();
    $remember = (bool) $request->boolean('remember');
    // ... بقية منطق المصادقة كما هو
}
```

- API: `App/Http/Controllers/Api/AuthController.php`
```php
public function login(\App\Http\Requests\ApiLoginRequest $request)
{
    $data = $request->validated();
    // ... بقية منطق المصادقة كما هو
}
```

## الفوائد
- **فصل الاهتمامات**: المتحكم يركز على المنطق والأعمال، والـ FormRequest على التحقق.
- **رسائل موحدة**: عبر `attributes()` و/أو ملفات اللغة.
- **سهولة الاختبار**: يمكن اختبار القواعد بشكل مستقل.

## التوافق والسلوك
- الويب: يبقى السلوك كما هو (Redirect مع errors bag عند الفشل).
- API: يستمر في إعادة `422` عند فشل التحقق و`401/403` لسيناريوهات المصادقة.

## اختبار سريع
1) أرسل بيانات غير صالحة (قصيرة جدًا) للويب وAPI وتأكد من رسائل الأخطاء.
2) أرسل بيانات صحيحة وتأكد من نجاح المصادقة كما السابق.

## الخطوة التالية (اختياري)
- إضافة ملفات لغة عربية مخصصة لرسائل التحقق.
- إضافة Normalization (trim/escape) قبل التحقق.
- عرض "الوقت المتبقي" عند تجاوز محاولات تسجيل الدخول باستخدام هيدر `Retry-After`.