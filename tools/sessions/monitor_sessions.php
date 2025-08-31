<?php
// تحديد المسار الصحيح
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// تحميل Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== مراقب الجلسات النشطة ===\n";
echo "التاريخ والوقت: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // فحص الجلسات في قاعدة البيانات
    $sessions = DB::table('sessions')->get();
    $activeSessions = $sessions->where('last_activity', '>', time() - config('session.lifetime') * 60);
    $expiredSessions = $sessions->where('last_activity', '<=', time() - config('session.lifetime') * 60);
    
    echo "📊 إحصائيات الجلسات:\n";
    echo "   إجمالي الجلسات: " . $sessions->count() . "\n";
    echo "   الجلسات النشطة: " . $activeSessions->count() . "\n";
    echo "   الجلسات المنتهية: " . $expiredSessions->count() . "\n";
    
    if ($activeSessions->count() > 0) {
        echo "\n🟢 الجلسات النشطة:\n";
        foreach ($activeSessions as $session) {
            $lastActivity = date('Y-m-d H:i:s', $session->last_activity);
            $timeLeft = ($session->last_activity + config('session.lifetime') * 60) - time();
            $minutesLeft = round($timeLeft / 60);
            
            echo "   - ID: " . substr($session->id, 0, 10) . "...\n";
            echo "     آخر نشاط: $lastActivity\n";
            echo "     الوقت المتبقي: $minutesLeft دقيقة\n";
            echo "     IP: " . ($session->ip_address ?? 'غير محدد') . "\n";
            echo "     User Agent: " . substr($session->user_agent ?? 'غير محدد', 0, 50) . "...\n";
            echo "   " . str_repeat("-", 40) . "\n";
        }
    }
    
    if ($expiredSessions->count() > 0) {
        echo "\n🔴 الجلسات المنتهية:\n";
        foreach ($expiredSessions->take(5) as $session) {
            $lastActivity = date('Y-m-d H:i:s', $session->last_activity);
            $expiredSince = round((time() - $session->last_activity) / 60);
            
            echo "   - ID: " . substr($session->id, 0, 10) . "... (منتهية منذ $expiredSince دقيقة)\n";
        }
        
        if ($expiredSessions->count() > 5) {
            echo "   ... و " . ($expiredSessions->count() - 5) . " جلسة منتهية أخرى\n";
        }
    }
    
    // فحص ملفات الجلسة
    $sessionPath = storage_path('framework/sessions');
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/*');
        $fileCount = count($files);
        
        echo "\n📁 ملفات الجلسة:\n";
        echo "   المسار: $sessionPath\n";
        echo "   عدد الملفات: $fileCount\n";
        
        // فحص الملفات القديمة
        $oldFiles = 0;
        foreach ($files as $file) {
            if (filemtime($file) < time() - config('session.lifetime') * 60) {
                $oldFiles++;
            }
        }
        
        if ($oldFiles > 0) {
            echo "   ⚠ ملفات قديمة: $oldFiles (يمكن حذفها)\n";
        }
    }
    
    echo "\n💡 نصائح:\n";
    echo "   - لتنظيف الجلسات المنتهية: php tools/sessions/cleanup_sessions.php\n";
    echo "   - لفحص النظام: php tools/system/system_status.php\n";
    echo "   - مدة صلاحية الجلسة: " . config('session.lifetime') . " دقيقة\n";
    
} catch (Exception $e) {
    echo "خطأ في مراقبة الجلسات: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ انتهى مراقب الجلسات\n";