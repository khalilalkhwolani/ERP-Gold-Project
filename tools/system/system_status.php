<?php
// تحديد المسار الصحيح
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// تحميل Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تقرير حالة النظام ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 60) . "\n";

try {
    // 1. حالة قاعدة البيانات
    echo "1. حالة قاعدة البيانات:\n";
    try {
        DB::connection()->getPdo();
        echo "   ✓ الاتصال بقاعدة البيانات: نجح";
    } catch (Exception $e) {
        echo "   ✗ الاتصال بقاعدة البيانات: فشل - " . $e->getMessage();
        exit;
    }
    
    // 2. الجداول الأساسية
    echo "2. الجداول الأساسية:\n";
    $tables = [
        'users' => 'المستخدمين',
        'sessions' => 'الجلسات',
        'currencies' => 'العملات',
        'categories' => 'الفئات',
        'accounts' => 'الحسابات'
    ];
    
    foreach ($tables as $table => $name) {
        try {
            $count = DB::table($table)->count();
            echo "   ✓ $name: $count سجل\n";
        } catch (Exception $e) {
            echo "   ✗ $name: غير موجود\n";
        }
    }
    
    // 3. حالة الجلسات
    echo "\n3. حالة الجلسات:\n";
    try {
        $totalSessions = DB::table('sessions')->count();
        $activeSessions = DB::table('sessions')
            ->where('last_activity', '>', time() - config('session.lifetime') * 60)
            ->count();
        $expiredSessions = $totalSessions - $activeSessions;
        
        echo "   إجمالي الجلسات: $totalSessions\n";
        echo "   الجلسات النشطة: $activeSessions\n";
        echo "   الجلسات المنتهية: $expiredSessions\n";
    } catch (Exception $e) {
        echo "   ✗ خطأ في قراءة الجلسات: " . $e->getMessage() . "\n";
    }
    
    // 4. إعدادات الجلسة
    echo "\n4. إعدادات الجلسة:\n";
    echo "   Driver: " . config('session.driver') . "\n";
    echo "   Lifetime: " . config('session.lifetime') . " دقيقة\n";
    echo "   Secure Cookie: " . (config('session.secure') ? 'true' : 'false') . "\n";
    
    // 5. ملفات الجلسة
    echo "\n5. ملفات الجلسة:\n";
    $sessionPath = storage_path('framework/sessions');
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/*');
        $fileCount = count($files);
        echo "   إجمالي ملفات الجلسة: $fileCount\n";
        
        $oldFiles = 0;
        foreach ($files as $file) {
            if (filemtime($file) < time() - config('session.lifetime') * 60) {
                $oldFiles++;
            }
        }
        echo "   الملفات القديمة: $oldFiles\n";
    } else {
        echo "   مجلد الجلسات غير موجود\n";
    }
    
    // 6. حالة JWT
    echo "\n6. حالة JWT:\n";
    $jwtTtl = config('jwt.ttl', 60);
    $jwtSecret = config('jwt.secret');
    echo "   JWT_TTL: $jwtTtl دقيقة\n";
    echo "   JWT_SECRET: " . (strlen($jwtSecret) > 10 ? "موجود" : "مفقود") . "\n";
    
    // فحص JWT blacklist
    try {
        $blacklistCount = DB::table('jwt_blacklist')->count();
        echo "   JWT Blacklist: $blacklistCount token\n";
    } catch (Exception $e) {
        echo "   JWT Blacklist: غير موجود\n";
    }
    
    // 7. الأخطاء الحديثة
    echo "\n7. الأخطاء الحديثة:\n";
    $logPath = storage_path('logs/laravel.log');
    if (file_exists($logPath)) {
        $logContent = file_get_contents($logPath);
        $todayErrors = substr_count($logContent, date('Y-m-d'));
        echo "   أخطاء اليوم: $todayErrors\n";
        
        // آخر خطأ
        $lines = file($logPath);
        $lastError = '';
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            if (strpos($lines[$i], 'ERROR') !== false) {
                $lastError = trim($lines[$i]);
                break;
            }
        }
        
        if ($lastError) {
            echo "   آخر خطأ: " . substr($lastError, 0, 100) . "...\n";
        }
    } else {
        echo "   ملف السجل غير موجود\n";
    }
    
    // 8. مساحة التخزين
    echo "\n8. مساحة التخزين:\n";
    $storagePath = storage_path();
    if (function_exists('disk_free_space')) {
        $freeBytes = disk_free_space($storagePath);
        $totalBytes = disk_total_space($storagePath);
        $usedBytes = $totalBytes - $freeBytes;
        
        echo "   المساحة المستخدمة: " . formatBytes($usedBytes) . "\n";
        echo "   المساحة المتاحة: " . formatBytes($freeBytes) . "\n";
        echo "   إجمالي المساحة: " . formatBytes($totalBytes) . "\n";
    } else {
        echo "   غير متاح على هذا النظام\n";
    }
    
    // 9. التوصيات
    echo "\n9. التوصيات:\n";
    $recommendations = [];
    
    if ($expiredSessions > 10) {
        $recommendations[] = "تنظيف الجلسات المنتهية ($expiredSessions جلسة)";
    }
    
    if ($oldFiles > 5) {
        $recommendations[] = "حذف ملفات الجلسة القديمة ($oldFiles ملف)";
    }
    
    if ($todayErrors > 5) {
        $recommendations[] = "مراجعة الأخطاء الحديثة ($todayErrors خطأ اليوم)";
    }
    
    if (empty($recommendations)) {
        echo "   ✓ لا توجد توصيات - النظام يعمل بشكل جيد\n";
    } else {
        foreach ($recommendations as $rec) {
            echo "   ⚠ $rec\n";
        }
    }
    
} catch (Exception $e) {
    echo "خطأ في فحص النظام: " . $e->getMessage() . "\n";
}

echo "\n✓ تم إنجاز فحص النظام بنجاح\n";
echo str_repeat("=", 60) . "\n";

// دالة مساعدة لتنسيق الأحجام
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');
    
    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }
    
    return round($bytes, $precision) . ' ' . $units[$i];
}