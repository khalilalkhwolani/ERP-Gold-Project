<?php

require_once 'vendor/autoload.php';

$app = require_once 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

echo "اختبار مسارات API:\n";
echo "==================\n\n";

// Test currencies endpoint
echo "1. اختبار /api/currencies:\n";
try {
    $currencies = \App\Http\Controllers\Api\LookupController::class;
    $controller = new $currencies();
    $result = $controller->currencies();
    echo "   ✅ نجح - عدد العملات: " . count($result) . "\n";
    foreach($result as $currency) {
        echo "   - {$currency->CurrencyName} ({$currency->CurrencyCode})\n";
    }
} catch (\Exception $e) {
    echo "   ❌ فشل: " . $e->getMessage() . "\n";
}

echo "\n2. اختبار /api/cash-accounts:\n";
try {
    $controller = new \App\Http\Controllers\Api\LookupController();
    $result = $controller->cashAccounts();
    echo "   ✅ نجح - عدد الحسابات: " . count($result) . "\n";
    foreach($result as $account) {
        echo "   - {$account->AccountName} ({$account->AccountType})\n";
    }
} catch (\Exception $e) {
    echo "   ❌ فشل: " . $e->getMessage() . "\n";
}

echo "\n3. اختبار /api/customers/search:\n";
try {
    $request = new \Illuminate\Http\Request(['q' => 'عميل']);
    $controller = new \App\Http\Controllers\Api\CustomersController();
    $result = $controller->search($request);
    $data = json_decode($result->getContent(), true);
    echo "   ✅ نجح - عدد العملاء: " . count($data) . "\n";
    foreach($data as $customer) {
        echo "   - {$customer['name']} (رصيد: " . number_format($customer['balance'], 2) . ")\n";
    }
} catch (\Exception $e) {
    echo "   ❌ فشل: " . $e->getMessage() . "\n";
}

echo "\n4. اختبار ListCashAccountsController:\n";
try {
    $controller = new \App\Http\Controllers\Api\ListCashAccountsController();
    $result = $controller->__invoke();
    $data = json_decode($result->getContent(), true);
    echo "   ✅ نجح - عدد الحسابات: " . count($data) . "\n";
    foreach($data as $account) {
        echo "   - {$account['AccountName']} ({$account['AccountType']})\n";
    }
} catch (\Exception $e) {
    echo "   ❌ فشل: " . $e->getMessage() . "\n";
}

echo "\n5. اختبار ListCurrenciesController:\n";
try {
    $controller = new \App\Http\Controllers\Api\ListCurrenciesController();
    $result = $controller->__invoke();
    $data = json_decode($result->getContent(), true);
    echo "   ✅ نجح - عدد العملات: " . count($data) . "\n";
    foreach($data as $currency) {
        echo "   - {$currency['CurrencyName']} ({$currency['CurrencyCode']})\n";
    }
} catch (\Exception $e) {
    echo "   ❌ فشل: " . $e->getMessage() . "\n";
}

echo "\n==================\n";
echo "انتهى الاختبار\n";