<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تحليل مشكلة عدم توازن الميزان ===\n\n";

// 1. تحليل الأرصدة الحالية بالتفصيل
echo "1. تحليل الأرصدة الحالية:\n";

$balances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->join('currencies as c', 'ab.CurrencyID', '=', 'c.CurrencyID')
    ->select('a.AccountID', 'a.AccountName', 'a.AccountType', 'c.CurrencyCode', 'ab.CurrentBalance')
    ->orderBy('a.AccountType')
    ->orderBy('a.AccountName')
    ->get();

$totalDebit = 0;
$totalCredit = 0;
$debitAccounts = [];
$creditAccounts = [];

foreach ($balances as $balance) {
    $amount = (float) $balance->CurrentBalance;
    $accountType = $balance->AccountType;
    
    // تحديد طبيعة الحساب
    $isDebitNature = in_array($accountType, [
        'Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory', 'Customer', 'Customers', 'Receivable', 'AR'
    ]);
    
    $debitBalance = 0;
    $creditBalance = 0;
    
    if ($isDebitNature) {
        if ($amount > 0) {
            $debitBalance = $amount;
            $totalDebit += $amount;
        } else {
            $creditBalance = abs($amount);
            $totalCredit += abs($amount);
        }
    } else {
        if ($amount > 0) {
            $creditBalance = $amount;
            $totalCredit += $amount;
        } else {
            $debitBalance = abs($amount);
            $totalDebit += abs($amount);
        }
    }
    
    if ($debitBalance > 0) {
        $debitAccounts[] = [
            'id' => $balance->AccountID,
            'name' => $balance->AccountName,
            'type' => $balance->AccountType,
            'currency' => $balance->CurrencyCode,
            'amount' => $debitBalance
        ];
    }
    
    if ($creditBalance > 0) {
        $creditAccounts[] = [
            'id' => $balance->AccountID,
            'name' => $balance->AccountName,
            'type' => $balance->AccountType,
            'currency' => $balance->CurrencyCode,
            'amount' => $creditBalance
        ];
    }
    
    echo sprintf("   %s (%s) [%s]: %s %s\n", 
        $balance->AccountName, 
        $balance->AccountType,
        $balance->CurrencyCode,
        number_format($amount, 2),
        $isDebitNature ? '(طبيعة مدينة)' : '(طبيعة دائنة)'
    );
}

echo "\n2. ملخص الأرصدة:\n";
echo "   إجمالي المدين: " . number_format($totalDebit, 2) . "\n";
echo "   إجمالي الدائن: " . number_format($totalCredit, 2) . "\n";
echo "   الفرق: " . number_format(abs($totalDebit - $totalCredit), 2) . "\n";

echo "\n3. الحسابات المدينة:\n";
foreach ($debitAccounts as $account) {
    echo sprintf("   - %s (%s): %s %s\n", 
        $account['name'], 
        $account['type'],
        number_format($account['amount'], 2),
        $account['currency']
    );
}

echo "\n4. الحسابات الدائنة:\n";
foreach ($creditAccounts as $account) {
    echo sprintf("   - %s (%s): %s %s\n", 
        $account['name'], 
        $account['type'],
        number_format($account['amount'], 2),
        $account['currency']
    );
}

echo "\n5. فحص القيود المحاسبية:\n";

// فحص القيود المحاسبية
$glEntries = DB::table('gl_entries as ge')
    ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
    ->select('ge.id', 'ge.entry_date', 'ge.description', 'gel.account_id', 'gel.debit', 'gel.credit')
    ->orderBy('ge.entry_date')
    ->get();

$glTotalDebit = 0;
$glTotalCredit = 0;

foreach ($glEntries as $entry) {
    $glTotalDebit += (float) $entry->debit;
    $glTotalCredit += (float) $entry->credit;
}

echo "   إجمالي مدين القيود: " . number_format($glTotalDebit, 2) . "\n";
echo "   إجمالي دائن القيود: " . number_format($glTotalCredit, 2) . "\n";
echo "   فرق القيود: " . number_format(abs($glTotalDebit - $glTotalCredit), 2) . "\n";

if (abs($glTotalDebit - $glTotalCredit) < 0.01) {
    echo "   ✅ القيود المحاسبية متوازنة\n";
} else {
    echo "   ❌ القيود المحاسبية غير متوازنة\n";
}

echo "\n6. مقارنة الأرصدة مع القيود:\n";

// حساب الأرصدة من القيود
$accountBalancesFromGL = [];

foreach ($glEntries as $entry) {
    $accountId = $entry->account_id;
    if (!isset($accountBalancesFromGL[$accountId])) {
        $accountBalancesFromGL[$accountId] = 0;
    }
    $accountBalancesFromGL[$accountId] += (float) $entry->debit - (float) $entry->credit;
}

echo "   الأرصدة المحسوبة من القيود:\n";
foreach ($accountBalancesFromGL as $accountId => $calculatedBalance) {
    $account = DB::table('accounts')->where('AccountID', $accountId)->first();
    if ($account) {
        echo sprintf("   - %s (ID: %d): %s\n", 
            $account->AccountName, 
            $accountId,
            number_format($calculatedBalance, 2)
        );
    }
}

echo "\n=== انتهى التحليل ===\n";
