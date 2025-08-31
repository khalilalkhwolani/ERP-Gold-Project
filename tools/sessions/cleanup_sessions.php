<?php
// تحديد المسار الصحيح
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// تحميل Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تنظيف الجلسات المنتهية ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // حساب وقت انتهاء الصلاحية
    $expiredTime = time() - config('session.lifetime') * 60;
    
    // عد الجلسات المنتهية قبل الحذف
    $expiredCount = DB::table('sessions')
        ->where('last_activity', '<=', $expiredTime)
        ->count();
    
    echo "🔍 فحص الجلسات:\n";
    echo "   الجلسات المنتهية: $expiredCount\n";
    
    if ($expiredCount > 0) {
        // حذف الجلسات المنتهية من قاعدة البيانات
        $deleted = DB::table('sessions')
            ->where('last_activity', '<=', $expiredTime)
            ->delete();
        
        echo "   ✓ تم حذف $deleted جلسة من قاعدة البيانات\n";
        
        // تنظيف ملفات الجلسة
        $sessionPath = storage_path('framework/sessions');
        if (is_dir($sessionPath)) {
            $files = glob($sessionPath . '/*');
            $deletedFiles = 0;
            
            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $expiredTime) {
                    if (unlink($file)) {
                        $deletedFiles++;
                    }
                }
            }
            
            echo "   ✓ تم حذف $deletedFiles ملف جلسة\n";
        }
        
        // إحصائيات بعد التنظيف
        $remainingSessions = DB::table('sessions')->count();
        echo "\n📊 بعد التنظيف:\n";
        echo "   الجلسات المتبقية: $remainingSessions\n";
        
    } else {
        echo "   ✓ لا توجد جلسات منتهية للحذف\n";
    }
    
    // تنظيف جدول JWT blacklist (إذا كان موجود)
    try {
        $expiredTokens = DB::table('jwt_blacklist')
            ->where('expires_at', '<', now())
            ->count();
            
        if ($expiredTokens > 0) {
            $deletedTokens = DB::table('jwt_blacklist')
                ->where('expires_at', '<', now())
                ->delete();
            echo "   ✓ تم حذف $deletedTokens token منتهي من JWT blacklist\n";
        }
    } catch (Exception $e) {
        // جدول JWT blacklist غير موجود
    }
    
    echo "\n💡 معلومات:\n";
    echo "   - مدة صلاحية الجلسة: " . config('session.lifetime') . " دقيقة\n";
    echo "   - يُنصح بتشغيل هذا السكريبت دورياً\n";
    echo "   - يمكن إضافته لـ cron job للتشغيل التلقائي\n";
    
    echo "\n🔧 إضافة لـ cron:\n";
    echo "   # كل ساعة\n";
    echo "   0 * * * * php " . realpath(__FILE__) . "\n";
    
} catch (Exception $e) {
    echo "خطأ في تنظيف الجلسات: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ انتهى تنظيف الجلسات\n";