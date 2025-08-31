# 🔐 دليل إدارة الرموز والأمان - نظام XAU

## 📋 جدول المحتويات

1. [نظرة عامة](#نظرة-عامة)
2. [أنواع الرموز](#أنواع-الرموز)
3. [JWT Tokens](#jwt-tokens)
4. [Personal Access Tokens](#personal-access-tokens)
5. [Session Management](#session-management)
6. [Rate Limiting](#rate-limiting)
7. [Audit Logging](#audit-logging)
8. [API Documentation](#api-documentation)
9. [إعدادات الأمان](#إعدادات-الأمان)
10. [أمثلة عملية](#أمثلة-عملية)
11. [استكشاف الأخطاء](#استكشاف-الأخطاء)

---

## 🎯 نظرة عامة

يحتوي نظام XAU على نظام إدارة رموز متقدم وآمن يدعم عدة أنواع من الرموز لضمان الأمان والمرونة في الاستخدام.

### المكونات الرئيسية:
- **JWT Tokens**: للمصادقة قصيرة المدى
- **Personal Access Tokens**: للتطبيقات والخدمات الخارجية
- **Session Management**: لإدارة جلسات المستخدمين
- **Rate Limiting**: للحماية من الهجمات
- **Audit Logging**: لتتبع العمليات الأمنية

---

## 🏷️ أنواع الرموز

### 1. JWT Tokens (JSON Web Tokens)
- **الغرض**: المصادقة السريعة للـ API
- **مدة الصلاحية**: 60 دقيقة (قابلة للتخصيص)
- **التجديد**: أسبوعين
- **الاستخدام**: تطبيقات الويب والموبايل

### 2. Personal Access Tokens
- **الغرض**: الوصول طويل المدى للخدمات الخارجية
- **مدة الصلاحية**: قابلة للتخصيص (أو بدون انتهاء)
- **الصلاحيات**: مخصصة لكل رمز
- **الاستخدام**: التكامل مع الأنظمة الخارجية

### 3. Session Tokens
- **الغرض**: إدارة جلسات المستخدمين في الويب
- **مدة الصلاحية**: 120 دقيقة
- **الأمان**: HTTPS Only, HTTP Only, Same-Site

---

## 🔑 JWT Tokens

### التكوين الأساسي

```php
// config/jwt.php
'ttl' => 60,                    // مدة الصلاحية بالدقائق
'refresh_ttl' => 20160,         // مدة التجديد بالدقائق (أسبوعين)
'algo' => 'HS256',              // خوارزمية التشفير
'blacklist_enabled' => true,    // تفعيل القائمة السوداء
```

### المتغيرات البيئية

```env
JWT_SECRET=your-secret-key
JWT_TTL=60
JWT_REFRESH_TTL=20160
JWT_ALGO=HS256
JWT_BLACKLIST_ENABLED=true
```

### Claims المطلوبة

```php
'required_claims' => [
    'iss',  // المُصدر
    'iat',  // وقت الإصدار
    'exp',  // وقت الانتهاء
    'nbf',  // صالح من
    'sub',  // الموضوع (User ID)
    'jti',  // معرف فريد للرمز
],
```

### استخدام JWT في الكود

```php
// إنشاء رمز
$token = JWTAuth::fromUser($user, [
    'uid'  => $user->UserID,
    'name' => $user->FullName,
]);

// التحقق من الرمز
$user = JWTAuth::user();

// إبطال الرمز
JWTAuth::invalidate(JWTAuth::getToken());

// تجديد الرمز
$newToken = JWTAuth::refresh();
```

---

## 🎫 Personal Access Tokens

### هيكل قاعدة البيانات

```sql
CREATE TABLE personal_access_tokens (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    user_id BIGINT NOT NULL,
    name VARCHAR(255) NOT NULL,
    token VARCHAR(64) UNIQUE NOT NULL,
    abilities TEXT NULL,
    last_used_at TIMESTAMP NULL,
    expires_at TIMESTAMP NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP,
    updated_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP ON UPDATE CURRENT_TIMESTAMP
);
```

### إنشاء رمز وصول شخصي

```php
use App\Models\PersonalAccessToken;

// إنشاء رمز جديد
$result = PersonalAccessToken::createToken(
    $userId,
    'Mobile App Token',
    ['read:transactions', 'write:payments'],
    now()->addMonths(6) // انتهاء بعد 6 أشهر
);

$plainTextToken = $result['plainTextToken'];
$tokenModel = $result['token'];
```

### التحقق من الرمز

```php
// البحث عن رمز صالح
$token = PersonalAccessToken::findValidToken($plainTextToken);

if ($token) {
    $token->updateLastUsed();
    $user = $token->user;
    
    // فحص الصلاحيات
    if ($token->can('read:transactions')) {
        // السماح بالوصول
    }
}
```

### إدارة الصلاحيات

```php
// صلاحيات مختلفة
$abilities = [
    '*',                    // جميع الصلاحيات
    'read:*',              // قراءة جميع البيانات
    'write:*',             // كتابة جميع البيانات
    'read:transactions',   // قراءة المعاملات فقط
    'write:payments',      // كتابة المدفوعات فقط
    'admin:users',         // إدارة المستخدمين
];
```

---

## 🖥️ Session Management

### التكوين

```php
// config/session.php
'driver' => 'database',           // تخزين في قاعدة البيانات
'lifetime' => 120,               // 120 دقيقة
'expire_on_close' => false,      // لا تنتهي عند إغلاق المتصفح
'encrypt' => false,              // تشفير البيانات
'secure' => true,                // HTTPS فقط
'http_only' => true,             // HTTP فقط (لا JavaScript)
'same_site' => 'lax',           // حماية CSRF
```

### المتغيرات البيئية

```env
SESSION_DRIVER=database
SESSION_LIFETIME=120
SESSION_ENCRYPT=false
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
```

### استخدام Sessions

```php
// تخزين البيانات
session(['user_preferences' => $data]);

// استرجاع البيانات
$preferences = session('user_preferences');

// حذف البيانات
session()->forget('user_preferences');

// تجديد معرف الجلسة
session()->regenerate();
```

---

## 🚦 Rate Limiting

### Middleware للحماية

```php
// app/Http/Middleware/ApiRateLimit.php
class ApiRateLimit
{
    public function handle($request, Closure $next, $maxAttempts = 5, $decayMinutes = 15)
    {
        $key = 'login_attempts:' . $request->ip() . ':' . $request->input('username');
        $attempts = Cache::get($key, 0);

        if ($attempts >= $maxAttempts) {
            return response()->json([
                'message' => 'تم تجاوز الحد المسموح من المحاولات',
                'retry_after' => $decayMinutes * 60
            ], 429);
        }

        // باقي المنطق...
    }
}
```

### تطبيق Rate Limiting

```php
// في routes/api.php
Route::post('/login', [AuthController::class, 'login'])
    ->middleware('throttle:5,1'); // 5 محاولات في الدقيقة

Route::middleware('jwt.auth')->group(function () {
    Route::get('/me', [AuthController::class, 'me'])
        ->middleware('throttle:60,1'); // 60 طلب في الدقيقة
});
```

### أنواع Rate Limiting

| النوع | الحد الأقصى | المدة | الاستخدام |
|-------|-------------|-------|-----------|
| Login | 5 محاولات | دقيقة واحدة | تسجيل الدخول |
| API General | 60 طلب | دقيقة واحدة | API عام |
| Token Creation | 10 طلبات | دقيقة واحدة | إنشاء رموز |
| Refresh | 30 طلب | دقيقة واحدة | تجديد الرموز |

---

## 📊 Audit Logging

### هيكل قاعدة البيانات

```sql
CREATE TABLE audit_logs (
    id BIGINT PRIMARY KEY AUTO_INCREMENT,
    action VARCHAR(32) NOT NULL,
    model VARCHAR(64) NOT NULL,
    model_id BIGINT NOT NULL,
    user_id BIGINT NULL,
    meta JSON NULL,
    created_at TIMESTAMP DEFAULT CURRENT_TIMESTAMP
);
```

### تسجيل العمليات

```php
use App\Models\AuditLog;

// تسجيل عملية إنشاء
AuditLog::create([
    'action' => 'created',
    'model' => 'transaction',
    'model_id' => $transaction->id,
    'user_id' => auth()->id(),
    'meta' => [
        'amount' => $transaction->amount,
        'currency' => $transaction->currency,
        'ip_address' => request()->ip(),
    ]
]);
```

### Observers للتسجيل التلقائي

```php
// app/Observers/TransactionObserver.php
class TransactionObserver
{
    public function created(Transaction $transaction)
    {
        AuditLog::create([
            'action' => 'created',
            'model' => 'transaction',
            'model_id' => $transaction->TransactionID,
            'user_id' => auth()->id(),
            'meta' => $transaction->toArray(),
        ]);
    }
}
```

---

## 📡 API Documentation

### Authentication Endpoints

#### تسجيل الدخول
```http
POST /api/login
Content-Type: application/json

{
    "username": "admin",
    "password": "password123"
}
```

**Response:**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

#### تسجيل الخروج
```http
POST /api/logout
Authorization: Bearer {token}
```

**Response:**
```json
{
    "message": "تم تسجيل الخروج"
}
```

#### تجديد الرمز
```http
POST /api/refresh
Authorization: Bearer {token}
```

**Response:**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

#### معلومات المستخدم
```http
GET /api/me
Authorization: Bearer {token}
```

**Response:**
```json
{
    "UserID": 1,
    "FullName": "المدير العام",
    "UserName": "admin",
    "Email": "admin@example.com",
    "GroupID": 1
}
```

### Personal Access Tokens Endpoints

#### إنشاء رمز شخصي
```http
POST /api/tokens
Authorization: Bearer {jwt-token}
Content-Type: application/json

{
    "name": "Mobile App Token",
    "abilities": ["read:transactions", "write:payments"],
    "expires_at": "2025-12-31T23:59:59Z"
}
```

**Response:**
```json
{
    "token": "1|abcdef123456789...",
    "name": "Mobile App Token",
    "expires_at": "2025-12-31T23:59:59Z"
}
```

#### عرض الرموز الشخصية
```http
GET /api/tokens
Authorization: Bearer {jwt-token}
```

**Response:**
```json
[
    {
        "id": 1,
        "name": "Mobile App Token",
        "abilities": ["read:transactions", "write:payments"],
        "last_used_at": "2025-08-30T10:30:00Z",
        "expires_at": "2025-12-31T23:59:59Z",
        "created_at": "2025-08-30T09:00:00Z"
    }
]
```

#### حذف رمز شخصي
```http
DELETE /api/tokens/{id}
Authorization: Bearer {jwt-token}
```

**Response:**
```json
{
    "message": "تم حذف الرمز بنجاح"
}
```

---

## 🛡️ إعدادات الأمان

### متغيرات البيئة الأمنية

```env
# JWT Settings
JWT_SECRET=your-very-long-secret-key-here
JWT_TTL=60
JWT_REFRESH_TTL=20160
JWT_ALGO=HS256
JWT_BLACKLIST_ENABLED=true

# Session Security
SESSION_SECURE_COOKIE=true
SESSION_HTTP_ONLY=true
SESSION_SAME_SITE=lax
SESSION_ENCRYPT=false

# HTTPS Settings
FORCE_HTTPS=true
APP_URL=https://xau.test

# Rate Limiting
CACHE_DRIVER=redis  # للأداء الأفضل
```

### Security Headers

```php
// app/Http/Middleware/SecurityHeaders.php
$response->headers->set('X-Frame-Options', 'SAMEORIGIN');
$response->headers->set('X-Content-Type-Options', 'nosniff');
$response->headers->set('Referrer-Policy', 'no-referrer-when-downgrade');
$response->headers->set('Strict-Transport-Security', 'max-age=15552000; includeSubDomains');
```

### Content Security Policy

```php
$csp = [
    "default-src 'self'",
    "script-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
    "style-src 'self' 'unsafe-inline' https://cdn.jsdelivr.net",
    "img-src 'self' data: blob: https:",
    "font-src 'self' data: https://fonts.gstatic.com",
    "connect-src 'self'",
    "frame-ancestors 'self'",
    'upgrade-insecure-requests',
];
```

---

## 💡 أمثلة عملية

### مثال 1: تطبيق موبايل

```javascript
// تسجيل الدخول والحصول على JWT
const loginResponse = await fetch('/api/login', {
    method: 'POST',
    headers: { 'Content-Type': 'application/json' },
    body: JSON.stringify({
        username: 'user@example.com',
        password: 'password123'
    })
});

const { token } = await loginResponse.json();

// استخدام الرمز في الطلبات
const userResponse = await fetch('/api/me', {
    headers: { 'Authorization': `Bearer ${token}` }
});
```

### مثال 2: خدمة خارجية

```php
// إنشاء رمز وصول شخصي للخدمة الخارجية
$result = PersonalAccessToken::createToken(
    $userId,
    'External Service Integration',
    ['read:transactions', 'read:accounts'],
    now()->addYear() // صالح لسنة واحدة
);

// استخدام الرمز
$token = $result['plainTextToken'];
```

```bash
# استخدام الرمز في cURL
curl -H "Authorization: Bearer 1|abcdef123456789..." \
     https://xau.test/api/transactions
```

### مثال 3: إدارة الرموز

```php
// عرض جميع رموز المستخدم
$tokens = PersonalAccessToken::where('user_id', $userId)
    ->where(function ($query) {
        $query->whereNull('expires_at')
              ->orWhere('expires_at', '>', now());
    })
    ->get();

// حذف الرموز المنتهية الصلاحية
PersonalAccessToken::where('expires_at', '<', now())->delete();

// حذف الرموز غير المستخدمة لفترة طويلة
PersonalAccessToken::where('last_used_at', '<', now()->subMonths(3))->delete();
```

---

## 🔧 استكشاف الأخطاء

### مشاكل شائعة وحلولها

#### 1. "Token has expired"
```php
// الحل: تجديد الرمز
try {
    $user = JWTAuth::user();
} catch (TokenExpiredException $e) {
    $newToken = JWTAuth::refresh();
    // استخدام الرمز الجديد
}
```

#### 2. "Token is blacklisted"
```php
// الحل: تسجيل دخول جديد
return response()->json([
    'message' => 'الرمز غير صالح، يرجى تسجيل الدخول مرة أخرى'
], 401);
```

#### 3. "Rate limit exceeded"
```php
// الحل: انتظار أو استخدام exponential backoff
$retryAfter = $response->headers->get('Retry-After');
sleep($retryAfter);
```

#### 4. "Personal access token not found"
```php
// التحقق من وجود الرمز وصلاحيته
$token = PersonalAccessToken::findValidToken($plainTextToken);
if (!$token) {
    return response()->json(['message' => 'رمز غير صالح'], 401);
}
```

### أوامر Artisan مفيدة

```bash
# تنظيف الرموز المنتهية الصلاحية
php artisan tinker
>>> PersonalAccessToken::where('expires_at', '<', now())->delete();

# عرض إحصائيات الرموز
>>> PersonalAccessToken::selectRaw('COUNT(*) as total, user_id')->groupBy('user_id')->get();

# تنظيف Blacklist
php artisan jwt:blacklist:clear

# إنشاء JWT secret جديد
php artisan jwt:secret
```

### مراقبة الأداء

```php
// إضافة logging للرموز
Log::info('Token created', [
    'user_id' => $userId,
    'token_name' => $name,
    'abilities' => $abilities,
    'expires_at' => $expiresAt,
]);

// مراقبة استخدام الرموز
Log::info('Token used', [
    'token_id' => $token->id,
    'user_id' => $token->user_id,
    'endpoint' => request()->path(),
    'ip' => request()->ip(),
]);
```

---

## 📈 أفضل الممارسات

### 1. إدارة الرموز
- ✅ استخدم JWT للمصادقة قصيرة المدى
- ✅ استخدم Personal Access Tokens للخدمات الخارجية
- ✅ حدد صلاحيات محددة لكل رمز
- ✅ راجع وامحو الرموز غير المستخدمة بانتظام

### 2. الأمان
- ✅ استخدم HTTPS دائماً في الإنتاج
- ✅ فعّل Rate Limiting لجميع endpoints الحساسة
- ✅ راجع Audit Logs بانتظام
- ✅ استخدم كلمات مرور قوية للـ JWT Secret

### 3. الأداء
- ✅ استخدم Redis للـ Cache في الإنتاج
- ✅ فعّل JWT Blacklist فقط عند الحاجة
- ✅ نظف الرموز المنتهية الصلاحية بانتظام
- ✅ استخدم Database Indexes المناسبة

### 4. المراقبة
- ✅ راقب محاولات تسجيل الدخول الفاشلة
- ✅ تتبع استخدام الرموز الشخصية
- ✅ راقب Rate Limiting violations
- ✅ فعّل تنبيهات للأنشطة المشبوهة

---

## 📞 الدعم والمساعدة

للحصول على المساعدة أو الإبلاغ عن مشاكل:

1. راجع هذا التوثيق أولاً
2. تحقق من ملفات الـ logs في `storage/logs/`
3. استخدم `php artisan tinker` لاختبار الكود
4. راجع إعدادات البيئة في `.env`

---

**آخر تحديث:** 30 أغسطس 2025  
**الإصدار:** 1.0  
**المطور:** فريق XAU