<?php

namespace App\Http\Controllers\Api\System;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Facades\Schema;
use Carbon\Carbon;

class DeveloperApiController extends Controller
{
    /**
     * Health Check - فحص حالة النظام
     */
    public function getHealthCheck()
    {
        try {
            // Database connectivity status
            $dbStatus = 'unknown';
            try {
                DB::connection()->getPdo();
                $dbStatus = 'connected';
            } catch (\Throwable $e) {
                $dbStatus = 'disconnected';
            }

            // Active sessions (last 30 minutes) if session driver is database
            $activeSessions = null;
            if (config('session.driver') === 'database') {
                $activeSessions = DB::table('sessions')
                    ->where('last_activity', '>', now()->subMinutes(30)->timestamp)
                    ->count();
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'database' => [
                        'status' => $dbStatus,
                    ],
                    'sessions' => [
                        'active' => $activeSessions,
                    ],
                    'timestamp' => now()->toISOString(),
                    'server' => [
                        'php_version' => PHP_VERSION,
                        'laravel_version' => app()->version(),
                        'environment' => app()->environment(),
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'System health check failed',
                'error' => $e->getMessage(),
            ], 500);
        }
    }

    /**
     * System Overview - نظرة عامة على النظام
     */
    public function systemOverview()
    {
        try {
            $systemInfo = [
                'server' => [
                    'php_version' => PHP_VERSION,
                    'laravel_version' => app()->version(),
                    'server_software' => $_SERVER['SERVER_SOFTWARE'] ?? 'Unknown',
                    'operating_system' => PHP_OS,
                    'timezone' => config('app.timezone'),
                    'environment' => app()->environment(),
                ],
                'performance' => [
                    'memory_usage' => round(memory_get_usage(true) / 1024 / 1024, 2) . ' MB',
                    'memory_peak' => round(memory_get_peak_usage(true) / 1024 / 1024, 2) . ' MB',
                    'memory_limit' => ini_get('memory_limit'),
                    'execution_time' => round(microtime(true) - LARAVEL_START, 3) . ' seconds',
                ],
                'storage' => [
                    // Safe disk space reads (some environments may throw warnings)
                    'disk_free_space' => $this->safeDiskMetric(fn() => $this->formatBytes(disk_free_space('.'))),
                    'disk_total_space' => $this->safeDiskMetric(fn() => $this->formatBytes(disk_total_space('.'))),
                ],
                'cache' => [
                    'default_driver' => config('cache.default'),
                    'cache_size' => $this->getCacheSize(),
                ],
                'queue' => [
                    'default_driver' => config('queue.default'),
                    // Guard against missing failed_jobs table
                    'failed_jobs' => Schema::hasTable('failed_jobs') ? (int) DB::table('failed_jobs')->count() : 0,
                ],
                'timestamp' => now()->toISOString(),
            ];

            return response()->json([
                'status' => 'success',
                'data' => $systemInfo
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get system overview',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Database Status - حالة قاعدة البيانات
     */
    public function databaseStatus()
    {
        try {
            $dbInfo = [
                'connection' => [
                    'driver' => config('database.default'),
                    'host' => config('database.connections.' . config('database.default') . '.host'),
                    'database' => config('database.connections.' . config('database.default') . '.database'),
                    'status' => 'connected'
                ],
                'tables' => [],
                'statistics' => [
                    'total_tables' => 0,
                    'total_records' => 0,
                    'existing_tables' => 0,
                    'missing_tables' => 0,
                ]
            ];

            // تحديد حالة الاتصال بقاعدة البيانات
            $connectionStatus = 'unknown';
            try {
                DB::connection()->getPdo();
                $connectionStatus = 'connected';
            } catch (\Throwable $ex) {
                $connectionStatus = 'disconnected';
            }

            // الحصول على معلومات الجداول (يدعم MySQL وSQLite)
            $tablesMap = [];
            $driver = config('database.default');
            $tables = [];
            $tableNames = [];

            if ($driver === 'mysql') {
                $tables = DB::select('SHOW TABLES');
                $tableKey = 'Tables_in_' . config('database.connections.' . $driver . '.database');
                foreach ($tables as $table) {
                    if (isset($table->$tableKey)) {
                        $tableNames[] = $table->$tableKey;
                    }
                }
            } elseif ($driver === 'sqlite') {
                $rows = DB::select("SELECT name FROM sqlite_master WHERE type='table' AND name NOT LIKE 'sqlite_%'");
                foreach ($rows as $row) {
                    if (isset($row->name)) {
                        $tableNames[] = $row->name;
                    }
                }
            } else {
                // Fallback: حاول جلب أسماء الجداول من information_schema إن أمكن
                try {
                    $rows = DB::select("SELECT table_name AS name FROM information_schema.tables WHERE table_schema = ?", [config('database.connections.' . $driver . '.database')]);
                    foreach ($rows as $row) {
                        if (isset($row->name)) {
                            $tableNames[] = $row->name;
                        }
                    }
                } catch (\Exception $e) {
                    // تجاهل وسيبقى الجدول فارغ
                }
            }

            foreach ($tableNames as $tableName) {
                try {
                    $exists = Schema::hasTable($tableName);
                    if ($exists) {
                        $count = DB::table($tableName)->count();
                        $tablesMap[$tableName] = [
                            'exists' => true,
                            'status' => 'ok',
                            'records' => $count,
                        ];
                        $dbInfo['statistics']['total_records'] += $count;
                        $dbInfo['statistics']['existing_tables'] += 1;
                    } else {
                        $tablesMap[$tableName] = [
                            'exists' => false,
                            'status' => 'error',
                            'error' => 'table not found',
                        ];
                        $dbInfo['statistics']['missing_tables'] += 1;
                    }
                } catch (\Exception $e) {
                    $tablesMap[$tableName] = [
                        'exists' => false,
                        'status' => 'error',
                        'error' => $e->getMessage(),
                    ];
                    $dbInfo['statistics']['missing_tables'] += 1;
                }
            }

            // total_tables يجب أن يطابق عدد عناصر tables
            $totalTables = count($tablesMap);

            return response()->json([
                'status' => 'success',
                'data' => [
                    'connection' => $connectionStatus,
                    'total_tables' => $totalTables,
                    'last_check' => now()->format('Y-m-d H:i:s'),
                    'tables' => (object) $tablesMap,
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get database status',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Active Sessions - الجلسات النشطة
     */
    public function activeSessions()
    {
        try {
            $sessions = [];
            $sessionCount = 0;

            // محاولة الحصول على الجلسات من قاعدة البيانات
            if (config('session.driver') === 'database') {
                $sessionRecords = DB::table('sessions')
                    ->where('last_activity', '>', now()->subMinutes(30)->timestamp)
                    ->get();

                foreach ($sessionRecords as $session) {
                    $payload = unserialize(base64_decode($session->payload));
                    $sessions[] = [
                        'id' => $session->id,
                        'user_id' => $session->user_id ?? 'Guest',
                        'ip_address' => $session->ip_address,
                        'user_agent' => $session->user_agent,
                        'last_activity' => Carbon::createFromTimestamp($session->last_activity)->toDateTimeString(),
                        'is_authenticated' => isset($payload['login_web_' . sha1('web')])
                    ];
                }
                $sessionCount = count($sessions);
            } else {
                // إذا كانت الجلسات في ملفات أو cache
                $sessionCount = 'Unknown (File/Cache driver)';
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'total_sessions' => $sessionCount,
                    'active_sessions' => $sessions,
                    'session_driver' => config('session.driver'),
                    'session_lifetime' => config('session.lifetime') . ' minutes'
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get active sessions',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Recent Logs - السجلات الحديثة
     */
    public function recentLogs(Request $request)
    {
        try {
            $level = $request->get('level', 'all');
            $limit = $request->get('limit', 50);
            
            $logPath = storage_path('logs/laravel.log');
            $logs = [];

            if (file_exists($logPath)) {
                $logContent = file_get_contents($logPath);
                $logLines = explode("\n", $logContent);
                $logLines = array_reverse(array_filter($logLines));

                $count = 0;
                foreach ($logLines as $line) {
                    if ($count >= $limit) break;

                    // Match: [YYYY-MM-DD HH:MM:SS] environment.LEVEL: message
                    if (preg_match('/\[(\d{4}-\d{2}-\d{2} \d{2}:\d{2}:\d{2})\]\s+(\w+)\.(\w+):\s+(.*)/', $line, $matches)) {
                        $env = strtolower($matches[2]);
                        $logLevel = strtolower($matches[3]);
                        $message = $matches[4];

                        if ($level === 'all' || $logLevel === $level) {
                            $logs[] = [
                                'level' => $logLevel,
                                'timestamp' => $matches[1],
                                'environment' => $env,
                                'severity' => $this->getLogSeverity($logLevel),
                                'message' => $message
                            ];
                            $count++;
                        }
                    }
                }
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'logs' => $logs,
                    'total_found' => count($logs),
                    'log_file_exists' => file_exists($logPath),
                    'log_file_size' => file_exists($logPath) ? filesize($logPath) : 0
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'Failed to get recent logs',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * JWT Test - اختبار JWT للمطورين
     */
    public function jwtTest()
    {
        try {
            // معلومات JWT الأساسية
            $jwtInfo = [
                'jwt_secret_configured' => !empty(config('jwt.secret')),
                'jwt_ttl' => config('jwt.ttl', 60),
                'jwt_refresh_ttl' => config('jwt.refresh_ttl', 20160),
                'jwt_algo' => config('jwt.algo', 'HS256'),
            ];

            // اختبار تسجيل دخول تجريبي
            $testLogin = null;
            try {
                $user = \App\Models\User::where('UserName', 'admin')->first();
                if ($user) {
                    $token = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($user);
                    $testLogin = [
                        'success' => true,
                        'token_generated' => !empty($token),
                        'token_length' => strlen($token),
                        'user_id' => $user->UserID,
                        'username' => $user->UserName
                    ];
                } else {
                    $testLogin = [
                        'success' => false,
                        'message' => 'Admin user not found'
                    ];
                }
            } catch (\Exception $e) {
                $testLogin = [
                    'success' => false,
                    'message' => 'JWT test failed: ' . $e->getMessage()
                ];
            }

            return response()->json([
                'status' => 'success',
                'data' => [
                    'jwt_config' => $jwtInfo,
                    'test_login' => $testLogin,
                    'available_endpoints' => [
                        'POST /api/login' => 'تسجيل الدخول',
                        'GET /api/me' => 'معلومات المستخدم',
                        'POST /api/refresh' => 'تجديد Token',
                        'POST /api/logout' => 'تسجيل الخروج'
                    ]
                ]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'JWT test failed',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Perform Cleanup - تنفيذ عمليات الصيانة
     */
    public function performCleanup(Request $request)
    {
        try {
            $type = $request->input('type');
            $result = ['cleaned' => 0, 'message' => ''];

            switch ($type) {
                case 'sessions':
                    if (config('session.driver') === 'database') {
                        $deleted = DB::table('sessions')
                            ->where('last_activity', '<', now()->subDays(7)->timestamp)
                            ->delete();
                        $result = ['cleaned' => $deleted, 'message' => "تم حذف {$deleted} جلسة قديمة"];
                    } else {
                        $result = ['cleaned' => 0, 'message' => 'تنظيف الجلسات غير متاح لهذا النوع من التخزين'];
                    }
                    break;

                case 'logs':
                    $logPath = storage_path('logs/laravel.log');
                    if (file_exists($logPath)) {
                        $oldSize = filesize($logPath);
                        // الاحتفاظ بآخر 1000 سطر فقط
                        $lines = file($logPath);
                        $lines = array_slice($lines, -1000);
                        file_put_contents($logPath, implode('', $lines));
                        $newSize = filesize($logPath);
                        $saved = $this->formatBytes($oldSize - $newSize);
                        $result = ['cleaned' => count($lines), 'message' => "تم تنظيف السجلات وتوفير {$saved}"];
                    }
                    break;

                case 'cache':
                    Cache::flush();
                    $result = ['cleaned' => 1, 'message' => 'تم مسح جميع ملفات الكاش'];
                    break;

                default:
                    return response()->json([
                        'status' => 'error',
                        'message' => 'نوع التنظيف غير مدعوم'
                    ], 400);
            }

            return response()->json([
                'status' => 'success',
                'data' => $result
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'status' => 'error',
                'message' => 'فشل في تنفيذ عملية التنظيف',
                'error' => $e->getMessage()
            ], 500);
        }
    }

    /**
     * Helper Methods - الدوال المساعدة
     */
    private function formatBytes($size, $precision = 2)
    {
        $units = ['B', 'KB', 'MB', 'GB', 'TB'];
        
        for ($i = 0; $size > 1024 && $i < count($units) - 1; $i++) {
            $size /= 1024;
        }
        
        return round($size, $precision) . ' ' . $units[$i];
    }

    private function getCacheSize()
    {
        try {
            $driver = config('cache.default');
            if ($driver === 'file') {
                $cachePath = storage_path('framework/cache');
                if (is_dir($cachePath)) {
                    $size = 0;
                    $files = new \RecursiveIteratorIterator(
                        new \RecursiveDirectoryIterator($cachePath)
                    );
                    foreach ($files as $file) {
                        if ($file->isFile()) {
                            $size += $file->getSize();
                        }
                    }
                    return $this->formatBytes($size);
                }
            }
            return 'Unknown';
        } catch (\Exception $e) {
            return 'Error';
        }
    }

    private function getTableSize($tableName)
    {
        try {
            $driver = config('database.default');
            if ($driver === 'mysql') {
                $result = DB::select("
                    SELECT 
                        ROUND(((data_length + index_length) / 1024 / 1024), 2) AS 'size_mb'
                    FROM information_schema.TABLES 
                    WHERE table_schema = ? AND table_name = ?
                ", [config('database.connections.' . $driver . '.database'), $tableName]);
                return isset($result[0]) ? $result[0]->size_mb . ' MB' : 'Unknown';
            }
            // SQLite and others: size via COUNT and page_size/pragmas is complex; return Unknown
            return 'Unknown';
        } catch (\Exception $e) {
            return 'Error';
        }
    }

    private function safeDiskMetric(\Closure $fn)
    {
        try {
            return $fn();
        } catch (\Throwable $e) {
            return 'Unknown';
        }
    }

    private function getLogSeverity($level)
    {
        $severities = [
            'emergency' => 5,
            'alert' => 5,
            'critical' => 4,
            'error' => 4,
            'warning' => 3,
            'notice' => 2,
            'info' => 1,
            'debug' => 1
        ];

        return $severities[$level] ?? 1;
    }
}