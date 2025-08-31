<?php
require_once 'vendor/autoload.php';

use Illuminate\Database\Capsule\Manager as DB;

// إعداد قاعدة البيانات
$capsule = new DB;
$capsule->addConnection([
    'driver' => 'mysql',
    'host' => '127.0.0.1',
    'database' => 'xau1',
    'username' => 'root',
    'password' => '',
    'charset' => 'utf8mb4',
    'collation' => 'utf8mb4_unicode_ci',
]);
$capsule->setAsGlobal();
$capsule->bootEloquent();

try {
    echo "=== فحص الجلسات النشطة ===\n";
    
    // فحص جدول الجلسات
    $totalSessions = DB::table('sessions')->count();
    echo "إجمالي الجلسات: $totalSessions\n";
    
    // الجلسات النشطة (آخر نشاط خلال ساعتين)
    $activeSessions = DB::table('sessions')
        ->where('last_activity', '>', time() - 7200)
        ->count();
    echo "الجلسات النشطة (آخر ساعتين): $activeSessions\n";
    
    // عرض تفاصيل الجلسات النشطة
    $sessions = DB::table('sessions')
        ->where('last_activity', '>', time() - 7200)
        ->select('id', 'user_id', 'ip_address', 'user_agent', 'last_activity')
        ->get();
    
    echo "\n=== تفاصيل الجلسات النشطة ===\n";
    foreach ($sessions as $session) {
        $lastActivity = date('Y-m-d H:i:s', $session->last_activity);
        echo "ID: {$session->id}\n";
        echo "User ID: {$session->user_id}\n";
        echo "IP: {$session->ip_address}\n";
        echo "آخر نشاط: $lastActivity\n";
        echo "User Agent: " . substr($session->user_agent, 0, 50) . "...\n";
        echo "---\n";
    }
    
    // فحص الجلسات المنتهية الصلاحية
    $expiredSessions = DB::table('sessions')
        ->where('last_activity', '<', time() - 7200)
        ->count();
    echo "\nالجلسات المنتهية الصلاحية: $expiredSessions\n";
    
    // فحص إعدادات الجلسة
    echo "\n=== إعدادات الجلسة ===\n";
    echo "Session Driver: " . (getenv('SESSION_DRIVER') ?: 'file') . "\n";
    echo "Session Lifetime: " . (getenv('SESSION_LIFETIME') ?: '120') . " دقيقة\n";
    echo "Session Secure Cookie: " . (getenv('SESSION_SECURE_COOKIE') ?: 'false') . "\n";
    
} catch (Exception $e) {
    echo "خطأ: " . $e->getMessage() . "\n";
}