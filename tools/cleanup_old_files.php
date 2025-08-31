<?php
echo "=== تنظيف الملفات القديمة ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

// الملفات المؤقتة والاختبارات القديمة في الجذر
$rootPath = dirname(__DIR__);
$filesToDelete = [
    'test_jwt.php',
    'test_jwt_simple.php', 
    'test_jwt_api.php',
    'monitor_sessions.php',
    'cleanup_sessions.php',
    'system_status.php',
    'session_analysis_report.md',
    'jwt_status_report.md'
];

$deletedCount = 0;
$notFoundCount = 0;

echo "🧹 تنظيف الملفات من الجذر:\n";

foreach ($filesToDelete as $file) {
    $filePath = $rootPath . DIRECTORY_SEPARATOR . $file;
    
    if (file_exists($filePath)) {
        if (unlink($filePath)) {
            echo "   ✓ تم حذف: $file\n";
            $deletedCount++;
        } else {
            echo "   ✗ فشل حذف: $file\n";
        }
    } else {
        echo "   - غير موجود: $file\n";
        $notFoundCount++;
    }
}

// تنظيف ملفات السجل الكبيرة
echo "\n📋 فحص ملفات السجل:\n";
$logPath = $rootPath . '/storage/logs/laravel.log';

if (file_exists($logPath)) {
    $logSize = filesize($logPath);
    $logSizeMB = round($logSize / (1024 * 1024), 2);
    
    echo "   حجم ملف السجل: {$logSizeMB} MB\n";
    
    if ($logSize > 50 * 1024 * 1024) { // أكبر من 50MB
        echo "   ⚠ ملف السجل كبير - يُنصح بالنسخ الاحتياطي والحذف\n";
        
        // إنشاء نسخة احتياطية
        $backupPath = $rootPath . '/storage/logs/laravel_backup_' . date('Y-m-d_H-i-s') . '.log';
        if (copy($logPath, $backupPath)) {
            echo "   ✓ تم إنشاء نسخة احتياطية: " . basename($backupPath) . "\n";
            
            // حذف المحتوى وترك ملف فارغ
            file_put_contents($logPath, '');
            echo "   ✓ تم تنظيف ملف السجل\n";
        }
    } else {
        echo "   ✓ حجم ملف السجل مقبول\n";
    }
} else {
    echo "   - ملف السجل غير موجود\n";
}

// تنظيف ملفات الجلسة القديمة
echo "\n👥 تنظيف ملفات الجلسة:\n";
$sessionPath = $rootPath . '/storage/framework/sessions';

if (is_dir($sessionPath)) {
    $sessionFiles = glob($sessionPath . '/*');
    $oldFiles = 0;
    $sessionLifetime = 120 * 60; // 120 دقيقة بالثواني
    
    foreach ($sessionFiles as $file) {
        if (is_file($file) && filemtime($file) < time() - $sessionLifetime) {
            if (unlink($file)) {
                $oldFiles++;
            }
        }
    }
    
    echo "   ✓ تم حذف $oldFiles ملف جلسة قديم\n";
    echo "   إجمالي ملفات الجلسة المتبقية: " . count(glob($sessionPath . '/*')) . "\n";
} else {
    echo "   - مجلد الجلسات غير موجود\n";
}

// تنظيف ملفات الكاش
echo "\n💾 تنظيف ملفات الكاش:\n";
$cachePath = $rootPath . '/storage/framework/cache/data';

if (is_dir($cachePath)) {
    $cacheFiles = glob($cachePath . '/*/*');
    $deletedCache = 0;
    
    foreach ($cacheFiles as $file) {
        if (is_file($file) && filemtime($file) < time() - 3600) { // أقدم من ساعة
            if (unlink($file)) {
                $deletedCache++;
            }
        }
    }
    
    echo "   ✓ تم حذف $deletedCache ملف كاش قديم\n";
} else {
    echo "   - مجلد الكاش غير موجود\n";
}

// إحصائيات النهائية
echo "\n" . str_repeat("=", 50) . "\n";
echo "📊 ملخص التنظيف:\n";
echo "   الملفات المحذوفة: $deletedCount\n";
echo "   الملفات غير الموجودة: $notFoundCount\n";
echo "   ملفات الجلسة المحذوفة: $oldFiles\n";
echo "   ملفات الكاش المحذوفة: $deletedCache\n";

echo "\n💡 نصائح:\n";
echo "   - تشغيل هذا السكريبت دورياً للحفاظ على نظافة النظام\n";
echo "   - مراجعة ملفات السجل بانتظام\n";
echo "   - استخدام الأدوات المنظمة في مجلد tools/\n";

echo "\n✓ انتهى تنظيف الملفات\n";
echo str_repeat("=", 50) . "\n";