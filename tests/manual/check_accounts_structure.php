<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== Current Account Structure ===\n\n";

// Check all accounts
$accounts = DB::table('accounts')
    ->select('AccountID', 'AccountName', 'AccountType', 'ParentAccountID', 'is_group')
    ->orderBy('AccountID')
    ->get();

echo "Total accounts: " . $accounts->count() . "\n\n";

echo "First 20 accounts:\n";
foreach($accounts->take(20) as $acc) {
    echo sprintf("ID: %d | Name: %s | Type: %s | Parent: %s | Group: %s\n", 
        $acc->AccountID, 
        $acc->AccountName, 
        $acc->AccountType, 
        $acc->ParentAccountID ?? 'NULL',
        $acc->is_group ? 'YES' : 'NO'
    );
}

echo "\n=== Cash and Bank Accounts ===\n";
$cashAccounts = DB::table('accounts')
    ->whereIn('AccountType', ['Cashbox', 'Bank'])
    ->get();

foreach($cashAccounts as $acc) {
    echo sprintf("ID: %d | Name: %s | Type: %s | Parent: %s | Group: %s\n", 
        $acc->AccountID, 
        $acc->AccountName, 
        $acc->AccountType, 
        $acc->ParentAccountID ?? 'NULL',
        $acc->is_group ? 'YES' : 'NO'
    );
}

echo "\n=== Cash Boxes and Banks Parent Groups ===\n";
$parentGroups = DB::table('accounts')
    ->where('is_group', 1)
    ->where(function($q) {
        $q->where('AccountName', 'like', '%صندوق%')
          ->orWhere('AccountName', 'like', '%بنك%')
          ->orWhere('AccountName', 'like', '%Cash%')
          ->orWhere('AccountName', 'like', '%Bank%');
    })
    ->get();

foreach($parentGroups as $acc) {
    echo sprintf("ID: %d | Name: %s | Type: %s | Parent: %s\n", 
        $acc->AccountID, 
        $acc->AccountName, 
        $acc->AccountType, 
        $acc->ParentAccountID ?? 'NULL'
    );
}

echo "\n=== Currencies ===\n";
$currencies = DB::table('currencies')->get();
foreach($currencies as $curr) {
    echo sprintf("ID: %d | Code: %s | Name: %s | Default: %s\n", 
        $curr->CurrencyID, 
        $curr->CurrencyCode ?? 'N/A', 
        $curr->CurrencyName ?? 'N/A',
        ($curr->IsDefault ?? false) ? 'YES' : 'NO'
    );
}

echo "\n=== Account Balances Sample ===\n";
$balances = DB::table('account_balances')->take(10)->get();
foreach($balances as $bal) {
    echo sprintf("AccountID: %d | CurrencyID: %d | Balance: %s\n", 
        $bal->AccountID, 
        $bal->CurrencyID, 
        $bal->CurrentBalance
    );
}
