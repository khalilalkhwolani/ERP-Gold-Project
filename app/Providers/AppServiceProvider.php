<?php

namespace App\Providers;

use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Cache\RateLimiting\Limit;
use Illuminate\Support\ServiceProvider;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;
use App\Models\Transaction;
use App\Models\Payment;
use App\Models\Account;
use App\Models\Product;
use App\Models\Currency;
use App\Models\Warehouse;
use App\Models\Category;
use App\Observers\TransactionObserver;
use App\Observers\PaymentObserver;
use App\Observers\AccountObserver;
use App\Observers\ProductObserver;
use App\Observers\CurrencyObserver;
use App\Observers\WarehouseObserver;
use App\Observers\CategoryObserver;
use App\Services\CacheService;

class AppServiceProvider extends ServiceProvider
{
    /**
     * Register any application services.
     */
    public function register(): void
    {
        // Bind report factory to interface using container (DIP)
        $this->app->singleton(\App\Contracts\Reports\ReportGeneratorFactoryInterface::class, function ($app) {
            $factory = new \App\Services\Reports\LaravelReportFactory($app);
            $factory->loadFromConfig(config('reports', []));
            return $factory;
        });

        // Register CacheService as singleton
        $this->app->singleton(CacheService::class);

        // Register Voucher Services
        $this->app->singleton(\App\Services\ReceiptVoucherService::class);
    }

    /**
     * Bootstrap any application services.
     */
    public function boot(): void
    {
        // Force generated URLs to use HTTPS in production or when FORCE_HTTPS=true
        if (app()->environment('production') || (bool) env('FORCE_HTTPS', false)) {
            \Illuminate\Support\Facades\URL::forceScheme('https');
        }

        // Named rate limiter for login with custom response
        RateLimiter::for('login', function (Request $request) {
            return Limit::perMinute(5)->by($request->ip())
                ->response(function (Request $request, array $headers) {
                    // If it's an API/AJAX/JSON request, return JSON
                    if ($request->expectsJson()) {
                        return new JsonResponse([
                            'message' => 'Too many login attempts. Please try again later.',
                        ], 429, $headers);
                    }

                    // Otherwise for web, redirect back with error flash message
                    return redirect()->back()
                        ->withErrors(['login' => 'عدد محاولات تسجيل الدخول تجاوز الحد. حاول مرة أخرى لاحقًا.'])
                        ->withHeaders($headers);
                });
        });

        // Register model observers for audit logging
        Transaction::observe(TransactionObserver::class);
        Payment::observe(PaymentObserver::class);

        // Register cache invalidation observers
        Account::observe(AccountObserver::class);
        Product::observe(ProductObserver::class);
        Currency::observe(CurrencyObserver::class);
        Warehouse::observe(WarehouseObserver::class);
        Category::observe(CategoryObserver::class);

        // Register cache warm-up listener
        \Illuminate\Support\Facades\Event::listen(
            \App\Events\ApplicationBooted::class,
            \App\Listeners\WarmUpCacheOnBoot::class
        );

              // Super admin global bypass (IDs defined in .env SUPER_ADMIN_IDS)
              \Illuminate\Support\Facades\Gate::before(function (\App\Models\User $user, ?string $ability = null) {
                  return $user->isSuperAdmin() ? true : null;
              });

              // Gates: permissions using DB-backed check on User model
              \Illuminate\Support\Facades\Gate::define('Manage_Settings', fn (\App\Models\User $user) => $user->hasPermission('Manage_Settings'));
              \Illuminate\Support\Facades\Gate::define('Manage_Products', fn (\App\Models\User $user) => $user->hasPermission('Manage_Products'));
              \Illuminate\Support\Facades\Gate::define('Manage_Inventory', fn (\App\Models\User $user) => $user->hasPermission('Manage_Inventory'));
              \Illuminate\Support\Facades\Gate::define('Manage_Accounts', fn (\App\Models\User $user) => $user->hasPermission('Manage_Accounts'));
              \Illuminate\Support\Facades\Gate::define('Create_Sale_Invoice', fn (\App\Models\User $user) => $user->hasPermission('Create_Sale_Invoice'));
              \Illuminate\Support\Facades\Gate::define('Create_Purchase_Invoice', fn (\App\Models\User $user) => $user->hasPermission('Create_Purchase_Invoice'));
              \Illuminate\Support\Facades\Gate::define('View_Financial_Reports', fn (\App\Models\User $user) => $user->hasPermission('View_Financial_Reports'));
              \Illuminate\Support\Facades\Gate::define('View_Dashboard', fn (\App\Models\User $user) => $user->hasPermission('View_Dashboard'));
              \Illuminate\Support\Facades\Gate::define('Receive_Payments', fn (\App\Models\User $user) => $user->hasPermission('Receive_Payments'));
              \Illuminate\Support\Facades\Gate::define('Manage_Users', fn (\App\Models\User $user) => $user->hasPermission('Manage_Users'));

              // Per-section CRUD gates (replace global ones)
              \Illuminate\Support\Facades\Gate::define('Inventory_Create', fn(\App\Models\User $user) => $user->hasPermission('Inventory_Create'));
              \Illuminate\Support\Facades\Gate::define('Inventory_Edit', fn(\App\Models\User $user) => $user->hasPermission('Inventory_Edit'));
              \Illuminate\Support\Facades\Gate::define('Inventory_Delete', fn(\App\Models\User $user) => $user->hasPermission('Inventory_Delete'));

              \Illuminate\Support\Facades\Gate::define('Transactions_Create', fn(\App\Models\User $user) => $user->hasPermission('Transactions_Create'));
              \Illuminate\Support\Facades\Gate::define('Transactions_Delete', fn(\App\Models\User $user) => $user->hasPermission('Transactions_Delete'));

              \Illuminate\Support\Facades\Gate::define('Payments_Create', fn(\App\Models\User $user) => $user->hasPermission('Payments_Create'));
              \Illuminate\Support\Facades\Gate::define('Payments_Delete', fn(\App\Models\User $user) => $user->hasPermission('Payments_Delete'));

              // Settings-scoped CRUD only (no fallbacks)
              \Illuminate\Support\Facades\Gate::define('Users_Create', fn(\App\Models\User $user) => $user->hasPermission('Users_Create'));
              \Illuminate\Support\Facades\Gate::define('Users_Edit', fn(\App\Models\User $user) => $user->hasPermission('Users_Edit'));
              \Illuminate\Support\Facades\Gate::define('Users_Delete', fn(\App\Models\User $user) => $user->hasPermission('Users_Delete'));

              \Illuminate\Support\Facades\Gate::define('Roles_Create', fn(\App\Models\User $user) => $user->hasPermission('Roles_Create'));
              \Illuminate\Support\Facades\Gate::define('Roles_Edit', fn(\App\Models\User $user) => $user->hasPermission('Roles_Edit'));
              \Illuminate\Support\Facades\Gate::define('Roles_Delete', fn(\App\Models\User $user) => $user->hasPermission('Roles_Delete'));

              \Illuminate\Support\Facades\Gate::define('Currencies_Create', fn(\App\Models\User $user) => $user->hasPermission('Currencies_Create'));
              \Illuminate\Support\Facades\Gate::define('Currencies_Edit', fn(\App\Models\User $user) => $user->hasPermission('Currencies_Edit'));
              \Illuminate\Support\Facades\Gate::define('Currencies_Delete', fn(\App\Models\User $user) => $user->hasPermission('Currencies_Delete'));

              \Illuminate\Support\Facades\Gate::define('Categories_Create', fn(\App\Models\User $user) => $user->hasPermission('Categories_Create'));
              \Illuminate\Support\Facades\Gate::define('Categories_Edit', fn(\App\Models\User $user) => $user->hasPermission('Categories_Edit'));
              \Illuminate\Support\Facades\Gate::define('Categories_Delete', fn(\App\Models\User $user) => $user->hasPermission('Categories_Delete'));

              // Accounts-scoped CRUD only
              \Illuminate\Support\Facades\Gate::define('Accounts_Create', fn(\App\Models\User $user) => $user->hasPermission('Accounts_Create'));
              \Illuminate\Support\Facades\Gate::define('Accounts_Edit', fn(\App\Models\User $user) => $user->hasPermission('Accounts_Edit'));
              \Illuminate\Support\Facades\Gate::define('Accounts_Delete', fn(\App\Models\User $user) => $user->hasPermission('Accounts_Delete'));

              // Composite gates
              \Illuminate\Support\Facades\Gate::define('Access_Transactions', function (\App\Models\User $user) {
                  return $user->hasPermission('Create_Sale_Invoice') || $user->hasPermission('Create_Purchase_Invoice');
              });

              // Gold Prices management permission
              \Illuminate\Support\Facades\Gate::define('manage_gold_prices', fn(\App\Models\User $user) => $user->hasPermission('manage_gold_prices'));
    }
}
