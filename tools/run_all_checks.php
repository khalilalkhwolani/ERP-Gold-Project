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
// تشغيل كعملية منفصلة لتجنب تضارب Laravel
$sessionsOutput = shell_exec('php tools/sessions/monitor_sessions.php 2>&1');
echo $sessionsOutput;

echo "\n" . str_repeat("=", 60) . "\n";

// 3. اختبار JWT
echo "🔐 3. اختبار JWT:\n";
echo str_repeat("-", 40) . "\n";
// تشغيل كعملية منفصلة لتجنب تضارب Laravel
$jwtOutput = shell_exec('php tools/jwt/jwt_test.php 2>&1');
echo $jwtOutput;

echo "\n" . str_repeat("=", 60) . "\n";

// 4. تنظيف الجلسات المنتهية
echo "🧹 4. تنظيف الجلسات المنتهية:\n";
echo str_repeat("-", 40) . "\n";
// تشغيل كعملية منفصلة لتجنب تضارب Laravel
$cleanupOutput = shell_exec('php tools/sessions/cleanup_sessions.php 2>&1');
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

echo "\n💡 To access all tools:\n";
echo "   🌐 Open: https://xau.test/tools/\n";
echo "   📁 Path: c:\\laragon\\www\\xau\\tools\\\n";

echo "\n🛠️ Available Tools:\n";
echo "   • Session monitoring: tools/sessions/monitor_sessions.php\n";
echo "   • Session cleanup: tools/sessions/cleanup_sessions.php\n";
echo "   • JWT testing: tools/jwt/jwt_test.php\n";
echo "   • System check: tools/system/health_check.php\n";
echo "   • Detailed report: tools/system/system_status.php\n";

echo "\n" . str_repeat("=", 60) . "\n";
echo "✓ Comprehensive system check completed\n";