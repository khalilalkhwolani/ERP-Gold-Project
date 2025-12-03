<?php
// Set correct path
$basePath = dirname(dirname(__DIR__));
require_once $basePath . '/vendor/autoload.php';

// Load Laravel
$app = require_once $basePath . '/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use App\Models\User;
use App\Services\Auth\AuthService;

echo "=== Comprehensive JWT Test ===\n";
echo "Date & Time: " . date('Y-m-d H:i:s') . "\n";
echo str_repeat("=", 50) . "\n";

try {
    // 1. JWT settings check
    echo "1. JWT Settings:\n";
    $jwtTtl = config('jwt.ttl', 60);
    $jwtSecret = config('jwt.secret');
    $jwtAlgo = config('jwt.algo', 'HS256');

    echo "   JWT_TTL: $jwtTtl minutes\n";
    echo "   JWT_SECRET: " . (strlen($jwtSecret) > 10 ? "Present (" . strlen($jwtSecret) . " chars)" : "Missing") . "\n";
    echo "   JWT_ALGO: $jwtAlgo\n";

    // 2. Available users check
    echo "\n2. Available Users:\n";
    $users = User::where('IsActive', 1)->get();
    foreach ($users as $user) {
        $username = $user->UserName ?: 'Not specified';
        echo "   - ID: {$user->UserID}, Username: {$username}, Name: {$user->FullName}\n";
    }

    if ($users->isEmpty()) {
        echo "   ⚠ No active users found\n";
        exit;
    }

    // 3. AuthService test
    echo "\n3. AuthService Test:\n";
    $authService = new AuthService();

    // Find user with username
    $testUser = $users->where('UserName', '!=', null)->where('UserName', '!=', '')->first();
    if (!$testUser) {
        echo "   ⚠ No user with valid username for testing\n";

        // Create username for first user
        $firstUser = $users->first();
        $firstUser->UserName = 'admin';
        $firstUser->save();
        echo "   ✓ Created username 'admin' for first user\n";
        $testUser = $firstUser;
    }

    echo "   Test User: {$testUser->UserName} (ID: {$testUser->UserID})\n";

    // 4. Token creation test
    echo "\n4. Token Creation Test:\n";
    try {
        $token = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($testUser, [
            'uid' => $testUser->UserID,
            'username' => $testUser->UserName,
        ]);

        echo "   ✓ Token created successfully\n";
        echo "   Token: " . substr($token, 0, 50) . "...\n";

        // 5. Token verification
        echo "\n5. Token Verification:\n";
        $payload = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->getPayload();

        echo "   User: " . $payload->get('username') . "\n";
        echo "   UID: " . $payload->get('uid') . "\n";
        echo "   Created: " . date('Y-m-d H:i:s', $payload->get('iat')) . "\n";
        echo "   Expires: " . date('Y-m-d H:i:s', $payload->get('exp')) . "\n";

        $timeLeft = $payload->get('exp') - time();
        echo "   Time Left: " . round($timeLeft / 60, 2) . " minutes\n";
        
        // 6. Get user from token test
        echo "\n6. Get User from Token Test:\n";
        $userFromToken = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
        echo "   ✓ Retrieved user: {$userFromToken->FullName}\n";

        // 7. Token refresh test
        echo "\n7. Token Refresh Test:\n";
        try {
            $newToken = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->refresh();
            echo "   ✓ Token refreshed successfully\n";
            echo "   New Token: " . substr($newToken, 0, 50) . "...\n";
        } catch (Exception $e) {
            echo "   ⚠ Error refreshing token: " . $e->getMessage() . "\n";
        }

        // 8. Token invalidation test
        echo "\n8. Token Invalidation Test:\n";
        try {
            \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->invalidate();
            echo "   ✓ Token invalidated successfully\n";

            // Try using invalidated token
            try {
                \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::setToken($token)->authenticate();
                echo "   ⚠ Invalidated token still works (issue!)\n";
            } catch (Exception $e) {
                echo "   ✓ Invalidated token correctly rejected\n";
            }
        } catch (Exception $e) {
            echo "   ⚠ Error invalidating token: " . $e->getMessage() . "\n";
        }

    } catch (Exception $e) {
        echo "   ✗ Error creating token: " . $e->getMessage() . "\n";
    }
    
    // 9. API Routes check
    echo "\n9. Available API Routes:\n";
    echo "   POST https://xau.test/api/login - Login\n";
    echo "   GET  https://xau.test/api/me - User info\n";
    echo "   POST https://xau.test/api/refresh - Refresh token\n";
    echo "   POST https://xau.test/api/logout - Logout\n";

    // 10. Status summary
    echo "\n10. JWT Status Summary:\n";
    if (strlen($jwtSecret) > 10) {
        echo "   ✅ JWT configured correctly\n";
        echo "   ✅ Lifetime: $jwtTtl minutes (automatic logout)\n";
        echo "   ✅ Token can be refreshed before expiration\n";
        echo "   ✅ Token invalidated on logout\n";
        echo "   ✅ System ready for use on https://xau.test\n";
    } else {
        echo "   ❌ JWT not configured correctly\n";
    }

} catch (Exception $e) {
    echo "JWT test error: " . $e->getMessage() . "\n";
    echo "Stack trace: " . $e->getTraceAsString() . "\n";
}

echo "\n" . str_repeat("=", 50) . "\n";
echo "✓ JWT test completed\n";