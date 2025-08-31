# توثيق إعداد HTTPS/SSL للمشروع

هذا الدليل يشرح تفعيل HTTPS/SSL للتطبيق (Laravel 11) محلياً على Laragon وكذلك ملاحظات النشر للإنتاج. يتضمن كل التعديلات البرمجية التي تمت، إعدادات البيئة، تهيئة الـ Virtual Host، اختبارات التحقق، ومعالجة الأعطال الشائعة.

---

## 1) الهدف
- تأمين كل الطلبات عبر HTTPS.
- إعادة توجيه أي طلب HTTP إلى HTTPS.
- توليد روابط URLs آمنة (https) من داخل Laravel.
- إضافة ترويسات أمان أساسية (Security Headers + HSTS + CSP).

---

## 2) المتطلبات
- Laragon على ويندوز (Apache أو Nginx).
- PHP 8.3+.
- إمكانية توليد شهادة محلية عبر Laragon/mkcert (أو أي حل SSL محلي).

---

## 3) التعديلات البرمجية التي تمت

### 3.1 إنشاء Middleware لإجبار HTTPS
- الملف: `app/Http/Middleware/RedirectToHttps.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class RedirectToHttps
{
    /**
     * Redirect all HTTP requests to HTTPS in production (or when FORCE_HTTPS=true).
     */
    public function handle(Request $request, Closure $next): Response
    {
        $shouldForce = app()->environment('production') || (bool) env('FORCE_HTTPS', false);

        // When behind a proxy, ensure TrustProxies is configured so isSecure() reflects X-Forwarded-Proto
        if ($shouldForce && !$request->isSecure()) {
            return redirect()->secure($request->getRequestUri(), 301);
        }

        return $next($request);
    }
}
```

### 3.2 إنشاء Middleware لهيدر الأمان
- الملف: `app/Http/Middleware/SecurityHeaders.php`

```php
<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class SecurityHeaders
{
    /**
     * Add baseline security headers (CSP can be tuned per project needs).
     */
    public function handle(Request $request, Closure $next): Response
    {
        /** @var Response $response */
        $response = $next($request);

        $response->headers->set('X-Frame-Options', 'SAMEORIGIN');
        $response->headers->set('X-Content-Type-Options', 'nosniff');
        $response->headers->set('Referrer-Policy', 'no-referrer-when-downgrade');
        $response->headers->set('X-XSS-Protection', '0'); // modern browsers ignore, rely on CSP

        // Only set HSTS when using HTTPS to avoid lock-in during local dev
        if ($request->isSecure()) {
            // max-age=6 months, includeSubDomains optional; preload optional (enable after validation)
            $response->headers->set('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');
        }

        // Basic CSP allowing required CDNs (Bootstrap, Font Awesome, Google Fonts)
        // Adjust per your production asset strategy (prefer self-hosting or Vite in the long term)
        $csp = [
            "default-src 'self'",
            // Allow JS from self and known CDNs
            "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com",
            // Allow CSS from self and CDNs + inline (Bootstrap/FontAwesome/Google Fonts)
            "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net https://cdnjs.cloudflare.com https://fonts.googleapis.com",
            // Images
            "img-src 'self' data: blob:",
            // Fonts (Google Fonts)
            "font-src 'self' data: https://fonts.gstatic.com",
            // XHR / fetch
            "connect-src 'self'",
            // Framing
            "frame-ancestors 'self'",
            // Upgrade insecure resource requests just in case
            'upgrade-insecure-requests',
        ];
        $response->headers->set('Content-Security-Policy', implode('; ', $csp));

        return $response;
    }
}
```

### 3.3 تسجيل وتفعيل الوسطاء في Laravel 11
- الملف: `bootstrap/app.php`
- تم إضافة الوسطاء وتفعيلهم لطبقتي الويب و API:

```php
->withMiddleware(function (Middleware $middleware): void {
    // تسجيل وسطاء JWT كأسماء مستعارة
    $middleware->alias([
        'jwt.auth'    => \PHPOpenSourceSaver\JWTAuth\Http\Middleware\Authenticate::class,
        'jwt.refresh' => \PHPOpenSourceSaver\JWTAuth\Http\Middleware\RefreshToken::class,
        'security.headers' => \App\Http\Middleware\SecurityHeaders::class,
        'redirect.https'   => \App\Http\Middleware\RedirectToHttps::class,
    ]);

    // أضف الوسيطين إلى طبقة الويب وطبقة API
    $middleware->web(append: [
        \App\Http\Middleware\SecurityHeaders::class,
        \App\Http\Middleware\RedirectToHttps::class,
    ]);

    $middleware->api(append: [
        \App\Http\Middleware\SecurityHeaders::class,
        \App\Http\Middleware\RedirectToHttps::class,
    ]);
})
```

### 3.4 فرض توليد روابط HTTPS داخل لارافيل
- الملف: `app/Providers/AppServiceProvider.php` ضمن `boot()`:

```php
// Force generated URLs to use HTTPS in production or when FORCE_HTTPS=true
if (app()->environment('production') || (bool) env('FORCE_HTTPS', false)) {
    \Illuminate\Support\Facades\URL::forceScheme('https');
}
```

### 3.5 إعدادات البيئة
- الملف: `.env`

```env
APP_URL=https://xau.test
FORCE_HTTPS=true
SESSION_SECURE_COOKIE=true
```

ملاحظة: استخدم `APP_URL=https://localhost` فقط إذا كان لديك VirtualHost SSL على `localhost` يشير إلى مجلد `public`.

---

## 4) إعداد HTTPS على Laragon (محلياً)

1. شغّل Laragon وافتح القائمة: Menu > www > Create Virtual Host…
2. اختر نطاق محلي (مثال: `xau.test`).
3. عيّن DocumentRoot إلى: `c:\laragon\www\xau\public`.
4. فعّل SSL (Laragon سيولّد شهادة عبر mkcert ويضبط ملف hosts).
5. أعد تشغيل Apache.
6. حدّث `.env`:
   - `APP_URL=https://xau.test`
   - `FORCE_HTTPS=true`
   - `SESSION_SECURE_COOKIE=true`
7. نفّذ داخل مجلد المشروع:

```powershell
php artisan config:clear
php artisan route:clear
```

8. افتح في المتصفح: `https://xau.test/` أو `https://xau.test/login`.

> إذا كنت تريد استخدام `https://localhost`، أنشئ VirtualHost SSL للنطاق `localhost` يوجّه إلى `c:\laragon\www\xau\public`.

---

## 5) التحقق والاختبار

### 5.1 التحقق عبر curl
```powershell
curl.exe -I https://xau.test
```
توقع:
- حالة 200/302 حسب الصفحة.
- ترويسات الأمان مثل:
  - `Strict-Transport-Security`
  - `Content-Security-Policy`
  - `X-Frame-Options`, `X-Content-Type-Options`, `Referrer-Policy`
- كوكيز آمنة: `secure; samesite=lax`

### 5.2 التحقق عبر المتصفح
- افتح أدوات المطور (F12) > Network و Console.
- تأكد من عدم وجود أخطاء `CSP` أو `Mixed Content`.

---

## 6) ملاحظات النشر للإنتاج
- فعّل شهادة SSL صالحة (Let's Encrypt أو مزوّدك).
- اجعل الخادم يستمع على 443 ويحوّل 80 إلى 443.
- أبقِ `APP_URL` بنطاقك https، و `FORCE_HTTPS=true`.
- إذا كنت خلف Proxy/Load Balancer:
  - مرّر الهيدر `X-Forwarded-Proto` من البروكسي.
  - تأكد أن Laravel يثق بالـ Proxy (حسب إعداداتك). الأهم أن `Request::isSecure()` يعكس القناة الفعلية.
- فكر بالانتقال إلى أصول محليّة/Vite بدل CDN لتبسيط `CSP`.

---

## 7) الأعطال الشائعة وحلولها

- 404 على `https://localhost`:
  - السبب: لا يوجد VirtualHost SSL لـ `localhost` يشير إلى `public`.
  - الحل: استخدم `https://xau.test` أو أنشئ VHost SSL صحيحاً لـ `localhost`.

- حلقة إعادة توجيه (Redirect Loop):
  - يحصل غالباً خلف Proxy غير مهيأ. تأكد من تمرير `X-Forwarded-Proto` وثقة Laravel بالـ Proxy.

- انهيار التنسيقات بعد التفعيل:
  - سبب شائع: `CSP` تمنع تحميل CSS/JS من CDN.
  - الحل: أضف نطاقات الـ CDN المستعملة إلى `SecurityHeaders` (تم السماح بـ jsDelivr, cdnjs, Google Fonts).

- تحذير شهادة غير موثوقة:
  - في البيئة المحلية، استخدم شهادة mkcert (Laragon) وثقّها في النظام/المتصفح.

- Mixed Content:
  - اجعل جميع الروابط والأصول عبر HTTPS.
  - تأكد من `APP_URL` يبدأ بـ `https` وفعّل `URL::forceScheme('https')` (تم تفعيله).

---

## 8) التراجع محلياً (عند الحاجة)
- أوقف الإجبار:
  - `.env` → `FORCE_HTTPS=false`
- امسح الكاش:

```powershell
php artisan config:clear
php artisan route:clear
```

> سيبقى Middleware الهيدر مفعلاً لكن HSTS لا يُرسل إلا على HTTPS، ولن يتم فرض التحويل إلى HTTPS.

---

## 9) ملخص التغييرات في المستودع
- إضافة:
  - `app/Http/Middleware/RedirectToHttps.php`
  - `app/Http/Middleware/SecurityHeaders.php`
- تعديل:
  - `bootstrap/app.php` (تسجيل الوسطاء وإلحاقهم بطبقتي web و api)
  - `app/Providers/AppServiceProvider.php` (فرض توليد روابط https)
  - `.env` (`APP_URL`, `FORCE_HTTPS`, `SESSION_SECURE_COOKIE`)
- توثيق:
  - `docs/HTTPS_SSL_SETUP.md` (هذا الملف)

---

## 10) أسئلة متكررة

- هل أحتاج لتفعيل HSTS مع `preload`؟
  - للإنتاج فقط وبعد التأكد التام من جاهزية النطاق بكافة النواحي. محلياً لا تُفعِّله.

- هل يمكن منع `unsafe-inline` في `CSP`؟
  - نعم، لكن ستحتاج لنقل الأنماط المضمّنة إلى ملفات CSS، و/أو استخدام `nonce`/`hashes` للسكريبتات.

- ماذا عن Vite؟
  - يُنصح بالاعتماد عليه بدل CDN في الإنتاج لسهولة ضبط `CSP` وتقليل المخاطر.
