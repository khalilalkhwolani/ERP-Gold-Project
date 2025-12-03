<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;

echo "=== فحص قاعدة البيانات ===\n\n";

// 1. فحص الجداول الموجودة
echo "1. الجداول الموجودة:\n";
$tables = DB::select('SHOW TABLES');
$dbName = DB::getDatabaseName();
$key = 'Tables_in_'.$dbName;
$tableList = array_map(fn($r) => $r->$key, $tables);
foreach ($tableList as $table) {
    echo "   - $table\n";
}

echo "\n2. فحص الجداول المهمة:\n";

// فحص جدول accounts
if (in_array('accounts', $tableList)) {
    echo "   ✅ جدول accounts موجود\n";
    $accountsCount = DB::table('accounts')->count();
    echo "      عدد الحسابات: $accountsCount\n";
    
    // فحص أنواع الحسابات
    $accountTypes = DB::table('accounts')
        ->select('AccountType', DB::raw('COUNT(*) as count'))
        ->groupBy('AccountType')
        ->get();
    
    foreach ($accountTypes as $type) {
        echo "      - {$type->AccountType}: {$type->count}\n";
    }
} else {
    echo "   ❌ جدول accounts مفقود\n";
}

// فحص جدول account_balances
if (in_array('account_balances', $tableList)) {
    echo "   ✅ جدول account_balances موجود\n";
    $balancesCount = DB::table('account_balances')->count();
    echo "      عدد الأرصدة: $balancesCount\n";
    
    // فحص الأرصدة
    $balances = DB::table('account_balances as ab')
        ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
        ->join('currencies as c', 'ab.CurrencyID', '=', 'c.CurrencyID')
        ->select('a.AccountName', 'c.CurrencyCode', 'ab.CurrentBalance')
        ->get();
    
    echo "      الأرصدة الحالية:\n";
    foreach ($balances as $balance) {
        echo "      - {$balance->AccountName} ({$balance->CurrencyCode}): {$balance->CurrentBalance}\n";
    }
} else {
    echo "   ❌ جدول account_balances مفقود\n";
}

// فحص جدول currencies
if (in_array('currencies', $tableList)) {
    echo "   ✅ جدول currencies موجود\n";
    $currencies = DB::table('currencies')->get();
    echo "      العملات:\n";
    foreach ($currencies as $currency) {
        $default = $currency->IsDefault ? ' (افتراضية)' : '';
        echo "      - {$currency->CurrencyCode}: {$currency->CurrencyName}$default\n";
    }
} else {
    echo "   ❌ جدول currencies مفقود\n";
}

// فحص جدول gl_entries
if (in_array('gl_entries', $tableList)) {
    echo "   ✅ جدول gl_entries موجود\n";
    $glCount = DB::table('gl_entries')->count();
    echo "      عدد القيود: $glCount\n";
} else {
    echo "   ❌ جدول gl_entries مفقود\n";
}

// فحص جدول gl_entry_lines
if (in_array('gl_entry_lines', $tableList)) {
    echo "   ✅ جدول gl_entry_lines موجود\n";
    $glLinesCount = DB::table('gl_entry_lines')->count();
    echo "      عدد سطور القيود: $glLinesCount\n";
} else {
    echo "   ❌ جدول gl_entry_lines مفقود\n";
}

echo "\n3. فحص توازن الميزان:\n";

// حساب إجمالي المدين والدائن
$totalDebit = 0;
$totalCredit = 0;

if (in_array('account_balances', $tableList)) {
    $balances = DB::table('account_balances as ab')
        ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
        ->select('a.AccountType', 'ab.CurrentBalance')
        ->get();
    
    foreach ($balances as $balance) {
        $amount = (float) $balance->CurrentBalance;
        $accountType = $balance->AccountType;
        
        // تحديد طبيعة الحساب
        $isDebitNature = in_array($accountType, [
            'Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory', 'Customer', 'Customers', 'Receivable', 'AR'
        ]);
        
        if ($isDebitNature) {
            if ($amount > 0) {
                $totalDebit += $amount;
            } else {
                $totalCredit += abs($amount);
            }
        } else {
            if ($amount > 0) {
                $totalCredit += $amount;
            } else {
                $totalDebit += abs($amount);
            }
        }
    }
    
    echo "   إجمالي المدين: " . number_format($totalDebit, 2) . "\n";
    echo "   إجمالي الدائن: " . number_format($totalCredit, 2) . "\n";
    echo "   الفرق: " . number_format(abs($totalDebit - $totalCredit), 2) . "\n";
    
    if (abs($totalDebit - $totalCredit) < 0.01) {
        echo "   ✅ الميزان متوازن\n";
    } else {
        echo "   ❌ الميزان غير متوازن\n";
    }
}

echo "\n4. فحص مشاكل محتملة:\n";

// فحص الحسابات بدون أرصدة
if (in_array('accounts', $tableList) && in_array('account_balances', $tableList)) {
    $accountsWithoutBalances = DB::table('accounts as a')
        ->leftJoin('account_balances as ab', 'a.AccountID', '=', 'ab.AccountID')
        ->whereNull('ab.AccountID')
        ->where('a.IsActive', 1)
        ->select('a.AccountID', 'a.AccountName', 'a.AccountType')
        ->get();
    
    if ($accountsWithoutBalances->count() > 0) {
        echo "   ⚠️ حسابات بدون أرصدة:\n";
        foreach ($accountsWithoutBalances as $account) {
            echo "      - {$account->AccountName} (ID: {$account->AccountID}, Type: {$account->AccountType})\n";
        }
    } else {
        echo "   ✅ جميع الحسابات النشطة لها أرصدة\n";
    }
}

echo "\n=== انتهى الفحص ===\n";
