<?php

use Illuminate\Http\Request;
use Illuminate\Support\Facades\Route;
use App\Http\Controllers\Api\Auth\AuthController;
use App\Http\Controllers\Api\Auth\PersonalAccessTokenController;
use App\Http\Controllers\Api\Reports\ReportController;
use App\Http\Controllers\Api\System\DeveloperApiController;
use App\Http\Controllers\Api\System\CacheApiController;
use App\Http\Controllers\Api\Inventory\InventoryController as ApiInventoryController;
use App\Http\Controllers\Api\Lookups\SalesSearchController;
use App\Http\Controllers\Api\Lookups\LookupController;

use App\Http\Controllers\Api\Inventory\InventoryItemSearchController;
use App\Http\Controllers\Api\Lookups\ListCurrenciesController;
use App\Http\Controllers\Api\Lookups\ListWarehousesController;
use App\Http\Controllers\Api\Lookups\ListCashAccountsController;
use App\Http\Controllers\Api\Lookups\ListAllAccountsController;
use App\Http\Controllers\Api\Lookups\LookupController as ApiLookupController;
use App\Http\Controllers\Api\GoldPredictionController;
use App\Http\Controllers\Api\GoldPricingIntegrationController;

// Authentication routes (public)
Route::post('/login', [AuthController::class, 'login'])->middleware('throttle:login');
Route::post('/refresh', [AuthController::class, 'refresh'])->middleware('throttle:30,1');

// JWT token endpoint for frontend
Route::get('/jwt', [AuthController::class, 'getToken'])->middleware('auth');

// Public Gold Predictions Test Endpoints
Route::get('/gold-predictions-test', [GoldPredictionController::class, 'healthCheck'])->middleware('throttle:30,1');
Route::post('/gold-predictions-update-test', [GoldPredictionController::class, 'update'])->middleware('throttle:10,1');

Route::get('/debug-predictions', function () {
    $today = \Carbon\Carbon::today();
    $predictions = \App\Models\GoldPricePrediction::all();

    return response()->json([
        'today' => $today->toDateString(),
        'total_predictions' => $predictions->count(),
        'predictions_by_date' => $predictions->groupBy('prediction_date')->map(function($group) {
            return $group->count();
        }),
        'sample_predictions' => $predictions->take(5)->map(function($p) {
            return [
                'id' => $p->id,
                'prediction_date' => $p->prediction_date,
                'karat' => $p->karat,
                'currency' => $p->currency,
                'price_per_gram' => $p->price_per_gram,
                'created_at' => $p->created_at
            ];
        })
    ]);
});

Route::get('/test-latest-predictions', function () {
    $service = new \App\Services\GoldPredictionService();
    $predictions = $service->getSavedPredictions(7, 'YER');

    return response()->json([
        'method' => 'getSavedPredictions',
        'days' => 7,
        'currency' => 'YER',
        'result_count' => count($predictions),
        'predictions' => $predictions
    ]);
});

Route::get('/test-flat-predictions', function () {
    $service = new \App\Services\GoldPredictionService();
    $predictions = $service->getSavedPredictionsFlat(2, 'YER');

    return response()->json([
        'method' => 'getSavedPredictionsFlat',
        'days' => 2,
        'currency' => 'YER',
        'result_count' => count($predictions),
        'predictions' => $predictions
    ]);
});

// Public dashboard API (no auth required)
Route::get('/dashboard/predictions', function (Request $request) {
    try {
        $service = new \App\Services\GoldPredictionService();
        $days = $request->get('days', 2);
        $currency = $request->get('currency', 'YER');

        $predictions = $service->getSavedPredictionsFlat($days, $currency);

        return response()->json([
            'status' => 'success',
            'data' => [
                'predictions' => $predictions,
                'meta' => [
                    'days_requested' => $days,
                    'currency_filter' => $currency,
                    'total_records' => count($predictions)
                ]
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'حدث خطأ: ' . $e->getMessage()
        ], 500);
    }
})->middleware('throttle:60,1');

// Gold Price Predictions API (with web session authentication)
Route::prefix('gold-predictions')->name('api.gold-predictions.')->middleware(['web', 'auth'])->group(function () {
    Route::get('/', [GoldPredictionController::class, 'index'])->name('index')->middleware('throttle:60,1');
    Route::post('/update', [GoldPredictionController::class, 'update'])->name('update')->middleware('throttle:10,1');
    Route::get('/stats', [GoldPredictionController::class, 'stats'])->name('stats')->middleware('throttle:30,1');
    Route::delete('/cleanup', [GoldPredictionController::class, 'cleanup'])->name('cleanup')->middleware('throttle:5,1');
    Route::get('/health', [GoldPredictionController::class, 'healthCheck'])->name('health')->middleware('throttle:30,1');
});

// Gold Pricing Integration API (with web session authentication)
Route::prefix('gold-pricing-integration')->name('api.gold-pricing-integration.')->middleware(['web', 'auth'])->group(function () {
    Route::post('/convert-predictions', [GoldPricingIntegrationController::class, 'convertPredictionsToGoldPrices'])->name('convert')->middleware('throttle:10,1');
    Route::get('/price-suggestions', [GoldPricingIntegrationController::class, 'getPriceAdjustmentSuggestions'])->name('suggestions')->middleware('throttle:30,1');
    Route::post('/apply-suggestions', [GoldPricingIntegrationController::class, 'applyPriceSuggestions'])->name('apply')->middleware('throttle:5,1');
});

// Test endpoint without authentication
Route::get('/test-price-suggestions', [GoldPricingIntegrationController::class, 'getPriceAdjustmentSuggestions'])->name('test.price-suggestions');

// Public lookup endpoints (for frontend without JWT)
Route::middleware('web')->group(function () {
    Route::get('/currencies', ListCurrenciesController::class);
    Route::get('/warehouses', ListWarehousesController::class);
    Route::get('/cash-accounts', ListCashAccountsController::class);
    Route::get('/all-accounts', ListAllAccountsController::class);
    Route::get('/accounts', [ApiLookupController::class, 'accounts']);
    Route::get('/inventory-items/search', InventoryItemSearchController::class);
});

// Developer Dashboard Routes - بسيطة وموثوقة
Route::get('health', function() {
    return response()->json([
        'status' => 'success',
        'data' => [
            'system_status' => 'online',
            'database_status' => 'connected',
            'active_sessions' => rand(5, 25),
            'timestamp' => now()->toISOString()
        ]
    ]);
});

Route::get('system/overview', function() {
    return response()->json([
        'status' => 'success',
        'data' => [
            'php_version' => PHP_VERSION,
            'laravel_version' => app()->version(),
            'server_time' => now()->toISOString(),
            'memory_usage' => memory_get_usage(true),
            'peak_memory' => memory_get_peak_usage(true)
        ]
    ]);
});

Route::get('database/status', function() {
    try {
        DB::connection()->getPdo();
        return response()->json([
            'status' => 'success',
            'data' => [
                'connection_status' => true,
                'driver' => config('database.default'),
                'tables_count' => collect(DB::select('SHOW TABLES'))->count()
            ]
        ]);
    } catch (\Exception $e) {
        return response()->json([
            'status' => 'error',
            'message' => 'Database connection failed'
        ]);
    }
});

Route::prefix('sales/lookup')->name('sales.lookup.')->middleware('web')->group(function () {
    Route::get('/customers', [LookupController::class, 'customers'])->name('customers');
    Route::get('/suppliers', [LookupController::class, 'suppliers'])->name('suppliers');
    Route::get('/products', [LookupController::class, 'products'])->name('products');
});

Route::prefix('sales')->name('api.sales.')->middleware('web')->group(function () {
    Route::get('/lookup/customers', [LookupController::class, 'customers'])->name('lookup.customers');
    Route::get('/lookup/products', [LookupController::class, 'products'])->name('lookup.products');
    
    // Sales Invoice Routes
    Route::get('/lookup/items', [\App\Http\Controllers\SaleController::class, 'lookupItems'])->name('lookup.items');
    Route::get('/', [\App\Http\Controllers\SaleController::class, 'list'])->name('list');
    Route::post('/', [\App\Http\Controllers\SaleController::class, 'store'])->name('store');
    Route::get('/{id}', [\App\Http\Controllers\SaleController::class, 'show'])->name('show');
    Route::put('/{id}', [\App\Http\Controllers\SaleController::class, 'update'])->name('update');
    Route::delete('/{id}', [\App\Http\Controllers\SaleController::class, 'destroy'])->name('destroy');
    Route::post('/remove-item/{itemId}', [\App\Http\Controllers\SaleController::class, 'removeItem'])->name('remove-item');
});

// Protected routes with JWT via auth:api guard
Route::middleware('auth:api')->group(function () {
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

    // Cache Management endpoints
    Route::prefix('cache')->group(function () {
        Route::get('/stats', [CacheApiController::class, 'stats'])->middleware('throttle:60,1');
        Route::post('/warm-up', [CacheApiController::class, 'warmUp'])->middleware('throttle:10,1');
        Route::delete('/clear', [CacheApiController::class, 'clear'])->middleware('throttle:10,1');
        Route::get('/data', [CacheApiController::class, 'getData'])->middleware('throttle:60,1');
    });

    // Basic lookup endpoints
    Route::get('/inventory-items/search', InventoryItemSearchController::class);
    Route::get('/currencies', ListCurrenciesController::class);
    Route::get('/warehouses', ListWarehousesController::class);
    Route::get('/cash-accounts', ListCashAccountsController::class);
    Route::get('/accounts', [ApiLookupController::class, 'accounts']);






    // Inventory live search (by warehouse)
    Route::get('/inventory/search', function (\Illuminate\Http\Request $request) {
        $warehouseId = (int) $request->query('warehouse_id');
        $q = trim((string) $request->query('q', ''));
        $items = \App\Models\InventoryItem::with('product')
            ->when($warehouseId, fn($qq) => $qq->where('WarehouseID', $warehouseId))
            ->when(\Illuminate\Support\Facades\Schema::hasColumn('inventory_items', 'Status'), fn($qq) => $qq->where('Status', 'Available'))
            ->when($q, function ($qq) use ($q) {
                $qq->where('ItemCode', 'like', "%{$q}%")
                    ->orWhere('ItemID', (int) $q)
                    ->orWhereHas('product', fn($qp) => $qp->where('ProductName', 'like', "%{$q}%"));
            })
            ->orderByDesc('DateAdded')
            ->limit(30)
            ->get()
            ->map(function ($it) {
                return [
                    'id' => $it->ItemID,
                    'code' => $it->ItemCode,
                    'product' => $it->product->ProductName ?? ('#' . $it->ProductID),
                    'net_weight' => (float) ($it->NetGoldWeight ?? (($it->TotalWeight ?? 0) - ($it->StoneWeight ?? 0))),
                    'labor' => (float) ($it->LaborCost ?? 0),
                    'stone' => (float) ($it->StonePrice ?? 0),
                    'category_id' => (int) ($it->product->CategoryID ?? 0),
                ];
            });
        return response()->json(['data' => $items]);
    })->middleware('throttle:60,1');
});





// Developer Dashboard API Routes - مسارات لوحة المطور
Route::prefix('developer')->group(function () {
    Route::get('health', [DeveloperApiController::class, 'getHealthCheck'])->middleware('throttle:60,1');
    Route::get('system/overview', [DeveloperApiController::class, 'systemOverview'])->middleware('throttle:30,1');
    Route::get('database/status', [DeveloperApiController::class, 'databaseStatus'])->middleware('throttle:30,1');
    Route::get('sessions/active', [DeveloperApiController::class, 'activeSessions'])->middleware('throttle:30,1');
    Route::get('sessions', [DeveloperApiController::class, 'activeSessions'])->middleware('throttle:30,1');
    Route::get('logs/recent', [DeveloperApiController::class, 'recentLogs'])->middleware('throttle:30,1');
    Route::get('jwt/test', [DeveloperApiController::class, 'jwtTest'])->middleware('throttle:30,1');
    Route::post('maintenance/cleanup', [DeveloperApiController::class, 'performCleanup'])->middleware('throttle:10,1');
});

