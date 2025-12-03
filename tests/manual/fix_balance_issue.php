<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إصلاح مشكلة عدم توازن الميزان ===\n\n";

// 1. حساب الأرصدة الصحيحة من القيود المحاسبية
echo "1. حساب الأرصدة الصحيحة من القيود المحاسبية...\n";

$correctBalances = DB::table('gl_entries as ge')
    ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
    ->where('ge.status', 'posted')
    ->select('gel.account_id', DB::raw('SUM(gel.debit - gel.credit) as calculated_balance'))
    ->groupBy('gel.account_id')
    ->get()
    ->keyBy('account_id');

echo "   تم حساب الأرصدة لـ " . $correctBalances->count() . " حساب\n";

// 2. مقارنة الأرصدة الحالية مع الأرصدة المحسوبة
echo "\n2. مقارنة الأرصدة:\n";

$currentBalances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->select('ab.AccountID', 'a.AccountName', 'ab.CurrentBalance')
    ->get()
    ->keyBy('AccountID');

$discrepancies = [];

foreach ($correctBalances as $accountId => $correctData) {
    $correctBalance = (float) $correctData->calculated_balance;
    $currentBalance = isset($currentBalances[$accountId]) ? (float) $currentBalances[$accountId]->CurrentBalance : 0;
    
    if (abs($correctBalance - $currentBalance) > 0.01) {
        $account = DB::table('accounts')->where('AccountID', $accountId)->first();
        $discrepancies[] = [
            'account_id' => $accountId,
            'account_name' => $account ? $account->AccountName : "حساب $accountId",
            'current_balance' => $currentBalance,
            'correct_balance' => $correctBalance,
            'difference' => $correctBalance - $currentBalance
        ];
        
        echo sprintf("   ❌ %s (ID: %d): الحالي %s، الصحيح %s، الفرق %s\n",
            $account ? $account->AccountName : "حساب $accountId",
            $accountId,
            number_format($currentBalance, 2),
            number_format($correctBalance, 2),
            number_format($correctBalance - $currentBalance, 2)
        );
    } else {
        $account = DB::table('accounts')->where('AccountID', $accountId)->first();
        echo sprintf("   ✅ %s (ID: %d): متطابق %s\n",
            $account ? $account->AccountName : "حساب $accountId",
            $accountId,
            number_format($correctBalance, 2)
        );
    }
}

// 3. إصلاح الأرصدة الخاطئة
if (!empty($discrepancies)) {
    echo "\n3. إصلاح الأرصدة الخاطئة...\n";
    
    foreach ($discrepancies as $discrepancy) {
        $accountId = $discrepancy['account_id'];
        $correctBalance = $discrepancy['correct_balance'];
        
        // تحديث الرصيد في جدول account_balances
        $updated = DB::table('account_balances')
            ->where('AccountID', $accountId)
            ->update([
                'CurrentBalance' => $correctBalance,
                'updated_at' => now()
            ]);
        
        if ($updated) {
            echo sprintf("   ✅ تم تحديث رصيد %s إلى %s\n",
                $discrepancy['account_name'],
                number_format($correctBalance, 2)
            );
        } else {
            echo sprintf("   ❌ فشل في تحديث رصيد %s\n", $discrepancy['account_name']);
        }
    }
} else {
    echo "\n3. ✅ جميع الأرصدة صحيحة، لا حاجة للإصلاح\n";
}

// 4. التحقق من التوازن بعد الإصلاح
echo "\n4. التحقق من التوازن بعد الإصلاح...\n";

$balances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->select('a.AccountType', 'ab.CurrentBalance')
    ->get();

$totalDebit = 0;
$totalCredit = 0;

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
    echo "   ✅ الميزان متوازن الآن!\n";
} else {
    echo "   ❌ الميزان لا يزال غير متوازن\n";
}

echo "\n=== انتهى الإصلاح ===\n";
