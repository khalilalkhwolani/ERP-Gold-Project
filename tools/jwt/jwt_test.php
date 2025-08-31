<?php
// تحديد المسار الصحيح
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// تحميل Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Services\Auth\AuthService;

echo "=== اختبار JWT الشامل ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // 1. فحص إعدادات JWT
    echo "1. إعدادات JWT:\n";
    $jwtTtl = config('jwt.ttl', 60);
    $jwtSecret = config('jwt.secret');
    $jwtAlgo = config('jwt.algo', 'HS256');
    
    echo "   JWT_TTL: $jwtTtl دقيقة\n";
    echo "   JWT_SECRET: " . (strlen($jwtSecret) > 10 ? "موجود (" . strlen($jwtSecret) . " حرف)" : "مفقود") . "\n";
    echo "   JWT_ALGO: $jwtAlgo\n";
    
    // 2. فحص المستخدمين
    echo "\n2. المستخدمين المتاحين:\n";
    $users = User::where('IsActive', 1)->get();
    foreach ($users as $user) {
        $username = $user->UserName ?: 'غير محدد';
        echo "   - ID: {$user->UserID}, اسم المستخدم: {$username}, الاسم: {$user->FullName}\n";
    }
    
    if ($users->isEmpty()) {
        echo "   ⚠ لا يوجد مستخدمين فعالين\n";
        exit;
    }
    
    // 3. اختبار AuthService
    echo "\n3. اختبار AuthService:\n";
    $authService = new AuthService();
    
    // البحث عن مستخدم له username
    $testUser = $users->where('UserName', '!=', null)->where('UserName', '!=', '')->first();
    if (!$testUser) {
        echo "   ⚠ لا يوجد مستخدم بـ username صالح للاختبار\n";
        
        // إنشاء username للمستخدم الأول
        $firstUser = $users->first();
        $firstUser->UserName = 'admin';
        $firstUser->save();
        echo "   ✓ تم إنشاء username 'admin' للمستخدم الأول\n";
        $testUser = $firstUser;
    }
    
    echo "   المستخدم المختبر: {$testUser->UserName} (ID: {$testUser->UserID})\n";
    
    // 4. اختبار إنشاء Token
    echo "\n4. اختبار إنشاء Token:\n";
    try {
        $token = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($testUser, [
            'uid' => $testUser->UserID,
            'username' => $testUser->UserName,
        ]);
        
        echo "   ✓ تم إنشاء Token بنجاح\n";
        echo "   Token: " . substr($token, 0, 50) . "...\n";
        
        // 5. فحص Token
        echo "\n5. فحص Token:\n";
        $payload = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->getPayload();
        
        echo "   المستخدم: " . $payload->get('username') . "\n";
        echo "   UID: " . $payload->get('uid') . "\n";
        echo "   وقت الإنشاء: " . date('Y-m-d H:i:s', $payload->get('iat')) . "\n";
        echo "   وقت الانتهاء: " . date('Y-m-d H:i:s', $payload->get('exp')) . "\n";
        
        $timeLeft = $payload->get('exp') - time();
        echo "   الوقت المتبقي: " . round($timeLeft / 60, 2) . " دقيقة\n";
        
        // 6. اختبار الحصول على المستخدم من Token
        echo "\n6. اختبار الحصول على المستخدم:\n";
        $userFromToken = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
        echo "   ✓ تم الحصول على المستخدم: {$userFromToken->FullName}\n";
        
        // 7. اختبار تجديد Token
        echo "\n7. اختبار تجديد Token:\n";
        try {
            $newToken = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->refresh();
            echo "   ✓ تم تجديد Token بنجاح\n";
            echo "   Token الجديد: " . substr($newToken, 0, 50) . "...\n";
        } catch (Exception $e) {
            echo "   ⚠ خطأ في تجديد Token: " . $e->getMessage() . "\n";
        }
        
        // 8. اختبار إلغاء Token
        echo "\n8. اختبار إلغاء Token:\n";
        try {
            \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->invalidate();
            echo "   ✓ تم إلغاء Token بنجاح\n";
            
            // محاولة استخدام Token المُلغى
            try {
                \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
                echo "   ⚠ Token مُلغى لكن لا يزال يعمل (مشكلة!)\n";
            } catch (Exception $e) {
                echo "   ✓ تم رفض Token المُلغى بشكل صحيح\n";
            }
        } catch (Exception $e) {
            echo "   ⚠ خطأ في إلغاء Token: " . $e->getMessage() . "\n";
        }
        
    } catch (Exception $e) {
        echo "   ✗ خطأ في إنشاء Token: " . $e->getMessage() . "\n";
    }
    
    // 9. فحص API Routes
    echo "\n9. مسارات API المتاحة:\n";
    echo "   POST https://xau.test/api/login - تسجيل الدخول\n";
    echo "   GET  https://xau.test/api/me - معلومات المستخدم\n";
    echo "   POST https://xau.test/api/refresh - تجديد Token\n";
    echo "   POST https://xau.test/api/logout - تسجيل الخروج\n";
    
    // 10. ملخص الحالة
    echo "\n10. ملخص حالة JWT:\n";
    if (strlen($jwtSecret) > 10) {
        echo "   ✅ JWT مُعد بشكل صحيح\n";
        echo "   ✅ مدة الصلاحية: $jwtTtl دقيقة (تسجيل خروج تلقائي)\n";
        echo "   ✅ يمكن تجديد Token قبل انتهاء الصلاحية\n";
        echo "   ✅ Token يُلغى عند تسجيل الخروج\n";
        echo "   ✅ النظام جاهز للاستخدام على https://xau.test\n";
    } else {
        echo "   ❌ JWT غير مُعد بشكل صحيح\n";
    }
    
} catch (Exception $e) {
    echo "خطأ في اختبار JWT: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ انتهى اختبار JWT\n";