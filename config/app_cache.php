<?php

return [
    /*
    |--------------------------------------------------------------------------
    | Application Cache Configuration
    |--------------------------------------------------------------------------
    |
    | تكوين نظام التخزين المؤقت للتطبيق
    |
    */

    // مدة التخزين المؤقت بالدقائق
    'ttl' => [
        'accounts' => env('CACHE_TTL_ACCOUNTS', 60),      // ساعة واحدة
        'products' => env('CACHE_TTL_PRODUCTS', 30),      // 30 دقيقة
        'currencies' => env('CACHE_TTL_CURRENCIES', 120), // ساعتان
        'warehouses' => env('CACHE_TTL_WAREHOUSES', 60),  // ساعة واحدة
        'categories' => env('CACHE_TTL_CATEGORIES', 60),  // ساعة واحدة
    ],

    // مفاتيح الكاش
    'keys' => [
        'accounts_tree' => 'accounts:tree',
        'accounts_suppliers' => 'accounts:suppliers',
        'accounts_customers' => 'accounts:customers',
        'accounts_cashbanks' => 'accounts:cashbanks',
        'accounts_all_active' => 'accounts:all_active',
        'products_active' => 'products:active',
        'currencies_all' => 'currencies:all',
        'warehouses_all' => 'warehouses:all',
        'categories_all' => 'categories:all',
    ],

    // إعدادات التسخين التلقائي
    'auto_warm' => [
        'enabled' => env('CACHE_AUTO_WARM', true),
        'on_boot' => env('CACHE_WARM_ON_BOOT', false),
        'critical_only' => env('CACHE_WARM_CRITICAL_ONLY', true),
    ],

    // الكاشات الحرجة التي يجب تسخينها أولاً
    'critical_caches' => [
        'accounts_suppliers',
        'accounts_customers',
        'currencies_all',
    ],

    // إعدادات المراقبة
    'monitoring' => [
        'log_hits' => env('CACHE_LOG_HITS', false),
        'log_misses' => env('CACHE_LOG_MISSES', true),
        'log_invalidations' => env('CACHE_LOG_INVALIDATIONS', true),
    ],

    // إعدادات الأداء
    'performance' => [
        'max_search_results' => 50,
        'search_timeout' => 5, // ثواني
        'warm_up_timeout' => 30, // ثواني
    ],
];