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

echo "=== Expired Sessions Cleanup ===\n";
echo "Date & Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // Calculate expiration time
    $expiredTime = time() - config('session.lifetime') * 60;

    // Count expired sessions before deletion
    $expiredCount = DB::table('sessions')
        ->where('last_activity', '<=', $expiredTime)
        ->count();

    echo "🔍 Checking Sessions:\n";
    echo "   Expired Sessions: $expiredCount\n";
    
    if ($expiredCount > 0) {
        // Delete expired sessions from database
        $deleted = DB::table('sessions')
            ->where('last_activity', '<=', $expiredTime)
            ->delete();

        echo "   ✓ Deleted $deleted sessions from database\n";

        // Clean session files
        $sessionPath = storage_path('framework/sessions');
        if (is_dir($sessionPath)) {
            $files = glob($sessionPath . '/*');
            $deletedFiles = 0;

            foreach ($files as $file) {
                if (is_file($file) && filemtime($file) < $expiredTime) {
                    if (unlink($file)) {
                        $deletedFiles++;
                    }
                }
            }

            echo "   ✓ Deleted $deletedFiles session files\n";
        }

        // Statistics after cleanup
        $remainingSessions = DB::table('sessions')->count();
        echo "\n📊 After Cleanup:\n";
        echo "   Remaining Sessions: $remainingSessions\n";

    } else {
        echo "   ✓ No expired sessions to delete\n";
    }
    
    // Clean JWT blacklist table (if exists)
    try {
        $expiredTokens = DB::table('jwt_blacklist')
            ->where('expires_at', '<', now())
            ->count();

        if ($expiredTokens > 0) {
            $deletedTokens = DB::table('jwt_blacklist')
                ->where('expires_at', '<', now())
                ->delete();
            echo "   ✓ Deleted $deletedTokens expired tokens from JWT blacklist\n";
        }
    } catch (Exception $e) {
        // JWT blacklist table doesn't exist
    }

    echo "\n💡 Information:\n";
    echo "   - Session lifetime: " . config('session.lifetime') . " minutes\n";
    echo "   - Recommended to run this script periodically\n";
    echo "   - Can be added to cron job for automatic execution\n";

    echo "\n🔧 Add to cron:\n";
    echo "   # Every hour\n";
    echo "   0 * * * * php " . realpath(__FILE__) . "\n";

} catch (Exception $e) {
    echo "Error cleaning sessions: " . $e->getMessage() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ Session cleanup completed\n";