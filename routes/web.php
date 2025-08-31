<?php

use Illuminate\Support\Facades\Route;
use App\Http\Controllers\AuthController;
use App\Http\Controllers\CurrencyController;
use App\Http\Controllers\CategoryController;
use App\Http\Controllers\RoleController;
use App\Http\Controllers\AccountController;
use App\Http\Controllers\PaymentController;
use App\Http\Controllers\TransactionController;
use App\Http\Controllers\ReportController;
use App\Http\Controllers\ExchangeRateController;

Route::get('/', fn () => redirect()->route('dashboard'));

// Auth routes
Route::get('/login', [AuthController::class, 'showLogin'])->name('login');
Route::post('/login', [AuthController::class, 'login'])->name('login.post')->middleware('throttle:login');
Route::post('/logout', [AuthController::class, 'logout'])->name('logout');

// Protected routes (only what appears in the UI)
Route::middleware('auth')->group(function () {
    Route::get('/dashboard', [AuthController::class, 'dashboard'])->name('dashboard');

    // Main sections
    // Transactions


Route::get('/transactions', [TransactionController::class, 'index'])->name('transactions.index')->middleware('can:Access_Transactions');

Route::get('/transactions/create/sale', [TransactionController::class, 'createSale'])->name('transactions.create.sale')->middleware('can:Create_Sale_Invoice');
Route::get('/transactions/create/purchase', [TransactionController::class, 'createPurchase'])->name('transactions.create.purchase')->middleware('can:Create_Purchase_Invoice');

Route::post('/transactions', [TransactionController::class, 'store'])->name('transactions.store')->middleware('can:Transactions_Create');
Route::delete('/transactions/{id}', [TransactionController::class, 'destroy'])->name('transactions.destroy')->middleware('can:Transactions_Delete');

Route::get('/transactions/{id}', [TransactionController::class, 'show'])->name('transactions.show')->middleware('can:Access_Transactions');
// Returns
Route::get('/transactions/{id}/return', [TransactionController::class, 'createReturn'])->name('transactions.return.create')->middleware('can:Access_Transactions');
Route::post('/transactions/{id}/return', [TransactionController::class, 'storeReturn'])->name('transactions.return.store')->middleware('can:Access_Transactions');
// Route::get('/transactions/{id}/print', [TransactionController::class, 'print'])->name('transactions.print'); // لاحقاً


    // Payments
    Route::get('/payments', [PaymentController::class, 'index'])->name('payments.index')->middleware('can:Receive_Payments');
    Route::get('/payments/receipt/create', [PaymentController::class, 'createReceipt'])->name('payments.receipt.create')->middleware('can:Receive_Payments');
    Route::get('/payments/disbursement/create', [PaymentController::class, 'createDisbursement'])->name('payments.disbursement.create')->middleware('can:Receive_Payments');
    Route::get('/payments/transfer/create', [PaymentController::class, 'createTransfer'])->name('payments.transfer.create')->middleware('can:Receive_Payments');
    Route::post('/payments', [PaymentController::class, 'store'])->name('payments.store')->middleware('can:Payments_Create');
    Route::delete('/payments/{id}', [PaymentController::class, 'destroy'])->name('payments.destroy')->middleware('can:Payments_Delete');

    // Inventory -> Products
    Route::get('/inventory', [\App\Http\Controllers\InventoryController::class, 'index'])->name('inventory.index');
    Route::get('/inventory/create', [\App\Http\Controllers\InventoryController::class, 'create'])->name('inventory.create')->middleware('can:Inventory_Create');
    Route::post('/inventory', [\App\Http\Controllers\InventoryController::class, 'store'])->name('inventory.store')->middleware('can:Inventory_Create');
    Route::get('/inventory/{product}', [\App\Http\Controllers\InventoryController::class, 'show'])->name('inventory.show');
    Route::get('/inventory/{product}/edit', [\App\Http\Controllers\InventoryController::class, 'edit'])->name('inventory.edit')->middleware('can:Inventory_Edit');
    Route::put('/inventory/{product}', [\App\Http\Controllers\InventoryController::class, 'update'])->name('inventory.update')->middleware('can:Inventory_Edit');
    Route::delete('/inventory/{product}', [\App\Http\Controllers\InventoryController::class, 'destroy'])->name('inventory.destroy')->middleware('can:Inventory_Delete');

    // Customers (temporary placeholder)
    Route::get('/customers', function() {
        return redirect()->route('dashboard')->with('info', 'وحدة العملاء قيد التطوير');
    })->name('customers.index');

    // Invoices (temporary placeholder)
    Route::get('/invoices/create', function() {
        return redirect()->route('transactions.create.sale')->with('info', 'تم توجيهك لإنشاء فاتورة مبيعات');
    })->name('invoices.create');

    // Accounts (resource-like minimal for now)
    Route::get('/accounts', [AccountController::class, 'index'])->name('accounts.index')->middleware('can:Manage_Accounts');
    Route::get('/accounts/create', [AccountController::class, 'create'])->name('accounts.create')->middleware('can:Accounts_Create');
    Route::post('/accounts', [AccountController::class, 'store'])->name('accounts.store')->middleware('can:Accounts_Create');
    Route::post('/accounts/{account}/activate', [AccountController::class, 'activate'])->name('accounts.activate')->middleware('can:Accounts_Edit');
    Route::post('/accounts/{account}/deactivate', [AccountController::class, 'deactivate'])->name('accounts.deactivate')->middleware('can:Accounts_Edit');
    Route::get('/accounts/{account}/statement', [AccountController::class, 'statement'])->name('accounts.statement')->middleware('can:Manage_Accounts');

    // Reports
    Route::get('/reports', fn () => view('reports.index'))->name('reports.index');
    Route::get('/reports/sales', [ReportController::class, 'sales'])->name('reports.sales');
    Route::get('/reports/inventory', [ReportController::class, 'inventory'])->name('reports.inventory');

    // Settings
    Route::get('/settings', fn () => view('settings'))->name('settings')->middleware('can:Manage_Settings');

    Route::prefix('settings')->name('settings.')->middleware('can:Manage_Settings')->group(function () { 
        // Sessions management
        Route::get('sessions', [\App\Http\Controllers\SessionController::class, 'index'])->name('sessions.index');
        Route::delete('sessions/{id}', [\App\Http\Controllers\SessionController::class, 'destroy'])->name('sessions.destroy');
        Route::resource('currencies', CurrencyController::class);
        Route::resource('categories', CategoryController::class);
        Route::resource('roles', RoleController::class)->only(['index','create','store','edit','update']);
        Route::get('users', [\App\Http\Controllers\UserManagementController::class, 'index'])->name('users');
        Route::post('users', [\App\Http\Controllers\UserManagementController::class, 'store'])->name('users.store');
        Route::put('users/{id}', [\App\Http\Controllers\UserManagementController::class, 'update'])->name('users.update');
        Route::delete('users/{id}', [\App\Http\Controllers\UserManagementController::class, 'destroy'])->name('users.destroy');
        Route::post('users/{id}/activate', [\App\Http\Controllers\UserManagementController::class, 'activate'])->name('users.activate');
        Route::post('users/{id}/deactivate', [\App\Http\Controllers\UserManagementController::class, 'deactivate'])->name('users.deactivate');
        Route::post('users/{id}/reset-password', [\App\Http\Controllers\UserManagementController::class, 'resetPassword'])->name('users.reset');

        // Exchange rates settings
        Route::get('exchange-rates', [ExchangeRateController::class, 'index'])->name('exchange_rates.index');
        Route::post('exchange-rates', [ExchangeRateController::class, 'store'])->name('exchange_rates.store')->middleware('can:ExchangeRates_Create');
        Route::get('exchange-rates/{exchangeRate}/edit', [ExchangeRateController::class, 'edit'])->name('exchange_rates.edit')->middleware('can:ExchangeRates_Edit,exchangeRate');
        Route::put('exchange-rates/{exchangeRate}', [ExchangeRateController::class, 'update'])->name('exchange_rates.update')->middleware('can:ExchangeRates_Edit,exchangeRate');
        Route::delete('exchange-rates/{exchangeRate}', [ExchangeRateController::class, 'destroy'])->name('exchange_rates.destroy')->middleware('can:ExchangeRates_Delete,exchangeRate');

    });

    // System Tools - للمطورين والمديرين فقط
    Route::prefix('tools')->name('tools.')->middleware('can:Manage_Settings')->group(function () {
        Route::get('/', function () {
            return redirect('/tools/index.html');
        })->name('index');
        
        Route::get('health', function () {
            return response()->file(base_path('tools/system/health_check.php'));
        })->name('health');
        
        Route::get('sessions', function () {
            return response()->file(base_path('tools/sessions/monitor_sessions.php'));
        })->name('sessions');
        
        Route::get('jwt', function () {
            return response()->file(base_path('tools/jwt/jwt_test.php'));
        })->name('jwt');
        
    });
});
