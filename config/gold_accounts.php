<?php

return [
    // Inventory accounts (AccountID values from your accounts table)
    'inventory_new_gold'    => env('ACC_INV_NEW_GOLD', 121),
    'inventory_scrap_gold'  => env('ACC_INV_SCRAP_GOLD', 122),
    'inventory_account'     => env('ACC_INVENTORY', 121),

    // Default cash/bank account for payments (YER cashbox by default)
    'default_cashbox_yer'   => env('ACC_CASHBOX_YER', 112),

    // Revenue and COGS accounts for sales
    'revenue_account'       => env('ACC_REVENUE', 401),   // 401 = Sales Revenue
    'cogs_account'          => env('ACC_COGS', 501),      // 501 = Cost of Goods Sold

    // Default currency (matches currencies.CurrencyID)
    'default_currency_id'   => env('DEFAULT_CURRENCY_ID', 1),

    // Product type to use for auto-created Scrap items (categories.CategoryID)
    // Make this configurable for flexibility across environments
    'scrap_product_type_id' => env('SCRAP_PRODUCT_TYPE_ID', 7),
];