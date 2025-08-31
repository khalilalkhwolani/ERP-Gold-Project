<?php

return [
    // type => class
    'transactions' => App\Services\Reports\TransactionReportGenerator::class,
    'account_balances' => App\Services\Reports\AccountBalanceReportGenerator::class,
    'currency_summary' => App\Services\Reports\CurrencySummaryReportGenerator::class,
    'monthly_summary' => App\Services\Reports\MonthlySummaryReportGenerator::class,
    'simple' => App\Services\Reports\SimpleReportGenerator::class,
    'advanced' => App\Services\Reports\AdvancedReportGenerator::class,
    'lsp_compliance' => App\Services\Reports\LSPComplianceReportGenerator::class,
];