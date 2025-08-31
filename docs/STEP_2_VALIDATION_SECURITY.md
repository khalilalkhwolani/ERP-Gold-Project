# الخطوة 2: حماية المدخلات (Validation + Security)

يوثق هذا المستند التشديدات التي أُضيفت على التحقق من المدخلات لمسارات تسجيل الدخول في الويب وواجهة الـ API، مع أمثلة عملية ورسائل أخطاء متوقعة وكيفية الاختبار.

## النطاق
- **الويب**: `App\Http\Controllers\AuthController@login`
- **API**: `App\Http\Controllers\Api\AuthController@login`

## ما الذي تغيّر؟
- تشديد قيود الحقول `username` و`password` بإضافة حدود طول دنيا وعليا.
- إضافة التحقق من الحقل `remember` كـ boolean في الويب.
- المحافظة على منطق المصادقة الحالي (ترقيه الـ MD5 إلى bcrypt في الويب، وفحص bcrypt في API).

## تفاصيل القواعد الجديدة
- **username**: `required|string|min:3|max:100`
- **password**: `required|string|min:6|max:100`
- **remember** (ويب فقط): `nullable|boolean`

## مواقع التعديل في الكود

### 1) الويب: `app/Http/Controllers/AuthController.php`
```php
$credentials = $request->validate([
    'username' => ['required', 'string', 'min:3', 'max:100'],
    'password' => ['required', 'string', 'min:6', 'max:100'],
    'remember' => ['nullable', 'boolean'],
], [], [
    'username' => 'اسم المستخدم',
    'password' => 'كلمة المرور',
    'remember' => 'تذكرني',
]);

$remember = (bool) $request->boolean('remember');
```

- **السلوك عند الفشل**: Redirect back مع رسائل أخطاء في الـ errors bag.
- **مفاتيح الأخطاء**: `username`, `password`, `remember`.

### 2) API: `app/Http/Controllers/Api/AuthController.php`
```php
$data = $request->validate([
    'username' => 'required|string|min:3|max:100',
    'password' => 'required|string|min:6|max:100',
]);
```

- **السلوك عند الفشل**: يعيد Laravel استجابة `422 Unprocessable Entity` مع JSON يحتوي تفاصيل الأخطاء لكل حقل.

## رسائل الأخطاء المتوقعة
- الويب (Blade):
  ```blade
  @if ($errors->has('username'))
      <div class="text-danger">{{ $errors->first('username') }}</div>
  @endif
  @if ($errors->has('password'))
      <div class="text-danger">{{ $errors->first('password') }}</div>
  @endif
  @if ($errors->has('remember'))
      <div class="text-danger">{{ $errors->first('remember') }}</div>
  @endif
  ```
- API (JSON مثال):
  ```json
  {
    "message": "The given data was invalid.",
    "errors": {
      "username": ["The username field must be at least 3 characters."],
      "password": ["The password field must be at least 6 characters."]
    }
  }
  ```

## المبررات الأمنية
- **حدود الطول**: تقلل مخاطر الإدخال الشاذ/الهجمات (payloads كبيرة وغير متوقعة).
- **نوع الحقل**: `boolean` لـ `remember` لمنع تمرير قيم نصية غير مقصودة.
- **فصل سلوك الويب وAPI**: رسائل واضحة لواجهات مختلفة مع الحفاظ على تجربة مستخدم نظيفة.

## التكامل مع الخطوة 1 (التقييد)
- تعمل هذه التشديدات بالتوازي مع محدد المعدل `login`.
- عند كثرة المحاولات الخاطئة، سيظهر:
  - **الويب**: رسالة فلاش بالعربية.
  - **API**: `HTTP 429` مع JSON.

## كيفية الاختبار
1) الويب:
   - افتح `/login` وأرسل حقولًا غير صالحة (قصيرة جدًا/طويلة جدًا).
   - تأكد من ظهور رسائل الأخطاء تحت الحقول المناسبة.
   - جرّب `remember` بقيم مثل `on` أو `1` وتحقق أن لا تُسبب أخطاء.
2) API:
   - عبر cURL:
     ```bash
     curl -X POST http://localhost/xau/public/api/login \
       -H "Accept: application/json" \
       -d "username=ab&password=123"
     ```
   - توقّع `422` مع تفاصيل الأخطاء. ثم جرّب قيماً صالحة وتحقق من استجابة المصادقة.

## ملاحظات تشغيلية
- تأكد من وجود `@csrf` في نموذج الويب.
- استخدم `{{ }}` في Blade لتفادي XSS، وتجنّب `{!! !!}` إلا عند التعقيم.
- بعد تحديثات المزودات/التهيئة يفضّل:
  ```bash
  php artisan config:clear && php artisan config:cache
  ```

## تحسينات مستقبلية (اختيارية)
- **FormRequest** مخصص: نقل قواعد التحقق إلى أصناف `LoginRequest` (ويب) و`ApiLoginRequest` (API) لسهولة الصيانة والاختبار.
- **تسوية المدخلات**: قصّ المسافات الزائدة (trim) و/أو تطبيع الحروف قبل التحقق.
- **قفل مؤقت للحساب** بعد عدد معين من المحاولات الفاشلة المتتالية لكل مستخدم.
- **مفتاح تقييد ممزوج**: المزج بين IP واسم المستخدم لتقليل الحظر الجماعي لـ IP.