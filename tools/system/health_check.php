<?php
// Set correct path
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// Load Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Quick System Health Check ===\n";
echo "Date & Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

$issues = [];
$warnings = [];

try {
    // 1. Database check
    echo "🔍 Checking database... ";
    try {
        DB::connection()->getPdo();
        echo "✅\n";
    } catch (Exception $e) {
        echo "❌\n";
        $issues[] = "Database not connected: " . $e->getMessage();
    }

    // 2. Sessions check
    echo "🔍 Checking sessions... ";
    try {
        $activeSessions = DB::table('sessions')
            ->where('last_activity', '>', time() - config('session.lifetime') * 60)
            ->count();
        $expiredSessions = DB::table('sessions')
            ->where('last_activity', '<=', time() - config('session.lifetime') * 60)
            ->count();

        echo "✅ ($activeSessions active, $expiredSessions expired)\n";

        if ($expiredSessions > 20) {
            $warnings[] = "Large number of expired sessions ($expiredSessions) - cleanup recommended";
        }
    } catch (Exception $e) {
        echo "❌\n";
        $issues[] = "Error reading sessions: " . $e->getMessage();
    }
    
    // 3. JWT check
    echo "🔍 Checking JWT... ";
    $jwtSecret = config('jwt.secret');
    $jwtTtl = config('jwt.ttl');

    if (strlen($jwtSecret) > 10 && $jwtTtl > 0) {
        echo "✅ (TTL: {$jwtTtl}m)\n";
    } else {
        echo "❌\n";
        $issues[] = "JWT settings incorrect";
    }

    // 4. Log files check
    echo "🔍 Checking log files... ";
    $logPath = storage_path('logs/laravel.log');
    if (file_exists($logPath)) {
        $logSize = filesize($logPath);
        $todayErrors = 0;

        if ($logSize < 10 * 1024 * 1024) { // Less than 10MB
            $logContent = file_get_contents($logPath);
            $todayErrors = substr_count($logContent, date('Y-m-d'));
        }

        echo "✅ (" . formatBytes($logSize) . ", $todayErrors errors today)\n";

        if ($logSize > 50 * 1024 * 1024) { // Larger than 50MB
            $warnings[] = "Log file is large (" . formatBytes($logSize) . ") - cleanup recommended";
        }

        if ($todayErrors > 10) {
            $warnings[] = "Large number of errors today ($todayErrors)";
        }
    } else {
        echo "⚠️ (not found)\n";
    }

    // 5. Storage space check
    echo "🔍 Checking storage space... ";
    if (function_exists('disk_free_space')) {
        $freeBytes = disk_free_space(storage_path());
        $freeGB = $freeBytes / (1024 * 1024 * 1024);

        if ($freeGB > 1) {
            echo "✅ (" . formatBytes($freeBytes) . " available)\n";
        } else {
            echo "⚠️ (" . formatBytes($freeBytes) . " available)\n";
            $warnings[] = "Low storage space";
        }
    } else {
        echo "⚠️ (not available)\n";
    }
    
    // 6. Core tables check
    echo "🔍 Checking core tables... ";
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
        $issues[] = "Missing tables: " . implode(', ', $missingTables);
    }

    // 7. File permissions check
    echo "🔍 Checking file permissions... ";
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
        $warnings[] = "Non-writable directories: " . implode(', ', $permissionIssues);
    }

} catch (Exception $e) {
    $issues[] = "General check error: " . $e->getMessage();
}

// Results
echo "\n" . str_repeat("=", 50) . "\n";

if (empty($issues) && empty($warnings)) {
    echo "🎉 System is running excellently!\n";
    echo "✅ All checks passed\n";
} else {
    if (!empty($issues)) {
        echo "❌ Issues requiring immediate attention:\n";
        foreach ($issues as $issue) {
            echo "   • $issue\n";
        }
        echo "\n";
    }

    if (!empty($warnings)) {
        echo "⚠️ Warnings (review recommended):\n";
        foreach ($warnings as $warning) {
            echo "   • $warning\n";
        }
        echo "\n";
    }
}

echo "💡 For detailed check: php tools/system/system_status.php\n";
echo "🧹 To cleanup sessions: php tools/sessions/cleanup_sessions.php\n";
echo "🔧 To test JWT: php tools/jwt/jwt_test.php\n";

echo "\n" . str_repeat("=", 50) . "\n";

// Helper function to format sizes
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');

    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }

    return round($bytes, $precision) . ' ' . $units[$i];
}