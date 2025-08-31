<?php
// تحديد المسار الصحيح
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// تحميل Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== فحص صحة النظام السريع ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

$issues = [];
$warnings = [];

try {
    // 1. فحص قاعدة البيانات
    echo "🔍 فحص قاعدة البيانات... ";
    try {
        DB::connection()->getPdo();
        echo "✅\n";
    } catch (Exception $e) {
        echo "❌\n";
        $issues[] = "قاعدة البيانات غير متصلة: " . $e->getMessage();
    }
    
    // 2. فحص الجلسات
    echo "🔍 فحص الجلسات... ";
    try {
        $activeSessions = DB::table('sessions')
            ->where('last_activity', '>', time() - config('session.lifetime') * 60)
            ->count();
        $expiredSessions = DB::table('sessions')
            ->where('last_activity', '<=', time() - config('session.lifetime') * 60)
            ->count();
            
        echo "✅ ($activeSessions نشطة, $expiredSessions منتهية)\n";
        
        if ($expiredSessions > 20) {
            $warnings[] = "عدد كبير من الجلسات المنتهية ($expiredSessions) - يُنصح بالتنظيف";
        }
    } catch (Exception $e) {
        echo "❌\n";
        $issues[] = "خطأ في قراءة الجلسات: " . $e->getMessage();
    }
    
    // 3. فحص JWT
    echo "🔍 فحص JWT... ";
    $jwtSecret = config('jwt.secret');
    $jwtTtl = config('jwt.ttl');
    
    if (strlen($jwtSecret) > 10 && $jwtTtl > 0) {
        echo "✅ (TTL: {$jwtTtl}m)\n";
    } else {
        echo "❌\n";
        $issues[] = "إعدادات JWT غير صحيحة";
    }
    
    // 4. فحص ملفات السجل
    echo "🔍 فحص ملفات السجل... ";
    $logPath = storage_path('logs/laravel.log');
    if (file_exists($logPath)) {
        $logSize = filesize($logPath);
        $todayErrors = 0;
        
        if ($logSize < 10 * 1024 * 1024) { // أقل من 10MB
            $logContent = file_get_contents($logPath);
            $todayErrors = substr_count($logContent, date('Y-m-d'));
        }
        
        echo "✅ (" . formatBytes($logSize) . ", $todayErrors أخطاء اليوم)\n";
        
        if ($logSize > 50 * 1024 * 1024) { // أكبر من 50MB
            $warnings[] = "ملف السجل كبير (" . formatBytes($logSize) . ") - يُنصح بالتنظيف";
        }
        
        if ($todayErrors > 10) {
            $warnings[] = "عدد كبير من الأخطاء اليوم ($todayErrors)";
        }
    } else {
        echo "⚠️ (غير موجود)\n";
    }
    
    // 5. فحص مساحة التخزين
    echo "🔍 فحص مساحة التخزين... ";
    if (function_exists('disk_free_space')) {
        $freeBytes = disk_free_space(storage_path());
        $freeGB = $freeBytes / (1024 * 1024 * 1024);
        
        if ($freeGB > 1) {
            echo "✅ (" . formatBytes($freeBytes) . " متاحة)\n";
        } else {
            echo "⚠️ (" . formatBytes($freeBytes) . " متاحة)\n";
            $warnings[] = "مساحة التخزين منخفضة";
        }
    } else {
        echo "⚠️ (غير متاح)\n";
    }
    
    // 6. فحص الجداول الأساسية
    echo "🔍 فحص الجداول الأساسية... ";
    $requiredTables = ['users', 'sessions', 'currencies', 'accounts'];
    $missingTables = [];
    
    foreach ($requiredTables as $table) {
        try {
            DB::table($table)->limit(1)->get();
        } catch (Exception $e) {
            $missingTables[] = $table;
        }
    }
    
    if (empty($missingTables)) {
        echo "✅\n";
    } else {
        echo "❌\n";
        $issues[] = "جداول مفقودة: " . implode(', ', $missingTables);
    }
    
    // 7. فحص الأذونات
    echo "🔍 فحص أذونات الملفات... ";
    $paths = [
        storage_path(),
        storage_path('logs'),
        storage_path('framework/sessions'),
        storage_path('framework/cache')
    ];
    
    $permissionIssues = [];
    foreach ($paths as $path) {
        if (!is_writable($path)) {
            $permissionIssues[] = basename($path);
        }
    }
    
    if (empty($permissionIssues)) {
        echo "✅\n";
    } else {
        echo "⚠️\n";
        $warnings[] = "مجلدات غير قابلة للكتابة: " . implode(', ', $permissionIssues);
    }
    
} catch (Exception $e) {
    $issues[] = "خطأ عام في الفحص: " . $e->getMessage();
}

// النتائج
echo "\n" . str_repeat("=", 50) . "\n";

if (empty($issues) && empty($warnings)) {
    echo "🎉 النظام يعمل بشكل ممتاز!\n";
    echo "✅ جميع الفحوصات نجحت\n";
} else {
    if (!empty($issues)) {
        echo "❌ مشاكل تحتاج حل فوري:\n";
        foreach ($issues as $issue) {
            echo "   • $issue\n";
        }
        echo "\n";
    }
    
    if (!empty($warnings)) {
        echo "⚠️ تحذيرات (يُنصح بالمراجعة):\n";
        foreach ($warnings as $warning) {
            echo "   • $warning\n";
        }
        echo "\n";
    }
}

echo "💡 للفحص التفصيلي: php tools/system/system_status.php\n";
echo "🧹 لتنظيف الجلسات: php tools/sessions/cleanup_sessions.php\n";
echo "🔧 لاختبار JWT: php tools/jwt/jwt_test.php\n";

echo "\n" . str_repeat("=", 50) . "\n";

// دالة مساعدة لتنسيق الأحجام
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}