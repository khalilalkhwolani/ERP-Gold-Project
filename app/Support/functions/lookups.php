<?php

use App\Models\Account;
use App\Models\Currency;
use Illuminate\Support\Facades\Cache;

// NOTE: ضع هذا الملف تحت التحميل التلقائي عبر composer.json ثم شغّل composer dump-autoload

if (! function_exists('fetch_cash_accounts')) {
    /**
     * إرجاع حسابات الصناديق والبنوك الفعّالة (بدون مجموعات)
     * - الحقول: AccountID, AccountName, AccountType
     */
    function fetch_cash_accounts(): array
    {
        // خزّن لثوانٍ لتخفيف الضغط على DB أثناء الكتابة
        return Cache::remember('lookup:cash_bank_accounts', 30, function () {
            return Account::query()
                ->active()
                ->whereIn('AccountType', ['Cashbox', 'Bank'])
                ->where(function ($q) {
                    // استبعد مجموعات الحسابات إن وُجد عمود is_group
                    $q->whereNull('is_group')->orWhere('is_group', 0);
                })
                ->orderByRaw('CASE WHEN AccountID = 112 THEN 0 ELSE 1 END')
                ->orderBy('AccountName')
                ->get(['AccountID','AccountName','AccountType'])
                ->toArray();
        });
    }
}

if (! function_exists('fetch_suppliers')) {
    /**
     * إرجاع الموردين (حسابات نوع Supplier) النشطة وغير المجموعة
     */
    function fetch_suppliers(): array
    {
        return Cache::remember('lookup:suppliers', 30, function () {
            return Account::query()
                ->active()
                ->where('AccountType', 'Supplier')
                ->where(function ($q) { $q->whereNull('is_group')->orWhere('is_group', 0); })
                ->orderBy('AccountName')
                ->get(['AccountID','AccountName'])
                ->toArray();
        });
    }
}

if (! function_exists('fetch_customers')) {
    /**
     * إرجاع العملاء (حسابات نوع Customer) النشطة وغير المجموعة
     */
    function fetch_customers(): array
    {
        return Cache::remember('lookup:customers', 30, function () {
            return Account::query()
                ->active()
                ->where('AccountType', 'Customer')
                ->where(function ($q) { $q->whereNull('is_group')->orWhere('is_group', 0); })
                ->orderBy('AccountName')
                ->get(['AccountID','AccountName'])
                ->toArray();
        });
    }
}

if (! function_exists('fetch_currencies')) {
    /**
     * إرجاع العملات
     */
    function fetch_currencies(): array
    {
        return Cache::remember('lookup:currencies', 300, function () {
            return Currency::query()
                ->orderByDesc('IsDefault')
                ->orderBy('CurrencyName')
                ->get(['CurrencyID','CurrencyCode','CurrencyName','IsDefault'])
                ->toArray();
        });
    }
}

if (! function_exists('fetch_accounts_by_type')) {
    /**
     * دالة عامة حسب النوع (Asset/Expense/... أو Cashbox/Bank/Customer/Supplier)
     */
    function fetch_accounts_by_type(string $type, bool $onlyActive = true): array
    {
        return Cache::remember("lookup:accounts:type:".$type.":active:".($onlyActive?1:0), 30, function () use ($type, $onlyActive) {
            $q = Account::query();
            if ($onlyActive) { $q->active(); }
            $q->where('AccountType', $type)
              ->where(function ($q2) { $q2->whereNull('is_group')->orWhere('is_group', 0); })
              ->orderBy('AccountName');
            return $q->get(['AccountID','AccountName','AccountType'])->toArray();
        });
    }
}