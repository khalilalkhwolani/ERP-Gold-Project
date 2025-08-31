<?php
echo "=== تشغيل جميع فحوصات النظام ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 60) . "\n";

$startTime = microtime(true);

// 1. فحص صحة النظام السريع
echo "🔍 1. فحص صحة النظام السريع:\n";
echo str_repeat("-", 40) . "\n";
ob_start();
include 'system/health_check.php';
$healthOutput = ob_get_clean();
echo $healthOutput;

echo "\n" . str_repeat("=", 60) . "\n";

// 2. مراقبة الجلسات
echo "👥 2. مراقبة الجلسات:\n";
echo str_repeat("-", 40) . "\n";
ob_start();
include 'sessions/monitor_sessions.php';
$sessionsOutput = ob_get_clean();
echo $sessionsOutput;

echo "\n" . str_repeat("=", 60) . "\n";

// 3. اختبار JWT
echo "🔐 3. اختبار JWT:\n";
echo str_repeat("-", 40) . "\n";
ob_start();
include 'jwt/jwt_test.php';
$jwtOutput = ob_get_clean();
echo $jwtOutput;

echo "\n" . str_repeat("=", 60) . "\n";

// 4. تنظيف الجلسات المنتهية
echo "🧹 4. تنظيف الجلسات المنتهية:\n";
echo str_repeat("-", 40) . "\n";
ob_start();
include 'sessions/cleanup_sessions.php';
$cleanupOutput = ob_get_clean();
echo $cleanupOutput;

// 5. ملخص نهائي
$endTime = microtime(true);
$executionTime = round($endTime - $startTime, 2);

echo "\n" . str_repeat("=", 60) . "\n";
echo "📋 ملخص الفحص الشامل:\n";
echo "   وقت التنفيذ: {$executionTime} ثانية\n";
echo "   التاريخ: " . date('Y-m-d H:i:s') . "\n";

// تحليل النتائج
$issues = 0;
$warnings = 0;

// فحص وجود مشاكل في النتائج
if (strpos($healthOutput, '❌') !== false) {
    $issues += substr_count($healthOutput, '❌');
}
if (strpos($healthOutput, '⚠️') !== false) {
    $warnings += substr_count($healthOutput, '⚠️');
}

echo "\n📊 النتائج:\n";
if ($issues == 0 && $warnings == 0) {
    echo "   🎉 جميع الفحوصات نجحت - النظام يعمل بشكل ممتاز!\n";
    echo "   ✅ لا توجد مشاكل أو تحذيرات\n";
} else {
    if ($issues > 0) {
        echo "   ❌ مشاكل تحتاج حل: $issues\n";
    }
    if ($warnings > 0) {
        echo "   ⚠️ تحذيرات: $warnings\n";
    }
}

echo "\n💡 للوصول لجميع الأدوات:\n";
echo "   🌐 افتح: https://xau.test/tools/\n";
echo "   📁 المسار: c:\\laragon\\www\\xau\\tools\\\n";

echo "\n🛠️ الأدوات المتاحة:\n";
echo "   • مراقبة الجلسات: tools/sessions/monitor_sessions.php\n";
echo "   • تنظيف الجلسات: tools/sessions/cleanup_sessions.php\n";
echo "   • اختبار JWT: tools/jwt/jwt_test.php\n";
echo "   • فحص النظام: tools/system/health_check.php\n";
echo "   • تقرير مفصل: tools/system/system_status.php\n";

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ انتهى الفحص الشامل للنظام\n";