# توثيق تقييد محاولات تسجيل الدخول (Login Throttling)

يوضح هذا المستند كيفية تفعيل وتخصيص تقييد محاولات تسجيل الدخول في تطبيق Laravel (ويب + API)، وما هي رسائل الاستجابة المتوقعة، وكيفية اختبار السلوك.

## لماذا نستخدم التقييد؟
- **منع الهجمات بالقوة الغاشمة** على بيانات الاعتماد.
- **تحسين تجربة المستخدم** بإظهار رسائل واضحة عند تجاوز الحد.

## ملخص التنفيذ
- تمت إضافة محدد معدل مسمى: `login`.
- تم ربطه بمسار تسجيل الدخول للويب ومسار تسجيل الدخول للـ API.
- يعيد **Redirect مع رسالة خطأ** للويب و**رد JSON 429** للـ API.

## المواضع المعدلة في الكود

### 1) تعريف محدد المعدل (Named Rate Limiter)
- الملف: `app/Providers/AppServiceProvider.php`
```php
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

public function boot(): void
{
    RateLimiter::for('login', function (Request $request) {
        return Limit::perMinute(5)->by($request->ip())
            ->response(function (Request $request, array $headers) {
                if ($request->expectsJson()) {
                    return new JsonResponse([
                        'message' => 'Too many login attempts. Please try again later.',
                    ], 429, $headers);
                }

                return redirect()->back()
                    ->withErrors(['login' => 'عدد محاولات تسجيل الدخول تجاوز الحد. حاول مرة أخرى لاحقًا.'])
                    ->withHeaders($headers);
            });
    });
}
```

- تفسير:
  - `Limit::perMinute(5)`: يسمح بخمس محاولات في الدقيقة لكل IP.
  - `by($request->ip())`: مفتاح التقييد حسب عنوان IP (يمكن تغييره إلى البريد/اسم المستخدم أو مزجهما).
  - ردود مخصصة:
    - API/AJAX: JSON 429.
    - Web: Redirect back مع رسالة خطأ داخل الـ errors bag.

### 2) ربط المحدد بالمسارات
- الويب: `routes/web.php`
```php
Route::post('/login', [AuthController::class, 'login'])
    ->name('login.post')
    ->middleware('throttle:login');
```
- الـ API: `routes/api.php`
```php
Route::post('/login', [\App\Http\Controllers\Api\AuthController::class, 'login'])
    ->middleware('throttle:login');
```

## عرض رسالة الخطأ في صفحة الويب
ضع في `resources/views/auth/login.blade.php` (أو ما يقابله):
```blade
@if ($errors->has('login'))
    <div class="alert alert-danger">{{ $errors->first('login') }}</div>
@endif
```

## تخصيصات شائعة
- تغيير عدد المحاولات أو النافذة الزمنية:
  ```php
  Limit::perMinute(10) // أو ->by($request->input('username'))
  ```
- استخدام مفتاح ممزوج IP + اسم المستخدم لتقليل الحظر الجماعي IP:
  ```php
  ->by($request->ip().'|'.($request->input('username') ?? 'guest'))
  ```
- إظهار وقت الانتظار المتبقي:
  - يمكن قراءة `Retry-After` من الهيدر وعرضه للمستخدم (فرونت).

## اختبار السلوك
1) الويب:
   - افتح `/login` وأدخل بيانات خاطئة 5 مرات خلال دقيقة.
   - في المرة 6 سترى رسالة: "عدد محاولات تسجيل الدخول تجاوز الحد...".
2) API:
   - أرسل 6 طلبات خاطئة إلى `/api/login` خلال دقيقة.
   - ستحصل على `HTTP 429` وجسم JSON:
     ```json
     { "message": "Too many login attempts. Please try again later." }
     ```

## ملاحظات تشغيلية
- بعد أي تعديل على `AppServiceProvider`، يفضل تحديث كاش التهيئة:
  ```bash
  php artisan config:clear && php artisan config:cache
  ```
- إذا كان لديك Proxy/Nginx أمام Laravel، تأكد أن عنوان الـ IP الحقيقي يُمرر بشكل صحيح (Trusted Proxies) وإلا قد يحسب التقييد على IP الخادم.

## الأسئلة الشائعة (FAQ)
- لا تظهر رسالة في واجهة الويب؟
  - تأكد من تضمين وسم عرض الأخطاء في القالب (`$errors->has('login')`).
  - تأكد من استخدام `throttle:login` على مسار POST /login.
- نريد رسالة عربية للـ API أيضًا؟
  - عدّل نص الرسالة داخل `JsonResponse`.
