<?php

use Illuminate\Support\Facades\Route;
use Illuminate\Support\Facades\Auth;
use PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth;

// UI Controllers
use App\Http\Controllers\AuthController;
use App\Http\Controllers\System\CurrencyController;
use App\Http\Controllers\Inventory\CategoryController;
use App\Http\Controllers\System\RoleController;
use App\Http\Controllers\Accounting\AccountController;
use App\Http\Controllers\Payments\PaymentController;
use App\Http\Controllers\Accounting\TransactionController;
use App\Http\Controllers\Reports\ReportController;
use App\Http\Controllers\PurchaseController;
use App\Http\Controllers\SaleController;

use App\Http\Controllers\Reports\InventoryReportController;
use App\Http\Controllers\Reports\FinancialReportController;
use App\Http\Controllers\Payments\ReceiptController;
use App\Http\Controllers\Payments\DisbursementController;
use App\Http\Controllers\Payments\TransferController;
use App\Http\Controllers\System\CacheController;
use App\Http\Controllers\GoldPredictionWebController;

use App\Http\Controllers\Payments\PaymentsController;
use App\Http\Controllers\Payments\InvoicePaymentController;
use App\Http\Controllers\Accounting\CoaController;

use App\Http\Controllers\Api\Lookups\LookupController;
use App\Http\Controllers\Api\Inventory\InventoryItemsController;

/*
|--------------------------------------------------------------------------
| Public / Auth
|--------------------------------------------------------------------------
*/
Route::get('/', fn() => redirect()->route('dashboard'));

// API redirects for frontend compatibility
Route::prefix('api')->group(function () {
    Route::get('/currencies', [\App\Http\Controllers\Api\Lookups\ListCurrenciesController::class, '__invoke']);
    Route::get('/warehouses', [\App\Http\Controllers\Api\Lookups\ListWarehousesController::class, '__invoke']);
    Route::get('/cash-accounts', [\App\Http\Controllers\Api\Lookups\ListCashAccountsController::class, '__invoke']);
    Route::get('/accounts', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'accounts']);
    Route::get('/suppliers', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'suppliers']);
    Route::get('/customers', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'customers']);
    Route::get('/products', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'products']);
    Route::get('/categories', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'categories']);
    Route::get('/gold-prices', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'goldPrices']);
    Route::get('/default-cash-account', [\App\Http\Controllers\Api\Lookups\LookupController::class, 'defaultCashAccount']);
    Route::get('/inventory-items/search', [\App\Http\Controllers\Api\Inventory\InventoryItemSearchController::class, '__invoke']);
});

// Auth JWT endpoint - simplified
Route::get('/auth/jwt', function () {
    if (!Auth::check()) {
        return response()->json(['ok' => false, 'message' => 'Unauthenticated'], 401);
    }

    try {
        // محاولة إنشاء JWT token
        $user = Auth::user();

        // استخدام JWTAuth لإنشاء token
        if (class_exists('\PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth')) {
            $token = \PHPOpenSourceSaver\JWTAuth\Facades\JWTAuth::fromUser($user);

            return response()->json([
                'ok' => true,
                'token' => $token,
                'user' => [
                    'UserID' => $user->UserID,
                    'FullName' => $user->FullName,
                    'UserName' => $user->UserName ?? null,
                ]
            ]);
        }

        // إذا لم يكن JWT متاح، أرجع معلومات المستخدم فقط
        throw new \Exception('JWT not available');

    } catch (\Exception $e) {
        // في حالة فشل JWT، أرجع معلومات المستخدم فقط
        $user = Auth::user();
        return response()->json([
            'ok' => true,
            'user' => [
                'UserID' => $user->UserID,
                'FullName' => $user->FullName,
                'UserName' => $user->UserName ?? null,
            ]
        ]);
    }
})->name('auth.jwt');

Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');




Route::prefix('coa')->middleware('can:Manage_Accounts')->group(function () {
    Route::get('/', [AccountController::class, 'coa'])->name('coa.index');           // صفحة الدليل
    Route::get('/tree', [AccountController::class, 'tree'])->name('coa.tree');       // جذور الشجرة
    Route::get('/{account}/children', [AccountController::class, 'children'])->name('coa.children'); // أبناء
    Route::get('/create', [AccountController::class, 'createAccount'])->name('coa.create');          // زر إضافة حساب جديد
    Route::post('/', [AccountController::class, 'store'])->name('coa.store')->middleware('can:Accounts_Create');


    // Rename routes to avoid name collision with coa.index above
    Route::get('/coa', [CoaController::class, 'index'])->name('coa.admin.index');
    Route::get('/coa/tree', [CoaController::class, 'tree'])->name('coa.admin.tree');
    Route::get('/coa/{id}/children', [CoaController::class, 'children'])->name('coa.admin.children');
    Route::post('/coa', [CoaController::class, 'store']);
    Route::get('/coa/{id}', [CoaController::class, 'show']);
    Route::patch('/coa/{id}', [CoaController::class, 'update']);
    Route::delete('/coa/{id}', [CoaController::class, 'destroy']);
});

Route::get('/accounts/search', [AccountController::class, 'search'])
    ->name('accounts.search')
    ->middleware('can:Manage_Accounts');
/*
|--------------------------------------------------------------------------
| Protected UI
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // Gold Price Predictions Routes
    Route::prefix('gold-predictions')->name('gold-predictions.')->middleware('auth')->group(function () {
        Route::get('/', [GoldPredictionWebController::class, 'index'])->name('index');
        Route::get('/dashboard', [GoldPredictionWebController::class, 'dashboard'])->name('dashboard');
        Route::get('/pricing-integration', function () {
            return view('gold-predictions.pricing-integration');
        })->name('pricing-integration');

        // AJAX endpoints for pricing integration
        Route::get('/ajax/price-suggestions', [GoldPredictionWebController::class, 'getPriceSuggestions'])->name('ajax.price-suggestions');
        Route::post('/ajax/convert-predictions', [GoldPredictionWebController::class, 'convertPredictions'])->name('ajax.convert-predictions');
        Route::post('/ajax/apply-suggestions', [GoldPredictionWebController::class, 'applySuggestions'])->name('ajax.apply-suggestions');
    });

    // Pricing endpoints (مثال لسعر الذهب)
    // Route::get('/pricing/gold-price', [\App\Http\Controllers\PricingController::class, 'goldPrice'])
    //     ->name('pricing.gold_price')
    //     ->middleware('can:Access_Transactions');

    /*
    |--------------------------------------------------------------------------
    | APIs (same-origin, session auth) تُستخدم من صفحات الواجهة
    |--------------------------------------------------------------------------
    */
    Route::prefix('api')->middleware(['web', 'auth'])->group(function () {
        // Lookups
        Route::get('/currencies', [LookupController::class, 'currencies']);
        Route::get('/warehouses', [LookupController::class, 'warehouses']);
        Route::get('/cash-accounts', [LookupController::class, 'cashAccounts']); // تأكد أن الدالة تُرجع فقط is_group=0

        // Inventory items live search (Select2) — تُعيد مصفوفة عناصر مباشرة
        Route::get('/inventory-items/search', [InventoryItemsController::class, 'search']);
    });

    Route::prefix('payments')->name('payments.')->middleware('can:Payments_Create')->group(function () {
        Route::get('/', [PaymentController::class, 'index'])->name('index');            // payments.index

        // إضافة دفعة مرتبطة بفاتورة
        Route::get('/create', [PaymentController::class, 'create'])->name('create');
        Route::get('/transfer/create', [PaymentController::class, 'createTransfer'])->name('transfer.create');
        Route::get('/create-for-invoice', [PaymentController::class, 'createForInvoice'])->name('create-for-invoice');
        Route::post('/store', [PaymentController::class, 'store'])->name('store');

        Route::get('/receipt/create', [PaymentsController::class, 'createReceipt'])->name('receipt.create');
        Route::post('/receipt', [PaymentsController::class, 'storeReceipt'])->name('receipt.store');

        Route::get('/payment/create', [PaymentsController::class, 'createPayment'])->name('payment.create');
        Route::post('/payment', [PaymentsController::class, 'storePayment'])->name('payment.store');

        // APIs اختيارية
        Route::get('/api/statistics', [PaymentController::class, 'getStatisticsApi'])->name('api.statistics');
        Route::get('/api/remaining-amount', [PaymentController::class, 'apiGetRemainingAmount'])->name('api.remaining-amount');
        Route::get('/api/search-accounts', [PaymentsController::class, 'searchAccounts'])->name('api.search_accounts');
        Route::get('/api/cash-accounts', [PaymentsController::class, 'getCashAccounts'])->name('api.cash_accounts');
        Route::get('/api/currencies', [PaymentsController::class, 'getCurrencies'])->name('api.currencies');
        Route::get('/api/stats', [PaymentsController::class, 'getStats'])->name('api.stats');
        // API: بحث المدفوعات لإظهار الجداول في صفحات الإنشاء
        Route::get('/api/search', [PaymentsController::class, 'search'])->name('api.search');

        // عرض/تعديل/طباعة سند
        Route::get('/{id}', [PaymentsController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [PaymentsController::class, 'edit'])->name('edit');
        Route::get('/{id}/print', [PaymentsController::class, 'print'])->name('print');
        Route::put('/{id}', [PaymentsController::class, 'update'])->name('update');
        Route::delete('/{id}', [PaymentsController::class, 'destroy'])->name('destroy');
    });

    // نظام مدفوعات الفواتير الجديد
    Route::prefix('invoice-payments')->name('invoice-payments.')->middleware(['auth', 'can:Payments_Create'])->group(function () {
        Route::get('/', [InvoicePaymentController::class, 'index'])->name('index');
        Route::post('/store', [InvoicePaymentController::class, 'store'])->name('store');
        Route::get('/invoice-data', [InvoicePaymentController::class, 'getInvoiceData'])->name('invoice-data');
        Route::get('/payment-history', [InvoicePaymentController::class, 'getInvoicePaymentHistory'])->name('payment-history');
        Route::delete('/delete-payment', [InvoicePaymentController::class, 'deletePayment'])->name('delete-payment');

        // API endpoints
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/cash-accounts', [InvoicePaymentController::class, 'getCashAccounts'])->name('cash-accounts');
            Route::get('/currencies', [InvoicePaymentController::class, 'getCurrencies'])->name('currencies');
            Route::get('/search-invoices', [InvoicePaymentController::class, 'searchOpenInvoices'])->name('search-invoices');
            Route::get('/statistics', [InvoicePaymentController::class, 'getPaymentStatistics'])->name('statistics');
        });
    });

    // Aliases قصيرة باسم receipts.* للاستخدامات القديمة
    Route::middleware(['auth', 'can:Payments_Create'])->group(function () {
        // Index + Create/Store
        Route::get('/receipts', [PaymentsController::class, 'index'])->name('receipts.index');
        Route::get('/receipts/create', [PaymentsController::class, 'createReceipt'])->name('receipts.create');
        Route::post('/receipts', [PaymentsController::class, 'storeReceipt'])->name('receipts.store');

        // Show/Edit/Print/Update/Destroy
        Route::get('/receipts/{id}', [PaymentsController::class, 'show'])->name('receipts.show');
        Route::get('/receipts/{id}/edit', [PaymentsController::class, 'edit'])->name('receipts.edit');
        Route::get('/receipts/{id}/print', [PaymentsController::class, 'print'])->name('receipts.print');
        Route::put('/receipts/{id}', [PaymentsController::class, 'update'])->name('receipts.update');
        Route::delete('/receipts/{id}', [PaymentsController::class, 'destroy'])->name('receipts.destroy');
    });

    /*
    |--------------------------------------------------------------------------
    | Purchases (فواتير الشراء)
    |--------------------------------------------------------------------------
    */
    // فواتير الشراء
    Route::prefix('purchases')->name('purchases.')->middleware('auth')->group(function () {
        Route::get('/', [PurchaseController::class, 'index'])->name('index');
        Route::get('/create', fn() => redirect()->route('purchases.create-supplier'))->name('create');
        Route::get('/create-supplier', [PurchaseController::class, 'createSupplier'])->name('create-supplier');
        Route::get('/create-customer', [PurchaseController::class, 'createCustomer'])->name('create-customer');
        Route::post('/', [PurchaseController::class, 'storeSupplier'])->name('store-supplier');
        Route::post('/customer', [PurchaseController::class, 'storeCustomer'])->name('store-customer');
        Route::get('/{id}', [PurchaseController::class, 'show'])->name('show');
        Route::get('/{id}/edit', [PurchaseController::class, 'edit'])->name('edit');
        Route::put('/{id}', [PurchaseController::class, 'update'])->name('update');
        Route::delete('/{id}', [PurchaseController::class, 'destroy'])->name('destroy');
    });


    /*
    |--------------------------------------------------------------------------
    | Sales (فواتير المبيعات)
    |--------------------------------------------------------------------------
    */
    Route::get('/sales', [SaleController::class, 'index'])->name('sales.index')->middleware('can:View_Sales_Report');
    /*
    |--------------------------------------------------------------------------
    | Inventory Items (new flow)
    |--------------------------------------------------------------------------
    */
    Route::prefix('inventory/items')->name('inventory.items.')->group(function () {
        Route::get('/', [\App\Http\Controllers\Inventory\InventoryListController::class, 'index'])->name('index');
        Route::get('/create', [\App\Http\Controllers\Inventory\InventoryItemController::class, 'create'])->name('create')->middleware('can:Inventory_Create');
        Route::get('/{id}', [\App\Http\Controllers\Inventory\InventoryListController::class, 'show'])->name('show');
        Route::post('/', [\App\Http\Controllers\Inventory\InventoryItemController::class, 'store'])->name('store')->middleware('can:Inventory_Create');
        Route::put('/{id}', [\App\Http\Controllers\Inventory\InventoryItemController::class, 'update'])->name('update')->middleware('can:Inventory_Create');
        Route::delete('/{id}', [\App\Http\Controllers\Inventory\InventoryItemController::class, 'destroy'])->name('destroy')->middleware('can:Inventory_Create');
    });

    // items search helper
    Route::get('/items/search', [\App\Http\Controllers\Inventory\InventoryListController::class, 'search'])->name('items.search');

    // shortcut
    Route::get('/items/create', fn() => redirect()->route('inventory.items.create'))->name('items.create')->middleware('can:Inventory_Create');

    /*
    |--------------------------------------------------------------------------
    | Accounts / COA
    |--------------------------------------------------------------------------
    */
    Route::get('/coa', [AccountController::class, 'coa'])->name('coa.index')->middleware('can:Manage_Accounts');
    Route::get('/coa/tree', [AccountController::class, 'tree'])->name('coa.tree')->middleware('can:Manage_Accounts');
    Route::get('/coa/{account}/children', [AccountController::class, 'children'])->name('coa.children')->middleware('can:Manage_Accounts');
    Route::post('/coa', [AccountController::class, 'store'])->name('coa.store')->middleware('can:Manage_Accounts');


    /*
    |--------------------------------------------------------------------------
    | Reports
    |--------------------------------------------------------------------------
    */
    Route::get('/reports', [ReportController::class, 'dashboard'])->name('reports.index')->middleware('can:View_Financial_Reports');

    // Inventory Reports
    Route::get('/reports/inventory', [InventoryReportController::class, 'current'])->name('reports.inventory')->middleware('can:View_Inventory_Stock');
    Route::get('/reports/inventory-stock', [InventoryReportController::class, 'stockReport'])->name('reports.inventory_stock')->middleware('can:View_Inventory_Stock');
    Route::get('/reports/item-movement', [InventoryReportController::class, 'movement'])->name('reports.item_movement')->middleware('can:View_Inventory_Movement');
    Route::get('/reports/inventory-movement', [InventoryReportController::class, 'movementReport'])->name('reports.inventory_movement')->middleware('can:View_Inventory_Movement');

    // Financial Reports
    Route::get('/reports/profit-loss', [FinancialReportController::class, 'profitLoss'])->name('reports.profit_loss')->middleware('can:View_Financial_Reports');
    Route::get('/reports/income-statement', [FinancialReportController::class, 'incomeStatement'])->name('reports.income-statement')->middleware('can:View_Income_Statement');
    Route::get('/reports/trial-balance', [FinancialReportController::class, 'trialBalance'])->name('reports.trial_balance')->middleware('can:View_Trial_Balance');
    Route::get('/reports/sales', [FinancialReportController::class, 'salesReport'])->name('reports.sales')->middleware('can:View_Sales_Report');
    Route::get('/reports/sales-by-product', [ReportController::class, 'productSales'])->name('reports.sales_by_product')->middleware('can:View_Sales_By_Product');
    Route::get('/reports/sales-by-customer', [ReportController::class, 'customerSales'])->name('reports.sales_by_customer')->middleware('can:View_Sales_By_Customer');
    Route::get('/reports/sales-profit', [FinancialReportController::class, 'salesProfitReport'])->name('reports.sales_profit')->middleware('can:View_Sales_Profit');
    Route::get('/reports/account-statement/{accountId?}', [ReportController::class, 'accountStatement'])->name('reports.account_statement')->middleware('can:View_Account_Statement');
    Route::get('/reports/accounts-summary', [FinancialReportController::class, 'accountsSummary'])->name('reports.accounts_summary')->middleware('can:View_Accounts_Summary');
    Route::get('/reports/accounts-summary/export', [FinancialReportController::class, 'exportAccountsSummary'])->name('reports.accounts_summary.export')->middleware('can:View_Accounts_Summary');

    /*
    |--------------------------------------------------------------------------
    | Settings
    |--------------------------------------------------------------------------
    */
    Route::get('/settings', fn() => view('settings'))->name('settings')->middleware('can:Manage_Settings');

    // Backward-compatible alias for legacy references
    Route::get('/users', [\App\Http\Controllers\System\UserManagementController::class, 'index'])
        ->name('users.list')
        ->middleware('can:Manage_Settings');

    Route::prefix('settings')->name('settings.')->middleware('can:Manage_Settings')->group(function () {
        Route::get('sessions', [\App\Http\Controllers\System\SessionController::class, 'index'])->name('sessions');
        Route::delete('sessions/{id}', [\App\Http\Controllers\System\SessionController::class, 'destroy'])->name('sessions.destroy');
        Route::resource('currencies', CurrencyController::class);
        Route::resource('categories', CategoryController::class);

        // Product Types (CategoryType = ProductType)
        Route::prefix('product-types')->name('product_types.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Settings\ProductTypeController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Settings\ProductTypeController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Settings\ProductTypeController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [\App\Http\Controllers\Settings\ProductTypeController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\Settings\ProductTypeController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Settings\ProductTypeController::class, 'destroy'])->name('destroy');
        });

        Route::resource('roles', RoleController::class)->only(['index', 'create', 'store', 'edit', 'update']);

        // Product Templates (settings/products)
        Route::prefix('products')->name('products.')->group(function () {
            Route::get('/', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'index'])->name('index');
            Route::get('/create', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'create'])->name('create');
            Route::post('/', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'store'])->name('store');
            Route::get('/{id}/edit', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'edit'])->name('edit');
            Route::put('/{id}', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'update'])->name('update');
            Route::delete('/{id}', [\App\Http\Controllers\Settings\ProductTemplateController::class, 'destroy'])->name('destroy');
        });

        // Exchange Rates Policies
        Route::get('exchange-rates', [\App\Http\Controllers\Settings\ExchangeRateController::class, 'index'])->name('exchange_rates.index');
        Route::post('exchange-rates/save', [\App\Http\Controllers\Settings\ExchangeRateController::class, 'save'])->name('exchange_rates.save');

        // Gold Prices Management
        Route::get('gold-prices', [\App\Http\Controllers\Settings\GoldPriceController::class, 'index'])->name('gold_prices.index')->middleware('can:manage_gold_prices');
        Route::post('gold-prices/save', [\App\Http\Controllers\Settings\GoldPriceController::class, 'save'])->name('gold_prices.save')->middleware('can:manage_gold_prices');

        // User Management Routes (Settings section)
        Route::get('users', [\App\Http\Controllers\System\UserManagementController::class, 'index'])->name('users');
        Route::post('users', [\App\Http\Controllers\System\UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{id}', [\App\Http\Controllers\System\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('users/{id}', [\App\Http\Controllers\System\UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{id}/activate', [\App\Http\Controllers\System\UserManagementController::class, 'activate'])->name('users.activate');
        Route::post('users/{id}/deactivate', [\App\Http\Controllers\System\UserManagementController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{id}/reset-password', [\App\Http\Controllers\System\UserManagementController::class, 'resetPassword'])->name('users.reset');
    });

    /*
    |--------------------------------------------------------------------------
    | Cache Management (Admin)
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin/cache')->name('admin.cache.')->middleware(['can:Manage_Settings'])->group(function () {
        Route::get('/', [CacheController::class, 'dashboard'])->name('dashboard');
        Route::post('/warm-up', [CacheController::class, 'warmUp'])->name('warm_up');
        Route::post('/clear', [CacheController::class, 'clear'])->name('clear');
        Route::get('/stats', [CacheController::class, 'stats'])->name('stats');
        Route::get('/search', [CacheController::class, 'search'])->name('search');
    });

    /*
    |--------------------------------------------------------------------------
    | Admin / Users
    |--------------------------------------------------------------------------
    */
    Route::prefix('admin')->name('admin.')->middleware(['can:Manage_Settings'])->group(function () {
        Route::get('users', [\App\Http\Controllers\System\UserManagementController::class, 'index'])->name('users');
        Route::post('users', [\App\Http\Controllers\System\UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{id}', [\App\Http\Controllers\System\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('users/{id}', [\App\Http\Controllers\System\UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{id}/activate', [\App\Http\Controllers\System\UserManagementController::class, 'activate'])->name('users.activate');
        Route::post('users/{id}/deactivate', [\App\Http\Controllers\System\UserManagementController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{id}/reset-password', [\App\Http\Controllers\System\UserManagementController::class, 'resetPassword'])->name('users.reset');

        // Trial Balance Validation
        Route::get('trial-balance-validation', [\App\Http\Controllers\Accounting\TrialBalanceValidationController::class, 'index'])->name('trial_balance_validation');
        Route::post('trial-balance-validation/fix-opening-balances', [\App\Http\Controllers\Accounting\TrialBalanceValidationController::class, 'fixOpeningBalances'])->name('trial_balance_validation.fix_opening_balances');
        Route::post('trial-balance-validation/recalculate-balances', [\App\Http\Controllers\Accounting\TrialBalanceValidationController::class, 'recalculateBalances'])->name('trial_balance_validation.recalculate_balances');
    });

    /*
    |--------------------------------------------------------------------------
    | API Routes for Frontend
    |--------------------------------------------------------------------------
    */
    Route::prefix('api')->group(function () {
        // Customers API (commented out - CustomersController doesn't exist)
        // Route::get('/customers/search', [CustomersController::class, 'search']);
        // Route::post('/customers', [CustomersController::class, 'store']);

        Route::get('/currencies', [LookupController::class, 'currencies']);
        Route::get('/cash-accounts', [LookupController::class, 'cashAccounts']);
        Route::get('/inventory-items/search', [InventoryItemsController::class, 'search']);
        Route::get('/customers', [LookupController::class,'customers']);
    });

    /* 
    |--------------------------------------------------------------------------
    | System Tools (للمطورين/المديرين)
    |--------------------------------------------------------------------------
    */
    Route::prefix('tools')->name('tools.')->middleware('can:Manage_Settings')->group(function () {
        Route::get('/', fn() => redirect('/tools/index.html'))->name('index');
        Route::get('health', fn() => response()->file(base_path('tools/system/health_check.php')))->name('health');
        Route::get('sessions', fn() => response()->file(base_path('tools/sessions/monitor_sessions.php')))->name('sessions');
        Route::get('jwt', fn() => response()->file(base_path('tools/jwt/jwt_test.php')))->name('jwt');
    });





    /*
    |--------------------------------------------------------------------------
    | Development & Testing Routes
    |--------------------------------------------------------------------------
    */
    // صفحة اختبار التنبيهات (للتطوير فقط)
    Route::get('/test-notifications', function () {
        return view('test-notifications');
    })->middleware('auth')->name('test.notifications');

    /*
    |--------------------------------------------------------------------------
    | Receipt Vouchers Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('receipt-vouchers')->name('receipt-vouchers.')->group(function () {
        Route::get('/', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'show'])->name('show');
        Route::put('/{id}', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/post', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'post'])->name('post');
        Route::post('/{id}/unpost', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'unpost'])->name('unpost');

        // API Routes
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/vouchers', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'getVouchers'])->name('vouchers');
            Route::get('/statistics', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'getStatistics'])->name('statistics');
            Route::get('/cash-accounts', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'getCashAccounts'])->name('cash-accounts');
            Route::get('/currencies', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'getCurrencies'])->name('currencies');
            Route::get('/search-accounts', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'searchAccounts'])->name('search-accounts');
            Route::get('/generate-number', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'generateVoucherNumber'])->name('generate-number');
            Route::get('/check-balance', [App\Http\Controllers\Payments\ReceiptVoucherController::class, 'checkAccountBalance'])->name('check-balance');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Payment Vouchers Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('payment-vouchers')->name('payment-vouchers.')->group(function () {
        Route::get('/', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'show'])->name('show');
        Route::get('/{id}/print', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'print'])->name('print');
        Route::put('/{id}', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/post', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'post'])->name('post');
        Route::post('/{id}/unpost', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'unpost'])->name('unpost');

        // API Routes
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/vouchers', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'getVouchers'])->name('vouchers');
            Route::get('/statistics', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'getStatistics'])->name('statistics');
            Route::get('/cash-accounts', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'getCashAccounts'])->name('cash-accounts');
            Route::get('/currencies', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'getCurrencies'])->name('currencies');
            Route::get('/search-accounts', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'searchAccounts'])->name('search-accounts');
            Route::get('/next-voucher-number', [App\Http\Controllers\Payments\PaymentVoucherController::class, 'getNextVoucherNumber'])->name('next-voucher-number');
        });
    });

    /*
    |--------------------------------------------------------------------------
    | Transfer Vouchers Routes
    |--------------------------------------------------------------------------
    */
    Route::prefix('transfer-vouchers')->name('transfer-vouchers.')->group(function () {
        Route::get('/', [App\Http\Controllers\Payments\TransferVoucherController::class, 'index'])->name('index');
        Route::post('/', [App\Http\Controllers\Payments\TransferVoucherController::class, 'store'])->name('store');
        Route::get('/{id}', [App\Http\Controllers\Payments\TransferVoucherController::class, 'show'])->name('show');
        Route::put('/{id}', [App\Http\Controllers\Payments\TransferVoucherController::class, 'update'])->name('update');
        Route::delete('/{id}', [App\Http\Controllers\Payments\TransferVoucherController::class, 'destroy'])->name('destroy');
        Route::post('/{id}/post', [App\Http\Controllers\Payments\TransferVoucherController::class, 'post'])->name('post');
        Route::post('/{id}/unpost', [App\Http\Controllers\Payments\TransferVoucherController::class, 'unpost'])->name('unpost');

        // API Routes
        Route::prefix('api')->name('api.')->group(function () {
            Route::get('/vouchers', [App\Http\Controllers\Payments\TransferVoucherController::class, 'getVouchers'])->name('vouchers');
            Route::get('/statistics', [App\Http\Controllers\Payments\TransferVoucherController::class, 'getStatistics'])->name('statistics');
            Route::get('/cash-accounts', [App\Http\Controllers\Payments\TransferVoucherController::class, 'getCashAccounts'])->name('cash-accounts');
            Route::get('/currencies', [App\Http\Controllers\Payments\TransferVoucherController::class, 'getCurrencies'])->name('currencies');
            Route::get('/search-accounts', [App\Http\Controllers\Payments\TransferVoucherController::class, 'searchAccounts'])->name('search-accounts');
            Route::get('/generate-number', [App\Http\Controllers\Payments\TransferVoucherController::class, 'generateVoucherNumber'])->name('generate-number');
            Route::get('/check-balance', [App\Http\Controllers\Payments\TransferVoucherController::class, 'checkAccountBalance'])->name('check-balance');
        });
    });


});
