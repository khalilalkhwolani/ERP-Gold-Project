<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\AuthController;
use App\Http\Controllers\Api\PersonalAccessTokenController;
use App\Http\Controllers\Api\ReportController;
use App\Http\Controllers\Api\DeveloperApiController;

// Authentication routes
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:30,1');

Route::middleware('jwt.auth')->group(function () {
    // Auth endpoints
    Route::get('/me', [AuthController::class, 'me'])->middleware('throttle:60,1');
    Route::post('/logout', [AuthController::class, 'logout'])->middleware('throttle:30,1');

    // Personal Access Token endpoints
    Route::prefix('tokens')->group(function () {
        Route::post('/', [PersonalAccessTokenController::class, 'store'])->middleware('throttle:10,1');
        Route::get('/', [PersonalAccessTokenController::class, 'index'])->middleware('throttle:60,1');
        Route::delete('/{id}', [PersonalAccessTokenController::class, 'destroy'])->middleware('throttle:30,1');
        Route::get('/stats', [PersonalAccessTokenController::class, 'stats'])->middleware('throttle:60,1');
    });

    // Reports endpoints
    Route::prefix('reports')->group(function () {
        Route::get('/', [ReportController::class, 'index'])->middleware('throttle:60,1');
        Route::get('/{type}/generate', [ReportController::class, 'generate'])->middleware('throttle:10,1');
        Route::get('/{type}/export', [ReportController::class, 'export'])->middleware('throttle:5,1');
        Route::get('/{type}/preview', [ReportController::class, 'preview'])->middleware('throttle:30,1');
        Route::post('/{type}/schedule', [ReportController::class, 'schedule'])->middleware('throttle:5,1');
        Route::delete('/cache', [ReportController::class, 'clearCache'])->middleware('throttle:10,1');
        Route::get('/cache/stats', [ReportController::class, 'cacheStats'])->middleware('throttle:30,1');
        
        // LSP Testing endpoints
        Route::get('/test/lsp', [ReportController::class, 'testLSP'])->middleware('throttle:5,1');
        Route::get('/test/{type}/lsp', [ReportController::class, 'testSingleGenerator'])->middleware('throttle:10,1');
    });

    // أمثلة لمسارات API محمية مستقبلًا
    // Route::get('/transactions', [Api\TransactionController::class, 'index']);
});

// Developer Dashboard API Routes - مسارات لوحة المطور
Route::prefix('developer')->group(function () {
    // Health Check - فحص حالة النظام
    Route::get('health', [DeveloperApiController::class, 'getHealthCheck'])
        ->middleware('throttle:60,1');
    
    // System Information - معلومات النظام
    Route::get('system/overview', [DeveloperApiController::class, 'systemOverview'])
        ->middleware('throttle:30,1');
    
    // Database Status - حالة قاعدة البيانات
    Route::get('database/status', [DeveloperApiController::class, 'databaseStatus'])
        ->middleware('throttle:30,1');
    
    // Active Sessions - الجلسات النشطة
    Route::get('sessions/active', [DeveloperApiController::class, 'activeSessions'])
        ->middleware('throttle:30,1');
    
    // Recent Logs - السجلات الحديثة
    Route::get('logs/recent', [DeveloperApiController::class, 'recentLogs'])
        ->middleware('throttle:30,1');
    
    // Maintenance Operations - عمليات الصيانة
    Route::post('maintenance/cleanup', [DeveloperApiController::class, 'performCleanup'])
        ->middleware('throttle:10,1');
});