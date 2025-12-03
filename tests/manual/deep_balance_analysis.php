<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تحليل عميق لمشكلة التوازن ===\n\n";

// 1. فحص جميع الأرصدة مع تصنيفها الصحيح
echo "1. تحليل الأرصدة مع التصنيف الصحيح:\n";

$balances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->join('currencies as c', 'ab.CurrencyID', '=', 'c.CurrencyID')
    ->select('a.AccountID', 'a.AccountName', 'a.AccountType', 'c.CurrencyCode', 'ab.CurrentBalance')
    ->orderBy('a.AccountType')
    ->orderBy('a.AccountName')
    ->get();

$debitSide = 0;
$creditSide = 0;

echo "   الحسابات والأرصدة:\n";
foreach ($balances as $balance) {
    $amount = (float) $balance->CurrentBalance;
    $accountType = $balance->AccountType;
    
    // تصنيف الحسابات حسب طبيعتها الصحيحة
    $debitNatureTypes = ['Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory'];
    $creditNatureTypes = ['Liability', 'Revenue', 'Equity', 'Capital'];
    $specialTypes = ['Customer', 'Supplier']; // هذه تحتاج معاملة خاصة
    
    $nature = '';
    $debitAmount = 0;
    $creditAmount = 0;
    
    if (in_array($accountType, $debitNatureTypes)) {
        $nature = 'مدينة';
        if ($amount >= 0) {
            $debitAmount = $amount;
            $debitSide += $amount;
        } else {
            $creditAmount = abs($amount);
            $creditSide += abs($amount);
        }
    } elseif (in_array($accountType, $creditNatureTypes)) {
        $nature = 'دائنة';
        if ($amount <= 0) {
            $creditAmount = abs($amount);
            $creditSide += abs($amount);
        } else {
            $debitAmount = $amount;
            $debitSide += $amount;
        }
    } elseif ($accountType === 'Customer') {
        $nature = 'عميل (مدينة)';
        if ($amount >= 0) {
            $debitAmount = $amount;
            $debitSide += $amount;
        } else {
            $creditAmount = abs($amount);
            $creditSide += abs($amount);
        }
    } elseif ($accountType === 'Supplier') {
        $nature = 'مورد (دائنة)';
        if ($amount <= 0) {
            $creditAmount = abs($amount);
            $creditSide += abs($amount);
        } else {
            $debitAmount = $amount;
            $debitSide += $amount;
        }
    } else {
        $nature = 'غير محدد';
        echo "   ⚠️ نوع حساب غير معروف: $accountType\n";
    }
    
    echo sprintf("   %s (%s) [%s]: %s - طبيعة %s\n", 
        $balance->AccountName, 
        $accountType,
        $balance->CurrencyCode,
        number_format($amount, 2),
        $nature
    );
    
    if ($debitAmount > 0) {
        echo sprintf("      → مدين: %s\n", number_format($debitAmount, 2));
    }
    if ($creditAmount > 0) {
        echo sprintf("      → دائن: %s\n", number_format($creditAmount, 2));
    }
}

echo "\n2. ملخص التوازن:\n";
echo "   إجمالي الجانب المدين: " . number_format($debitSide, 2) . "\n";
echo "   إجمالي الجانب الدائن: " . number_format($creditSide, 2) . "\n";
echo "   الفرق: " . number_format(abs($debitSide - $creditSide), 2) . "\n";

if (abs($debitSide - $creditSide) < 0.01) {
    echo "   ✅ الميزان متوازن\n";
} else {
    echo "   ❌ الميزان غير متوازن\n";
}

// 3. فحص القيود المحاسبية للتأكد من صحتها
echo "\n3. فحص القيود المحاسبية:\n";

$glTotals = DB::table('gl_entries as ge')
    ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
    ->where('ge.status', 'posted')
    ->select(DB::raw('SUM(gel.debit) as total_debit'), DB::raw('SUM(gel.credit) as total_credit'))
    ->first();

echo "   إجمالي مدين القيود: " . number_format($glTotals->total_debit, 2) . "\n";
echo "   إجمالي دائن القيود: " . number_format($glTotals->total_credit, 2) . "\n";
echo "   فرق القيود: " . number_format(abs($glTotals->total_debit - $glTotals->total_credit), 2) . "\n";

// 4. تحليل الحسابات التي تسبب عدم التوازن
echo "\n4. تحليل مصادر عدم التوازن:\n";

// فحص الحسابات ذات الأرصدة الكبيرة
$largeBalances = $balances->filter(function($balance) {
    return abs($balance->CurrentBalance) > 100000;
});

echo "   الحسابات ذات الأرصدة الكبيرة (أكثر من 100,000):\n";
foreach ($largeBalances as $balance) {
    echo sprintf("   - %s: %s %s\n", 
        $balance->AccountName,
        number_format($balance->CurrentBalance, 2),
        $balance->CurrencyCode
    );
}

// 5. اقتراح الحل
echo "\n5. تحليل المشكلة والحل المقترح:\n";

// المشكلة الأساسية: مخزون الذهب الكسر له رصيد سالب كبير
$scrapGoldBalance = $balances->where('AccountID', 122)->first();
if ($scrapGoldBalance && $scrapGoldBalance->CurrentBalance < 0) {
    echo "   🔍 المشكلة الرئيسية: مخزون الذهب الكسر له رصيد سالب " . number_format($scrapGoldBalance->CurrentBalance, 2) . "\n";
    echo "   💡 هذا يعني أن هناك مبيعات كسر ذهب أكثر من المشتريات\n";
    echo "   💡 يجب مراجعة عمليات شراء وبيع الكسر أو إضافة قيد تسوية\n";
}

echo "\n=== انتهى التحليل العميق ===\n";
