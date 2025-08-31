<?php

namespace App\Providers;

use App\Models\{Account, AccountBalance, Category, Currency, Payment, Product, Transaction, TransactionDetail, User, UserGroup, Permission, ExchangeRate};
use App\Policies\{AccountPolicy, AccountBalancePolicy, CategoryPolicy, CurrencyPolicy, PaymentPolicy, ProductPolicy, TransactionPolicy, TransactionDetailPolicy, UserPolicy, UserGroupPolicy, PermissionPolicy, ExchangeRatePolicy};
use Illuminate\Foundation\Support\Providers\AuthServiceProvider as ServiceProvider;
use Illuminate\Support\Facades\Gate;

class AuthServiceProvider extends ServiceProvider
{
    /**
     * The policy mappings for the application.
     *
     * @var array<class-string, class-string>
     */
    protected $policies = [
        Account::class           => AccountPolicy::class,
        AccountBalance::class    => AccountBalancePolicy::class,
        Category::class          => CategoryPolicy::class,
        Currency::class          => CurrencyPolicy::class,
        Payment::class           => PaymentPolicy::class,
        Product::class           => ProductPolicy::class,
        Transaction::class       => TransactionPolicy::class,
        TransactionDetail::class => TransactionDetailPolicy::class,
        User::class              => UserPolicy::class,
        UserGroup::class         => UserGroupPolicy::class,
        Permission::class        => PermissionPolicy::class,
        ExchangeRate::class      => ExchangeRatePolicy::class,
    ];

    public function boot(): void
    {
        $this->registerPolicies();

        // Super Admin bypass (optional): allow everything
        Gate::before(function ($user, $ability) {
            return method_exists($user, 'isSuperAdmin') && $user->isSuperAdmin() ? true : null;
        });
    }
}