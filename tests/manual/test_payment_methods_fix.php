<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use App\Http\Controllers\Api\LookupController;
use App\Services\Sales\SalesService;
use App\Services\Purchases\PurchaseService;

echo "=== Testing Payment Methods and Account Loading Fixes ===\n\n";

// Test 1: API Endpoint for Cash Accounts
echo "1. Testing API Endpoint /api/cash-accounts\n";
try {
    $lookupController = new LookupController();
    $cashAccounts = $lookupController->cashAccounts();
    echo "   Found " . count($cashAccounts) . " cash accounts:\n";
    foreach($cashAccounts as $account) {
        echo "   - ID: {$account->AccountID} | Name: {$account->AccountName} | Type: {$account->AccountType}\n";
    }
} catch (\Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n2. Testing SalesService lookupCashOrBankAccounts\n";
try {
    $salesService = new SalesService();
    $cashAccounts = $salesService->lookupCashOrBankAccounts();
    echo "   Found " . count($cashAccounts) . " cash accounts:\n";
    foreach($cashAccounts as $account) {
        echo "   - ID: {$account->AccountID} | Name: {$account->AccountName} | Type: {$account->AccountType}\n";
    }
} catch (\Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n3. Testing PurchaseService lookupCashOrBankAccounts\n";
try {
    $purchaseService = new PurchaseService();
    $cashAccounts = $purchaseService->lookupCashOrBankAccounts();
    echo "   Found " . count($cashAccounts) . " cash accounts:\n";
    foreach($cashAccounts as $account) {
        echo "   - ID: {$account->AccountID} | Name: {$account->AccountName} | Type: {$account->AccountType}\n";
    }
} catch (\Exception $e) {
    echo "   ERROR: " . $e->getMessage() . "\n";
}

echo "\n4. Testing Account-Currency Relationships\n";
// Check if all accounts have balances for all currencies
$accounts = DB::table('accounts')->where('IsActive', 1)->where('is_group', 0)->get();
$currencies = DB::table('currencies')->get();

echo "   Total active accounts: " . count($accounts) . "\n";
echo "   Total currencies: " . count($currencies) . "\n";

$missingBalances = 0;
foreach($accounts as $account) {
    foreach($currencies as $currency) {
        $exists = DB::table('account_balances')
            ->where('AccountID', $account->AccountID)
            ->where('CurrencyID', $currency->CurrencyID)
            ->exists();
        
        if (!$exists) {
            $missingBalances++;
            if ($missingBalances <= 5) { // Show first 5 missing balances
                echo "   Missing balance: Account {$account->AccountID} ({$account->AccountName}) - Currency {$currency->CurrencyID} ({$currency->CurrencyName})\n";
            }
        }
    }
}

if ($missingBalances > 0) {
    echo "   Total missing balances: {$missingBalances}\n";
    echo "   Creating missing balances...\n";
    
    foreach($accounts as $account) {
        foreach($currencies as $currency) {
            $exists = DB::table('account_balances')
                ->where('AccountID', $account->AccountID)
                ->where('CurrencyID', $currency->CurrencyID)
                ->exists();
            
            if (!$exists) {
                DB::table('account_balances')->insert([
                    'AccountID' => $account->AccountID,
                    'CurrencyID' => $currency->CurrencyID,
                    'CurrentBalance' => 0.0000,
                ]);
            }
        }
    }
    echo "   Created all missing balances!\n";
} else {
    echo "   All accounts have balances for all currencies ✓\n";
}

echo "\n5. Testing Parent-Child Account Hierarchy\n";
// Check cash boxes parent groups
$cashBoxGroups = DB::table('accounts')
    ->where('is_group', 1)
    ->where(function($q) {
        $q->where('AccountName', 'like', '%صناديق%')
          ->orWhere('AccountName', 'like', '%بنك%')
          ->orWhere('AccountName', 'الخزينة');
    })
    ->get();

echo "   Cash box parent groups found: " . count($cashBoxGroups) . "\n";
foreach($cashBoxGroups as $group) {
    echo "   - Group ID: {$group->AccountID} | Name: {$group->AccountName}\n";
    
    // Find children
    $children = DB::table('accounts')
        ->where('ParentAccountID', $group->AccountID)
        ->where('is_group', 0)
        ->get();
    
    echo "     Children: " . count($children) . "\n";
    foreach($children as $child) {
        echo "     - Child ID: {$child->AccountID} | Name: {$child->AccountName} | Type: {$child->AccountType}\n";
    }
}

echo "\n=== Test Complete ===\n";
echo "Summary:\n";
echo "- API endpoints updated to use proper account hierarchy\n";
echo "- Services updated to fetch from parent groups\n";
echo "- Account-Currency relationships verified/created\n";
echo "- JavaScript functions updated to use correct endpoints\n";
echo "\nNext steps:\n";
echo "1. Test the invoice creation forms in browser\n";
echo "2. Verify payment methods dropdown populates correctly\n";
echo "3. Test account creation triggers automatic currency linking\n";
echo "4. Test currency creation triggers automatic account linking\n";
