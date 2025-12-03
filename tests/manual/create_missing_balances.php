<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إنشاء الأرصدة المفقودة للحسابات النشطة ===\n\n";

// 1. العثور على الحسابات النشطة بدون أرصدة
echo "1. البحث عن الحسابات النشطة بدون أرصدة...\n";

$accountsWithoutBalances = DB::table('accounts as a')
    ->leftJoin('account_balances as ab', 'a.AccountID', '=', 'ab.AccountID')
    ->whereNull('ab.AccountID')
    ->where('a.IsActive', 1)
    ->select('a.AccountID', 'a.AccountName', 'a.AccountType')
    ->get();

echo "   تم العثور على " . $accountsWithoutBalances->count() . " حساب بدون أرصدة\n";

if ($accountsWithoutBalances->count() > 0) {
    echo "\n2. إنشاء الأرصدة المفقودة...\n";
    
    // الحصول على العملة الافتراضية
    $defaultCurrency = DB::table('currencies')->where('IsDefault', 1)->first();
    $currencyId = $defaultCurrency ? $defaultCurrency->CurrencyID : 1;
    
    echo "   العملة الافتراضية: " . ($defaultCurrency ? $defaultCurrency->CurrencyCode : 'YER') . " (ID: $currencyId)\n";
    
    $createdCount = 0;
    $errors = [];
    
    foreach ($accountsWithoutBalances as $account) {
        try {
            // إنشاء رصيد صفري للحساب
            DB::table('account_balances')->insert([
                'AccountID' => $account->AccountID,
                'CurrencyID' => $currencyId,
                'CurrentBalance' => 0.0000,
                'updated_at' => now()
            ]);
            
            $createdCount++;
            echo "   ✅ تم إنشاء رصيد لـ: {$account->AccountName} (ID: {$account->AccountID})\n";
            
        } catch (Exception $e) {
            $errors[] = "خطأ في إنشاء رصيد لـ {$account->AccountName}: " . $e->getMessage();
            echo "   ❌ خطأ في إنشاء رصيد لـ: {$account->AccountName} - " . $e->getMessage() . "\n";
        }
    }
    
    echo "\n3. ملخص العملية:\n";
    echo "   تم إنشاء $createdCount رصيد بنجاح\n";
    echo "   عدد الأخطاء: " . count($errors) . "\n";
    
    if (!empty($errors)) {
        echo "\n   الأخطاء:\n";
        foreach ($errors as $error) {
            echo "   - $error\n";
        }
    }
    
} else {
    echo "\n✅ جميع الحسابات النشطة لها أرصدة\n";
}

// 4. التحقق النهائي
echo "\n4. التحقق النهائي من الأرصدة...\n";

$totalAccounts = DB::table('accounts')->where('IsActive', 1)->count();
$totalBalances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->where('a.IsActive', 1)
    ->count();

echo "   إجمالي الحسابات النشطة: $totalAccounts\n";
echo "   إجمالي الأرصدة: $totalBalances\n";

if ($totalAccounts == $totalBalances) {
    echo "   ✅ جميع الحسابات النشطة لها أرصدة الآن\n";
} else {
    echo "   ❌ لا يزال هناك " . ($totalAccounts - $totalBalances) . " حساب بدون رصيد\n";
}

// 5. فحص التوازن النهائي
echo "\n5. فحص التوازن النهائي...\n";

$balances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->select('a.AccountType', 'ab.CurrentBalance')
    ->get();

$totalDebit = 0;
$totalCredit = 0;

foreach ($balances as $balance) {
    $amount = (float) $balance->CurrentBalance;
    $accountType = $balance->AccountType;
    
    // تصنيف الحسابات حسب طبيعتها
    $debitNatureTypes = ['Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory'];
    $creditNatureTypes = ['Liability', 'Revenue', 'Equity', 'Capital'];
    
    if (in_array($accountType, $debitNatureTypes) || $accountType === 'Customer') {
        if ($amount >= 0) {
            $totalDebit += $amount;
        } else {
            $totalCredit += abs($amount);
        }
    } elseif (in_array($accountType, $creditNatureTypes) || $accountType === 'Supplier') {
        if ($amount >= 0) {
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
    echo "   ✅ الميزان متوازن!\n";
} else {
    echo "   ⚠️ الميزان غير متوازن (هذا طبيعي إذا كانت هناك عمليات جارية)\n";
}

echo "\n=== انتهى إنشاء الأرصدة المفقودة ===\n";
