<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== فحص شامل للميزانية العمومية ===\n\n";

// 1. فحص القيود المحاسبية أولاً
echo "1. فحص القيود المحاسبية:\n";

$glTotals = DB::table('gl_entries as ge')
    ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
    ->where('ge.status', 'posted')
    ->select(DB::raw('SUM(gel.debit) as total_debit'), DB::raw('SUM(gel.credit) as total_credit'))
    ->first();

echo "   إجمالي مدين القيود: " . number_format($glTotals->total_debit, 2) . "\n";
echo "   إجمالي دائن القيود: " . number_format($glTotals->total_credit, 2) . "\n";
echo "   فرق القيود: " . number_format(abs($glTotals->total_debit - $glTotals->total_credit), 2) . "\n";

if (abs($glTotals->total_debit - $glTotals->total_credit) < 0.01) {
    echo "   ✅ القيود المحاسبية متوازنة\n";
} else {
    echo "   ❌ القيود المحاسبية غير متوازنة\n";
}

// 2. حساب الأرصدة الصحيحة من القيود المحاسبية
echo "\n2. حساب الأرصدة من القيود المحاسبية:\n";

$accountBalancesFromGL = DB::table('gl_entry_lines as gel')
    ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
    ->join('accounts as a', 'gel.account_id', '=', 'a.AccountID')
    ->where('ge.status', 'posted')
    ->select(
        'gel.account_id',
        'a.AccountName',
        'a.AccountType',
        DB::raw('SUM(gel.debit) as total_debit'),
        DB::raw('SUM(gel.credit) as total_credit'),
        DB::raw('SUM(gel.debit - gel.credit) as net_balance')
    )
    ->groupBy('gel.account_id', 'a.AccountName', 'a.AccountType')
    ->orderBy('a.AccountType')
    ->orderBy('a.AccountName')
    ->get();

echo "   الأرصدة المحسوبة من القيود:\n";
$glDebitTotal = 0;
$glCreditTotal = 0;

foreach ($accountBalancesFromGL as $account) {
    $netBalance = (float) $account->net_balance;
    if (abs($netBalance) > 0.01) { // فقط الحسابات التي لها أرصدة
        echo sprintf("   - %s (%s): %s\n", 
            $account->AccountName,
            $account->AccountType,
            number_format($netBalance, 2)
        );
        
        // تصنيف الحسابات حسب طبيعتها المحاسبية
        $debitNatureTypes = ['Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory'];
        $creditNatureTypes = ['Liability', 'Revenue', 'Equity', 'Capital'];
        
        if (in_array($account->AccountType, $debitNatureTypes) || $account->AccountType === 'Customer') {
            // حسابات طبيعتها مدينة
            if ($netBalance >= 0) {
                $glDebitTotal += $netBalance;
            } else {
                $glCreditTotal += abs($netBalance);
            }
        } elseif (in_array($account->AccountType, $creditNatureTypes) || $account->AccountType === 'Supplier') {
            // حسابات طبيعتها دائنة
            if ($netBalance <= 0) {
                $glCreditTotal += abs($netBalance);
            } else {
                $glDebitTotal += $netBalance;
            }
        }
    }
}

echo "\n   ملخص الأرصدة من القيود:\n";
echo "   إجمالي الجانب المدين: " . number_format($glDebitTotal, 2) . "\n";
echo "   إجمالي الجانب الدائن: " . number_format($glCreditTotal, 2) . "\n";
echo "   الفرق: " . number_format(abs($glDebitTotal - $glCreditTotal), 2) . "\n";

if (abs($glDebitTotal - $glCreditTotal) < 0.01) {
    echo "   ✅ ميزان المراجعة متوازن (من القيود)\n";
} else {
    echo "   ❌ ميزان المراجعة غير متوازن (من القيود)\n";
}

// 3. فحص الأرصدة في جدول account_balances
echo "\n3. فحص الأرصدة في جدول account_balances:\n";

$accountBalances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->join('currencies as c', 'ab.CurrencyID', '=', 'c.CurrencyID')
    ->select('a.AccountID', 'a.AccountName', 'a.AccountType', 'c.CurrencyCode', 'ab.CurrentBalance')
    ->orderBy('a.AccountType')
    ->orderBy('a.AccountName')
    ->get();

echo "   الأرصدة في جدول account_balances:\n";
$abDebitTotal = 0;
$abCreditTotal = 0;

foreach ($accountBalances as $balance) {
    $amount = (float) $balance->CurrentBalance;
    if (abs($amount) > 0.01) { // فقط الحسابات التي لها أرصدة
        echo sprintf("   - %s (%s): %s %s\n", 
            $balance->AccountName,
            $balance->AccountType,
            number_format($amount, 2),
            $balance->CurrencyCode
        );
        
        // تصنيف الحسابات حسب طبيعتها المحاسبية
        $debitNatureTypes = ['Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory'];
        $creditNatureTypes = ['Liability', 'Revenue', 'Equity', 'Capital'];
        
        if (in_array($balance->AccountType, $debitNatureTypes) || $balance->AccountType === 'Customer') {
            // حسابات طبيعتها مدينة
            if ($amount >= 0) {
                $abDebitTotal += $amount;
            } else {
                $abCreditTotal += abs($amount);
            }
        } elseif (in_array($balance->AccountType, $creditNatureTypes) || $balance->AccountType === 'Supplier') {
            // حسابات طبيعتها دائنة
            if ($amount <= 0) {
                $abCreditTotal += abs($amount);
            } else {
                $abDebitTotal += $amount;
            }
        }
    }
}

echo "\n   ملخص الأرصدة من account_balances:\n";
echo "   إجمالي الجانب المدين: " . number_format($abDebitTotal, 2) . "\n";
echo "   إجمالي الجانب الدائن: " . number_format($abCreditTotal, 2) . "\n";
echo "   الفرق: " . number_format(abs($abDebitTotal - $abCreditTotal), 2) . "\n";

if (abs($abDebitTotal - $abCreditTotal) < 0.01) {
    echo "   ✅ ميزان المراجعة متوازن (من account_balances)\n";
} else {
    echo "   ❌ ميزان المراجعة غير متوازن (من account_balances)\n";
}

// 4. مقارنة الأرصدة بين المصدرين
echo "\n4. مقارنة الأرصدة بين القيود و account_balances:\n";

$differences = [];
foreach ($accountBalancesFromGL as $glAccount) {
    $accountId = $glAccount->account_id;
    $glBalance = (float) $glAccount->net_balance;

    // البحث عن الرصيد المقابل في account_balances
    $abAccount = $accountBalances->where('AccountID', $accountId)->first();
    $abBalance = $abAccount ? (float) $abAccount->CurrentBalance : 0;

    $difference = abs($glBalance - $abBalance);
    if ($difference > 0.01) {
        $differences[] = [
            'account_id' => $accountId,
            'account_name' => $glAccount->AccountName,
            'gl_balance' => $glBalance,
            'ab_balance' => $abBalance,
            'difference' => $difference
        ];
    }
}

if (empty($differences)) {
    echo "   ✅ جميع الأرصدة متطابقة بين المصدرين\n";
} else {
    echo "   ❌ يوجد اختلافات في الأرصدة:\n";
    foreach ($differences as $diff) {
        echo sprintf("   - %s (ID: %d):\n", $diff['account_name'], $diff['account_id']);
        echo sprintf("     القيود: %s | account_balances: %s | الفرق: %s\n",
            number_format($diff['gl_balance'], 2),
            number_format($diff['ab_balance'], 2),
            number_format($diff['difference'], 2)
        );
    }
}

// 5. التشخيص النهائي والتوصيات
echo "\n5. التشخيص النهائي:\n";

$glBalanced = abs($glDebitTotal - $glCreditTotal) < 0.01;
$abBalanced = abs($abDebitTotal - $abCreditTotal) < 0.01;
$balancesMatch = empty($differences);

if ($glBalanced && $abBalanced && $balancesMatch) {
    echo "   🎉 النظام المحاسبي سليم تماماً!\n";
    echo "   ✅ القيود متوازنة\n";
    echo "   ✅ ميزان المراجعة متوازن\n";
    echo "   ✅ الأرصدة متطابقة\n";
} else {
    echo "   ⚠️ يوجد مشاكل تحتاج إصلاح:\n";

    if (!$glBalanced) {
        echo "   ❌ ميزان المراجعة غير متوازن (من القيود)\n";
    }

    if (!$abBalanced) {
        echo "   ❌ ميزان المراجعة غير متوازن (من account_balances)\n";
    }

    if (!$balancesMatch) {
        echo "   ❌ الأرصدة غير متطابقة بين المصدرين\n";
        echo "   💡 يُنصح بتشغيل: php artisan accounting:fix\n";
    }
}

echo "\n=== انتهى الفحص الشامل ===\n";
