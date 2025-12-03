<?php
// Set correct path
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// Load Laravel 11 Application
$app = require_once $basePath . '/bootstrap/app.php';

// Bootstrap the application for Laravel 11
try {
    if (is_object($app) && method_exists($app, 'make')) {
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
    } else {
        // Create application instance if needed
        if (!is_object($app)) {
            $app = $app();
        }
        $kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
        $kernel->bootstrap();
    }
} catch (Exception $e) {
    echo "Error bootstrapping Laravel: " . $e->getMessage() . "\n";
    exit(1);
}

use Illuminate\Support\Facades\DB;

echo "=== Active Sessions Monitor ===\n";
echo "Date & Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // Check sessions in database
    $sessions = DB::table('sessions')->get();
    $activeSessions = $sessions->where('last_activity', '>', time() - config('session.lifetime') * 60);
    $expiredSessions = $sessions->where('last_activity', '<=', time() - config('session.lifetime') * 60);

    echo "📊 Session Statistics:\n";
    echo "   Total Sessions: " . $sessions->count() . "\n";
    echo "   Active Sessions: " . $activeSessions->count() . "\n";
    echo "   Expired Sessions: " . $expiredSessions->count() . "\n";
    
    if ($activeSessions->count() > 0) {
        echo "\n🟢 Active Sessions:\n";
        foreach ($activeSessions as $session) {
            $lastActivity = date('Y-m-d H:i:s', $session->last_activity);
            $timeLeft = ($session->last_activity + config('session.lifetime') * 60) - time();
            $minutesLeft = round($timeLeft / 60);

            echo "   - ID: " . substr($session->id, 0, 10) . "...\n";
            echo "     Last Activity: $lastActivity\n";
            echo "     Time Left: $minutesLeft minutes\n";
            echo "     IP: " . ($session->ip_address ?? 'Not specified') . "\n";
            echo "     User Agent: " . substr($session->user_agent ?? 'Not specified', 0, 50) . "...\n";
            echo "   " . str_repeat("-", 40) . "\n";
        }
    }
    
    if ($expiredSessions->count() > 0) {
        echo "\n🔴 Expired Sessions:\n";
        foreach ($expiredSessions->take(5) as $session) {
            $lastActivity = date('Y-m-d H:i:s', $session->last_activity);
            $expiredSince = round((time() - $session->last_activity) / 60);

            echo "   - ID: " . substr($session->id, 0, 10) . "... (expired $expiredSince minutes ago)\n";
        }

        if ($expiredSessions->count() > 5) {
            echo "   ... and " . ($expiredSessions->count() - 5) . " other expired sessions\n";
        }
    }
    
    // Check session files
    $sessionPath = storage_path('framework/sessions');
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/*');
        $fileCount = count($files);

        echo "\n📁 Session Files:\n";
        echo "   Path: $sessionPath\n";
        echo "   File Count: $fileCount\n";

        // Check old files
        $oldFiles = 0;
        foreach ($files as $file) {
            if (filemtime($file) < time() - config('session.lifetime') * 60) {
                $oldFiles++;
            }
        }

        if ($oldFiles > 0) {
            echo "   ⚠ Old Files: $oldFiles (can be deleted)\n";
        }
    }
    
    echo "\n💡 Tips:\n";
    echo "   - To cleanup expired sessions: php tools/sessions/cleanup_sessions.php\n";
    echo "   - To check system: php tools/system/system_status.php\n";
    echo "   - Session lifetime: " . config('session.lifetime') . " minutes\n";

} catch (Exception $e) {
    echo "Error monitoring sessions: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ Session monitor completed\n";