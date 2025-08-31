# 1️⃣ Single Responsibility Principle (SRP) - مبدأ المسؤولية الواحدة

## 🎯 تعريف المبدأ

**"كل كلاس يجب أن يكون له سبب واحد فقط للتغيير"**

هذا يعني أن كل كلاس يجب أن يكون مسؤولاً عن شيء واحد فقط، وأن يكون لديه سبب واحد فقط للتعديل.

---

## 🔍 تحليل الوضع الحالي في مشروع XAU

### ❌ المشاكل الموجودة:

#### 1. AuthController يقوم بمسؤوليات متعددة:
```php
class AuthController extends Controller
{
    // مسؤولية 1: المصادقة
    public function login() { }
    public function logout() { }
    public function refresh() { }
    public function me() { }
    
    // مسؤولية 2: إدارة الرموز الشخصية
    public function createToken() { }
    public function tokens() { }
    public function deleteToken() { }
}
```

**المشاكل:**
- خلط بين منطق المصادقة وإدارة الرموز
- صعوبة في الصيانة والاختبار
- انتهاك مبدأ SRP

---

## 🏗️ الحل المطبق - فصل المسؤوليات

### 1. فصل Controllers

#### ✅ AuthController الجديد (مصادقة فقط):
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\AuthService;
use Illuminate\Http\Request;

class AuthController extends Controller
{
    private AuthService $authService;

    public function __construct(AuthService $authService)
    {
        $this->authService = $authService;
    }

    /**
     * تسجيل الدخول
     */
    public function login(Request $request)
    {
        $request->validate([
            'username' => 'required|string',
            'password' => 'required|string',
        ]);

        $result = $this->authService->authenticate($request->only('username', 'password'));

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        return response()->json(['token' => $result['token']]);
    }

    /**
     * تسجيل الخروج
     */
    public function logout()
    {
        $this->authService->logout();
        return response()->json(['message' => 'تم تسجيل الخروج']);
    }

    /**
     * تجديد الرمز
     */
    public function refresh()
    {
        $result = $this->authService->refresh();
        
        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 401);
        }

        return response()->json(['token' => $result['token']]);
    }

    /**
     * معلومات المستخدم الحالي
     */
    public function me()
    {
        $user = $this->authService->getCurrentUser();
        
        return response()->json([
            'UserID'   => $user->UserID,
            'FullName' => $user->FullName,
            'UserName' => $user->UserName ?? null,
            'Email'    => $user->Email ?? null,
            'GroupID'  => $user->GroupID ?? null,
        ]);
    }
}
```

#### ✅ PersonalAccessTokenController الجديد (إدارة رموز فقط):
```php
<?php

namespace App\Http\Controllers\Api;

use App\Http\Controllers\Controller;
use App\Services\Auth\TokenService;
use Illuminate\Http\Request;

class PersonalAccessTokenController extends Controller
{
    private TokenService $tokenService;

    public function __construct(TokenService $tokenService)
    {
        $this->tokenService = $tokenService;
    }

    /**
     * إنشاء رمز وصول شخصي جديد
     */
    public function store(Request $request)
    {
        $request->validate([
            'name' => 'required|string|max:255',
            'abilities' => 'array',
            'expires_at' => 'nullable|date|after:now'
        ]);

        $result = $this->tokenService->createToken(
            auth()->user()->UserID,
            $request->name,
            $request->abilities ?? [],
            $request->expires_at
        );

        return response()->json([
            'token' => $result['plainTextToken'],
            'name' => $request->name,
            'expires_at' => $request->expires_at
        ]);
    }

    /**
     * عرض جميع الرموز الشخصية للمستخدم
     */
    public function index()
    {
        $tokens = $this->tokenService->getUserTokens(auth()->user()->UserID);
        return response()->json($tokens);
    }

    /**
     * حذف رمز شخصي
     */
    public function destroy($id)
    {
        $result = $this->tokenService->deleteToken(auth()->user()->UserID, $id);

        if (!$result['success']) {
            return response()->json(['message' => $result['message']], 404);
        }

        return response()->json(['message' => 'تم حذف الرمز بنجاح']);
    }
}
```

### 2. إنشاء Service Classes

#### ✅ AuthService (منطق المصادقة):
```php
<?php

namespace App\Services\Auth;

use App\Models\User;
use Illuminate\Support\Facades\Hash;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenExpiredException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\TokenInvalidException;
use PHPOpenSourceSaver\JWTAuth\Exceptions\JWTException;

class AuthService
{
    /**
     * مصادقة المستخدم
     */
    public function authenticate(array $credentials): array
    {
        $user = User::where('UserName', $credentials['username'])->first();

        if (!$user) {
            return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
        }

        if (!Hash::check($credentials['password'], $user->PasswordHash)) {
            return ['success' => false, 'message' => 'بيانات الدخول غير صحيحة'];
        }

        if (!$user->IsActive) {
            return ['success' => false, 'message' => 'المستخدم غير فعّال'];
        }

        $token = JWTAuth::fromUser($user, [
            'uid' => $user->UserID,
            'username' => $user->UserName,
        ]);

        return ['success' => true, 'token' => $token];
    }

    /**
     * تسجيل الخروج
     */
    public function logout(): void
    {
        try {
            JWTAuth::invalidate(JWTAuth::getToken());
        } catch (JWTException $e) {
            // Token already invalid or not found
        }
    }

    /**
     * تجديد الرمز
     */
    public function refresh(): array
    {
        try {
            $newToken = JWTAuth::refresh();
            return ['success' => true, 'token' => $newToken];
        } catch (TokenExpiredException $e) {
            return ['success' => false, 'message' => 'انتهت صلاحية الرمز ولا يمكن تجديده'];
        } catch (TokenInvalidException $e) {
            return ['success' => false, 'message' => 'الرمز غير صالح'];
        } catch (JWTException $e) {
            return ['success' => false, 'message' => 'خطأ في تجديد الرمز'];
        }
    }

    /**
     * الحصول على المستخدم الحالي
     */
    public function getCurrentUser(): ?User
    {
        try {
            return JWTAuth::user();
        } catch (JWTException $e) {
            return null;
        }
    }

    /**
     * التحقق من صحة الرمز
     */
    public function validateToken(string $token): array
    {
        try {
            $user = JWTAuth::setToken($token)->authenticate();
            return ['valid' => true, 'user' => $user];
        } catch (TokenExpiredException $e) {
            return ['valid' => false, 'error' => 'token_expired'];
        } catch (TokenInvalidException $e) {
            return ['valid' => false, 'error' => 'token_invalid'];
        } catch (JWTException $e) {
            return ['valid' => false, 'error' => 'token_error'];
        }
    }
}
```

#### ✅ TokenService (إدارة الرموز الشخصية):
```php
<?php

namespace App\Services\Auth;

use App\Models\PersonalAccessToken;
use Illuminate\Support\Collection;

class TokenService
{
    /**
     * إنشاء رمز وصول شخصي جديد
     */
    public function createToken(int $userId, string $name, array $abilities = [], ?string $expiresAt = null): array
    {
        return PersonalAccessToken::createToken($userId, $name, $abilities, $expiresAt);
    }

    /**
     * الحصول على جميع رموز المستخدم
     */
    public function getUserTokens(int $userId): Collection
    {
        return PersonalAccessToken::where('user_id', $userId)
            ->select('id', 'name', 'abilities', 'last_used_at', 'expires_at', 'created_at')
            ->orderBy('created_at', 'desc')
            ->get();
    }

    /**
     * حذف رمز شخصي
     */
    public function deleteToken(int $userId, int $tokenId): array
    {
        $token = PersonalAccessToken::where('user_id', $userId)
            ->where('id', $tokenId)
            ->first();

        if (!$token) {
            return ['success' => false, 'message' => 'الرمز غير موجود'];
        }

        $token->delete();
        return ['success' => true];
    }

    /**
     * التحقق من صحة الرمز الشخصي
     */
    public function validateToken(string $plainTextToken): array
    {
        $token = PersonalAccessToken::findValidToken($plainTextToken);

        if (!$token) {
            return ['valid' => false, 'error' => 'token_not_found'];
        }

        $token->updateLastUsed();
        return ['valid' => true, 'token' => $token, 'user' => $token->user];
    }

    /**
     * تنظيف الرموز المنتهية الصلاحية
     */
    public function cleanExpiredTokens(): int
    {
        return PersonalAccessToken::where('expires_at', '<', now())->delete();
    }

    /**
     * تنظيف الرموز غير المستخدمة لفترة طويلة
     */
    public function cleanUnusedTokens(int $monthsOld = 6): int
    {
        return PersonalAccessToken::where('last_used_at', '<', now()->subMonths($monthsOld))
            ->orWhereNull('last_used_at')
            ->where('created_at', '<', now()->subMonths($monthsOld))
            ->delete();
    }

    /**
     * إحصائيات الرموز
     */
    public function getTokenStats(): array
    {
        $total = PersonalAccessToken::count();
        $active = PersonalAccessToken::where(function ($query) {
            $query->whereNull('expires_at')
                  ->orWhere('expires_at', '>', now());
        })->count();
        $expired = $total - $active;
        $recentlyUsed = PersonalAccessToken::where('last_used_at', '>', now()->subDays(7))->count();

        return [
            'total' => $total,
            'active' => $active,
            'expired' => $expired,
            'recently_used' => $recentlyUsed
        ];
    }
}
```

### 3. فصل المسؤوليات في Models

#### ✅ User Model المحسن (بيانات أساسية فقط):
```php
<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Model;
use Illuminate\Foundation\Auth\User as Authenticatable;
use PHPOpenSourceSaver\JWTAuth\Contracts\JWTSubject;

class User extends Authenticatable implements JWTSubject
{
    protected $table = 'users';
    protected $primaryKey = 'UserID';
    public $timestamps = false;

    protected $fillable = [
        'UserName',
        'FullName', 
        'Email',
        'PasswordHash',
        'GroupID',
        'IsActive'
    ];

    protected $hidden = [
        'PasswordHash'
    ];

    protected $casts = [
        'IsActive' => 'boolean',
        'UserID' => 'integer',
        'GroupID' => 'integer'
    ];

    // JWT Methods
    public function getJWTIdentifier()
    {
        return $this->getKey();
    }

    public function getJWTCustomClaims()
    {
        return [
            'uid' => $this->UserID,
            'username' => $this->UserName,
        ];
    }

    // Relationships
    public function personalAccessTokens()
    {
        return $this->hasMany(PersonalAccessToken::class, 'user_id', 'UserID');
    }

    public function group()
    {
        return $this->belongsTo(Group::class, 'GroupID', 'GroupID');
    }
}
```

#### ✅ إنشاء Service Classes إضافية:

##### UserProfileService (إدارة الملف الشخصي):
```php
<?php

namespace App\Services\User;

use App\Models\User;
use Illuminate\Support\Facades\Hash;

class UserProfileService
{
    /**
     * تحديث الملف الشخصي
     */
    public function updateProfile(User $user, array $data): array
    {
        $allowedFields = ['FullName', 'Email'];
        $updateData = array_intersect_key($data, array_flip($allowedFields));

        if (empty($updateData)) {
            return ['success' => false, 'message' => 'لا توجد بيانات للتحديث'];
        }

        $user->update($updateData);
        
        return ['success' => true, 'user' => $user->fresh()];
    }

    /**
     * تغيير كلمة المرور
     */
    public function changePassword(User $user, string $currentPassword, string $newPassword): array
    {
        if (!Hash::check($currentPassword, $user->PasswordHash)) {
            return ['success' => false, 'message' => 'كلمة المرور الحالية غير صحيحة'];
        }

        $user->update(['PasswordHash' => Hash::make($newPassword)]);
        
        return ['success' => true, 'message' => 'تم تغيير كلمة المرور بنجاح'];
    }

    /**
     * الحصول على بيانات الملف الشخصي
     */
    public function getProfileData(User $user): array
    {
        return [
            'UserID' => $user->UserID,
            'UserName' => $user->UserName,
            'FullName' => $user->FullName,
            'Email' => $user->Email,
            'GroupID' => $user->GroupID,
            'IsActive' => $user->IsActive,
            'created_at' => $user->created_at,
            'updated_at' => $user->updated_at,
        ];
    }
}
```

##### UserPermissionService (إدارة الصلاحيات):
```php
<?php

namespace App\Services\User;

use App\Models\User;
use App\Models\Permission;
use App\Models\Group;

class UserPermissionService
{
    /**
     * فحص صلاحية المستخدم
     */
    public function hasPermission(User $user, string $permission): bool
    {
        // فحص صلاحيات المجموعة
        if ($user->group) {
            return $user->group->permissions()->where('name', $permission)->exists();
        }

        return false;
    }

    /**
     * الحصول على جميع صلاحيات المستخدم
     */
    public function getUserPermissions(User $user): array
    {
        if (!$user->group) {
            return [];
        }

        return $user->group->permissions()
            ->pluck('name')
            ->toArray();
    }

    /**
     * فحص صلاحيات متعددة
     */
    public function hasAnyPermission(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if ($this->hasPermission($user, $permission)) {
                return true;
            }
        }

        return false;
    }

    /**
     * فحص جميع الصلاحيات
     */
    public function hasAllPermissions(User $user, array $permissions): bool
    {
        foreach ($permissions as $permission) {
            if (!$this->hasPermission($user, $permission)) {
                return false;
            }
        }

        return true;
    }

    /**
     * فحص إذا كان المستخدم مدير
     */
    public function isAdmin(User $user): bool
    {
        return $this->hasPermission($user, 'admin.all');
    }
}
```

---

## 📁 هيكل الملفات الجديد

```
app/
├── Http/
│   └── Controllers/
│       └── Api/
│           ├── AuthController.php                    # مصادقة فقط
│           └── PersonalAccessTokenController.php     # إدارة رموز فقط
├── Services/                                         # خدمات الأعمال
│   ├── Auth/
│   │   ├── AuthService.php                          # منطق المصادقة
│   │   └── TokenService.php                         # إدارة الرموز
│   └── User/
│       ├── UserProfileService.php                   # إدارة الملف الشخصي
│       └── UserPermissionService.php                # إدارة الصلاحيات
└── Models/
    ├── User.php                                      # بيانات أساسية فقط
    └── PersonalAccessToken.php                      # بيانات الرموز فقط
```

---

## 🔄 تحديث Routes

```php
<?php
// routes/api.php

use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PersonalAccessTokenController;

// Authentication routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:30,1');

Route::middleware('jwt.auth')->group(function () {
    // Auth endpoints
    Route::get('/me', [AuthController::class, 'me'])->middleware('throttle:60,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:30,1');

    // Personal Access Token endpoints
    Route::prefix('tokens')->group(function () {
        Route::post('/', [PersonalAccessTokenController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/', [PersonalAccessTokenController::class, 'index'])->middleware('throttle:60,1');
        Route::delete('/{id}', [PersonalAccessTokenController::class, 'destroy'])->middleware('throttle:30,1');
    });
});
```

---

## 🧪 اختبار التطبيق

### Unit Tests للخدمات:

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

    public function test_authenticate_with_inactive_user()
    {
        $user = User::factory()->create([
            'UserName' => 'testuser',
            'PasswordHash' => bcrypt('password123'),
            'IsActive' => false
        ]);

        $result = $this->authService->authenticate([
            'username' => 'testuser',
            'password' => 'password123'
        ]);

        $this->assertFalse($result['success']);
        $this->assertEquals('المستخدم غير فعّال', $result['message']);
    }
}
```

---

## ✅ فوائد تطبيق SRP

### 1. وضوح المسؤوليات
- كل كلاس له غرض واحد واضح
- سهولة فهم الكود وصيانته

### 2. سهولة الاختبار
- اختبار كل مكون بشكل منفصل
- Mock dependencies بسهولة

### 3. إعادة الاستخدام
- الخدمات قابلة للاستخدام في أماكن مختلفة
- تقليل تكرار الكود

### 4. سهولة التطوير
- فرق متعددة يمكنها العمل على مكونات مختلفة
- تقليل التضارب في الكود

### 5. المرونة في التغيير
- تغيير جزء لا يؤثر على الأجزاء الأخرى
- إضافة ميزات جديدة بسهولة

---

## 🚀 الخطوات التالية

1. ✅ **تم**: فصل AuthController إلى controllers متخصصة
2. ✅ **تم**: إنشاء Service classes للمنطق
3. ✅ **تم**: فصل المسؤوليات في Models

### المرحلة التالية: OCP (Open/Closed Principle)
- إنشاء واجهات للخدمات القابلة للتوسيع
- تطبيق Strategy Pattern للمدفوعات
- نظام التقارير القابل للتوسيع

---

**تاريخ التطبيق:** 30 أغسطس 2025  
**الحالة:** مكتمل ✅  
**المرحلة التالية:** OCP - Open/Closed Principle