<?php
// Set correct path
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// Load Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== System Status Report ===\n";
echo "Date & Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 60) . "\n";

try {
    // 1. Database status
    echo "1. Database Status:\n";
    try {
        DB::connection()->getPdo();
        echo "   ✓ Database Connection: Success\n";
    } catch (Exception $e) {
        echo "   ✗ Database Connection: Failed - " . $e->getMessage() . "\n";
        exit;
    }

    // 2. Core tables
    echo "\n2. Core Tables:\n";
    $tables = [
        'users' => 'Users',
        'sessions' => 'Sessions',
        'currencies' => 'Currencies',
        'categories' => 'Categories',
        'accounts' => 'Accounts'
    ];

    foreach ($tables as $table => $name) {
        try {
            $count = DB::table($table)->count();
            echo "   ✓ $name: $count records\n";
        } catch (Exception $e) {
            echo "   ✗ $name: Not found\n";
        }
    }
    
    // 3. Session status
    echo "\n3. Session Status:\n";
    try {
        $totalSessions = DB::table('sessions')->count();
        $activeSessions = DB::table('sessions')
            ->where('last_activity', '>', time() - config('session.lifetime') * 60)
            ->count();
        $expiredSessions = $totalSessions - $activeSessions;

        echo "   Total Sessions: $totalSessions\n";
        echo "   Active Sessions: $activeSessions\n";
        echo "   Expired Sessions: $expiredSessions\n";
    } catch (Exception $e) {
        echo "   ✗ Error reading sessions: " . $e->getMessage() . "\n";
    }

    // 4. Session settings
    echo "\n4. Session Settings:\n";
    echo "   Driver: " . config('session.driver') . "\n";
    echo "   Lifetime: " . config('session.lifetime') . " minutes\n";
    echo "   Secure Cookie: " . (config('session.secure') ? 'true' : 'false') . "\n";

    // 5. Session files
    echo "\n5. Session Files:\n";
    $sessionPath = storage_path('framework/sessions');
    if (is_dir($sessionPath)) {
        $files = glob($sessionPath . '/*');
        $fileCount = count($files);
        echo "   Total Session Files: $fileCount\n";

        $oldFiles = 0;
        foreach ($files as $file) {
            if (filemtime($file) < time() - config('session.lifetime') * 60) {
                $oldFiles++;
            }
        }
        echo "   Old Files: $oldFiles\n";
    } else {
        echo "   Sessions directory not found\n";
    }

    // 6. JWT status
    echo "\n6. JWT Status:\n";
    $jwtTtl = config('jwt.ttl', 60);
    $jwtSecret = config('jwt.secret');
    echo "   JWT_TTL: $jwtTtl minutes\n";
    echo "   JWT_SECRET: " . (strlen($jwtSecret) > 10 ? "Present" : "Missing") . "\n";

    // Check JWT blacklist
    try {
        $blacklistCount = DB::table('jwt_blacklist')->count();
        echo "   JWT Blacklist: $blacklistCount tokens\n";
    } catch (Exception $e) {
        echo "   JWT Blacklist: Not found\n";
    }

    // 7. Recent errors
    echo "\n7. Recent Errors:\n";
    $logPath = storage_path('logs/laravel.log');
    if (file_exists($logPath)) {
        $logContent = file_get_contents($logPath);
        $todayErrors = substr_count($logContent, date('Y-m-d'));
        echo "   Today's Errors: $todayErrors\n";

        // Last error
        $lines = file($logPath);
        $lastError = '';
        for ($i = count($lines) - 1; $i >= 0; $i--) {
            if (strpos($lines[$i], 'ERROR') !== false) {
                $lastError = trim($lines[$i]);
                break;
            }
        }

        if ($lastError) {
            echo "   Last Error: " . substr($lastError, 0, 100) . "...\n";
        }
    } else {
        echo "   Log file not found\n";
    }

    // 8. Storage space
    echo "\n8. Storage Space:\n";
    $storagePath = storage_path();
    if (function_exists('disk_free_space')) {
        $freeBytes = disk_free_space($storagePath);
        $totalBytes = disk_total_space($storagePath);
        $usedBytes = $totalBytes - $freeBytes;

        echo "   Used Space: " . formatBytes($usedBytes) . "\n";
        echo "   Free Space: " . formatBytes($freeBytes) . "\n";
        echo "   Total Space: " . formatBytes($totalBytes) . "\n";
    } else {
        echo "   Not available on this system\n";
    }
    
    // 9. Recommendations
    echo "\n9. Recommendations:\n";
    $recommendations = [];

    if ($expiredSessions > 10) {
        $recommendations[] = "Clean expired sessions ($expiredSessions sessions)";
    }

    if ($oldFiles > 5) {
        $recommendations[] = "Delete old session files ($oldFiles files)";
    }

    if ($todayErrors > 5) {
        $recommendations[] = "Review recent errors ($todayErrors errors today)";
    }

    if (empty($recommendations)) {
        echo "   ✓ No recommendations - System is running well\n";
    } else {
        foreach ($recommendations as $rec) {
            echo "   ⚠ $rec\n";
        }
    }

} catch (Exception $e) {
    echo "Error checking system: " . $e->getMessage() . "\n";
}

echo "\n✓ System check completed successfully\n";
echo str_repeat("=", 60) . "\n";

// Helper function to format sizes
function formatBytes($bytes, $precision = 2) {
    $units = array('B', 'KB', 'MB', 'GB', 'TB');

    for ($i = 0; $bytes > 1024 && $i < count($units) - 1; $i++) {
        $bytes /= 1024;
    }

    return round($bytes, $precision) . ' ' . $units[$i];
}