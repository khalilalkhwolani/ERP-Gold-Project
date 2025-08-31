# 🧪 دليل اختبار SRP - Single Responsibility Principle

## 📋 نظرة عامة

هذا الدليل يوضح كيفية اختبار التطبيق بعد تطبيق مبدأ SRP وفصل المسؤوليات.

---

## 🔧 اختبار API Endpoints

### 1. اختبار تسجيل الدخول

```bash
# تسجيل الدخول
curl -X POST http://localhost/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "password123"
  }'
```

**النتيجة المتوقعة:**
```json
{
    "token": "eyJ0eXAiOiJKV1QiLCJhbGciOiJIUzI1NiJ9..."
}
```

### 2. اختبار معلومات المستخدم

```bash
# الحصول على معلومات المستخدم
curl -X GET http://localhost/api/me \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "UserID": 1,
    "FullName": "المدير العام",
    "UserName": "admin",
    "Email": "admin@example.com",
    "GroupID": 1
}
```

### 3. اختبار إنشاء رمز شخصي

```bash
# إنشاء رمز وصول شخصي
curl -X POST http://localhost/api/tokens \
  -H "Authorization: Bearer YOUR_JWT_TOKEN" \
  -H "Content-Type: application/json" \
  -d '{
    "name": "Test Token",
    "abilities": ["read:transactions"],
    "expires_at": "2025-12-31T23:59:59Z"
  }'
```

**النتيجة المتوقعة:**
```json
{
    "token": "1|abcdef123456789...",
    "name": "Test Token",
    "expires_at": "2025-12-31T23:59:59Z"
}
```

### 4. اختبار عرض الرموز

```bash
# عرض جميع الرموز الشخصية
curl -X GET http://localhost/api/tokens \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### 5. اختبار إحصائيات الرموز

```bash
# إحصائيات الرموز
curl -X GET http://localhost/api/tokens/stats \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

---

## 🧪 اختبار الخدمات (Services)

### اختبار AuthService

```php
<?php
// في Laravel Tinker: php artisan tinker

use App\Services\Auth\AuthService;

$authService = new AuthService();

// اختبار المصادقة
$result = $authService->authenticate([
    'username' => 'admin',
    'password' => 'password123'
]);

dd($result);
// النتيجة المتوقعة: ['success' => true, 'token' => '...']
```

### اختبار TokenService

```php
<?php
// في Laravel Tinker

use App\Services\Auth\TokenService;

$tokenService = new TokenService();

// إنشاء رمز جديد
$result = $tokenService->createToken(1, 'Test Token', ['read:transactions']);
dd($result);

// عرض رموز المستخدم
$tokens = $tokenService->getUserTokens(1);
dd($tokens);

// إحصائيات الرموز
$stats = $tokenService->getTokenStats();
dd($stats);
```

### اختبار UserProfileService

```php
<?php
// في Laravel Tinker

use App\Services\User\UserProfileService;
use App\Models\User;

$profileService = new UserProfileService();
$user = User::find(1);

// تحديث الملف الشخصي
$result = $profileService->updateProfile($user, [
    'FullName' => 'اسم جديد',
    'Email' => 'new@example.com'
]);
dd($result);

// الحصول على بيانات الملف الشخصي
$profileData = $profileService->getProfileData($user);
dd($profileData);
```

### اختبار UserPermissionService

```php
<?php
// في Laravel Tinker

use App\Services\User\UserPermissionService;
use App\Models\User;

$permissionService = new UserPermissionService();
$user = User::find(1);

// فحص صلاحية
$hasPermission = $permissionService->hasPermission($user, 'admin.all');
dd($hasPermission);

// الحصول على جميع الصلاحيات
$permissions = $permissionService->getUserPermissions($user);
dd($permissions);

// فحص إذا كان مدير
$isAdmin = $permissionService->isAdmin($user);
dd($isAdmin);

// الأقسام المتاحة
$sections = $permissionService->getAvailableSections($user);
dd($sections);
```

---

## 📊 فحص فصل المسؤوليات

### ✅ تحقق من فصل Controllers

```bash
# فحص AuthController - يجب أن يحتوي على مصادقة فقط
grep -n "function" app/Http/Controllers/Api/AuthController.php

# فحص PersonalAccessTokenController - يجب أن يحتوي على إدارة رموز فقط
grep -n "function" app/Http/Controllers/Api/PersonalAccessTokenController.php
```

### ✅ تحقق من Services

```bash
# فحص AuthService
grep -n "function" app/Services/Auth/AuthService.php

# فحص TokenService
grep -n "function" app/Services/Auth/TokenService.php

# فحص UserProfileService
grep -n "function" app/Services/User/UserProfileService.php

# فحص UserPermissionService
grep -n "function" app/Services/User/UserPermissionService.php
```

---

## 🔍 اختبار الأخطاء

### 1. اختبار بيانات دخول خاطئة

```bash
curl -X POST http://localhost/api/login \
  -H "Content-Type: application/json" \
  -d '{
    "username": "admin",
    "password": "wrongpassword"
  }'
```

**النتيجة المتوقعة:**
```json
{
    "message": "بيانات الدخول غير صحيحة"
}
```

### 2. اختبار رمز غير صالح

```bash
curl -X GET http://localhost/api/me \
  -H "Authorization: Bearer invalid_token"
```

**النتيجة المتوقعة:**
```json
{
    "message": "Unauthenticated"
}
```

### 3. اختبار حذف رمز غير موجود

```bash
curl -X DELETE http://localhost/api/tokens/999 \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

**النتيجة المتوقعة:**
```json
{
    "message": "الرمز غير موجود"
}
```

---

## 📈 مقاييس الأداء

### قياس زمن الاستجابة

```bash
# قياس زمن تسجيل الدخول
time curl -X POST http://localhost/api/login \
  -H "Content-Type: application/json" \
  -d '{"username": "admin", "password": "password123"}'

# قياس زمن الحصول على معلومات المستخدم
time curl -X GET http://localhost/api/me \
  -H "Authorization: Bearer YOUR_JWT_TOKEN"
```

### مراقبة استخدام الذاكرة

```php
<?php
// في Laravel Tinker

// قبل استخدام الخدمة
$memoryBefore = memory_get_usage();

// استخدام الخدمة
$authService = new App\Services\Auth\AuthService();
$result = $authService->authenticate(['username' => 'admin', 'password' => 'password123']);

// بعد استخدام الخدمة
$memoryAfter = memory_get_usage();

echo "Memory used: " . ($memoryAfter - $memoryBefore) . " bytes\n";
```

---

## 🧪 Unit Tests

### إنشاء اختبارات للخدمات

```php
<?php
// tests/Unit/Services/AuthServiceTest.php

namespace Tests\Unit\Services;

use Tests\TestCase;
use App\Services\Auth\AuthService;
use App\Models\User;
use Illuminate\Foundation\Testing\RefreshDatabase;

class AuthServiceTest extends TestCase
{
    use RefreshDatabase;

    private AuthService $authService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->authService = new AuthService();
    }

    public function test_authenticate_with_valid_credentials()
    {
        $user = User::factory()->create([
            'UserName' => 'testuser',
            'PasswordHash' => bcrypt('password123'),
            'IsActive' => true
        ]);

        $result = $this->authService->authenticate([
            'username' => 'testuser',
            'password' => 'password123'
        ]);

        $this->assertTrue($result['success']);
        $this->assertArrayHasKey('token', $result);
    }

    public function test_authenticate_with_invalid_credentials()
    {
        $user = User::factory()->create([
            'UserName' => 'testuser',
            'PasswordHash' => bcrypt('password123'),
            'IsActive' => true
        ]);

        $result = $this->authService->authenticate([
            'username' => 'testuser',
            'password' => 'wrongpassword'
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('بيانات الدخول غير صحيحة', $result['message']);
    }
}
```

### تشغيل الاختبارات

```bash
# تشغيل جميع الاختبارات
php artisan test

# تشغيل اختبارات محددة
php artisan test --filter=AuthServiceTest

# تشغيل اختبارات مع تفاصيل
php artisan test --verbose
```

---

## ✅ قائمة التحقق من SRP

### Controllers
- [ ] AuthController يحتوي على مصادقة فقط (4 methods)
- [ ] PersonalAccessTokenController يحتوي على إدارة رموز فقط (4 methods)
- [ ] لا يوجد منطق أعمال في Controllers
- [ ] Controllers تستخدم Services فقط

### Services
- [ ] AuthService يحتوي على منطق المصادقة فقط
- [ ] TokenService يحتوي على إدارة الرموز فقط
- [ ] UserProfileService يحتوي على إدارة الملف الشخصي فقط
- [ ] UserPermissionService يحتوي على إدارة الصلاحيات فقط

### Models
- [ ] User Model يحتوي على بيانات أساسية فقط
- [ ] PersonalAccessToken Model يحتوي على بيانات الرموز فقط
- [ ] لا يوجد منطق أعمال معقد في Models

### Routes
- [ ] Routes منظمة حسب الوظيفة
- [ ] فصل routes المصادقة عن routes الرموز
- [ ] Rate limiting مطبق بشكل صحيح

---

## 🚀 النتائج المتوقعة

بعد تطبيق SRP بنجاح، يجب أن تحصل على:

### 1. وضوح في الكود
- كل كلاس له غرض واحد واضح
- سهولة فهم وصيانة الكود

### 2. سهولة الاختبار
- اختبار كل مكون بشكل منفصل
- إمكانية Mock dependencies

### 3. إعادة الاستخدام
- الخدمات قابلة للاستخدام في أماكن مختلفة
- تقليل تكرار الكود

### 4. المرونة
- تغيير جزء لا يؤثر على الأجزاء الأخرى
- إضافة ميزات جديدة بسهولة

---

**تاريخ الإنشاء:** 30 أغسطس 2025  
**الحالة:** جاهز للاختبار ✅  
**المرحلة التالية:** OCP - Open/Closed Principle