<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== تشخيص مشكلة عدم التوازن المحاسبي ===\n\n";

// 1. فحص القيود المحاسبية الحديثة
echo "🔍 1. فحص القيود المحاسبية الحديثة:\n";
$recentEntries = DB::table('gl_entries')
    ->orderBy('id', 'desc')
    ->limit(5)
    ->get(['id', 'entry_no', 'entry_date', 'description', 'total_debit', 'total_credit', 'status']);

foreach ($recentEntries as $entry) {
    echo "   القيد #{$entry->id}: {$entry->entry_no} - {$entry->description}\n";
    echo "   التاريخ: {$entry->entry_date} | المدين: {$entry->total_debit} | الدائن: {$entry->total_credit} | الحالة: {$entry->status}\n";
    
    // فحص سطور هذا القيد
    $lines = DB::table('gl_entry_lines as gel')
        ->join('accounts as a', 'gel.account_id', '=', 'a.AccountID')
        ->where('gel.entry_id', $entry->id)
        ->get(['gel.line_no', 'a.AccountName', 'gel.debit', 'gel.credit', 'gel.memo']);
    
    foreach ($lines as $line) {
        echo "      السطر {$line->line_no}: {$line->AccountName} | مدين: {$line->debit} | دائن: {$line->credit}\n";
        if ($line->memo) {
            echo "         الملاحظة: {$line->memo}\n";
        }
    }
    echo "\n";
}

// 2. فحص المعاملات الحديثة
echo "🔍 2. فحص المعاملات الحديثة:\n";
$recentTransactions = DB::table('transactions')
    ->orderBy('TransactionID', 'desc')
    ->limit(3)
    ->get();

foreach ($recentTransactions as $transaction) {
    echo "   المعاملة #{$transaction->TransactionID}: {$transaction->TransactionNumber}\n";
    echo "   النوع: {$transaction->TransactionType} | المبلغ: {$transaction->TotalAmount} | التاريخ: {$transaction->TransactionDate}\n";
    
    // فحص تفاصيل المعاملة
    $details = DB::table('transactiondetails as td')
        ->join('inventory_items as ii', 'td.ItemID', '=', 'ii.ItemID')
        ->where('td.TransactionID', $transaction->TransactionID)
        ->get(['ii.ItemCode', 'td.Weight', 'td.GoldPricePerGram', 'td.LaborCost', 'td.StonePrice', 'td.LineTotal']);
    
    foreach ($details as $detail) {
        echo "      العنصر: {$detail->ItemCode} | الوزن: {$detail->Weight} | السعر/جرام: {$detail->GoldPricePerGram}\n";
        echo "      المصنعية: {$detail->LaborCost} | الأحجار: {$detail->StonePrice} | الإجمالي: {$detail->LineTotal}\n";
    }
    echo "\n";
}

// 3. فحص الأرصدة الحالية في account_balances
echo "🔍 3. فحص الأرصدة في account_balances:\n";
$balances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->where('ab.CurrentBalance', '!=', 0)
    ->orderBy('ab.CurrentBalance', 'desc')
    ->get(['a.AccountName', 'a.AccountID', 'ab.CurrentBalance', 'ab.CurrencyID']);

foreach ($balances as $balance) {
    echo "   {$balance->AccountName} (ID: {$balance->AccountID}): {$balance->CurrentBalance}\n";
}

// 4. حساب الأرصدة من القيود المحاسبية
echo "\n🔍 4. حساب الأرصدة من القيود المحاسبية:\n";
$calculatedBalances = DB::table('gl_entry_lines as gel')
    ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
    ->join('accounts as a', 'gel.account_id', '=', 'a.AccountID')
    ->where('ge.status', 'posted')
    ->select(
        'a.AccountName',
        'gel.account_id',
        DB::raw('SUM(gel.debit - gel.credit) as calculated_balance')
    )
    ->groupBy('gel.account_id', 'a.AccountName')
    ->having('calculated_balance', '!=', 0)
    ->orderBy('calculated_balance', 'desc')
    ->get();

foreach ($calculatedBalances as $balance) {
    echo "   {$balance->AccountName} (ID: {$balance->account_id}): {$balance->calculated_balance}\n";
}

// 5. مقارنة الأرصدة
echo "\n🔍 5. مقارنة الأرصدة بين المصدرين:\n";

// أولاً، احصل على الأرصدة من account_balances
$accountBalances = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->where('ab.CurrencyID', 1)
    ->select('a.AccountName', 'ab.AccountID', 'ab.CurrentBalance')
    ->get()
    ->keyBy('AccountID');

// ثانياً، احصل على الأرصدة المحسوبة من القيود
$glBalances = DB::table('gl_entry_lines as gel')
    ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
    ->join('accounts as a', 'gel.account_id', '=', 'a.AccountID')
    ->where('ge.status', 'posted')
    ->select(
        'a.AccountName',
        'gel.account_id',
        DB::raw('SUM(gel.debit - gel.credit) as gl_balance')
    )
    ->groupBy('gel.account_id', 'a.AccountName')
    ->get()
    ->keyBy('account_id');

// مقارنة الأرصدة
$differences = [];
$allAccountIds = collect($accountBalances->keys())->merge($glBalances->keys())->unique();

foreach ($allAccountIds as $accountId) {
    $accountBalance = $accountBalances->get($accountId);
    $glBalance = $glBalances->get($accountId);

    $abAmount = $accountBalance ? $accountBalance->CurrentBalance : 0;
    $glAmount = $glBalance ? $glBalance->gl_balance : 0;
    $diff = $abAmount - $glAmount;

    if (abs($diff) > 0.01) {
        $accountName = $accountBalance ? $accountBalance->AccountName : ($glBalance ? $glBalance->AccountName : "حساب غير معروف");
        $differences[] = [
            'account_id' => $accountId,
            'account_name' => $accountName,
            'account_balance' => $abAmount,
            'gl_balance' => $glAmount,
            'difference' => $diff
        ];
    }
}

if (count($differences) > 0) {
    echo "   ❌ يوجد اختلافات في الأرصدة:\n";
    foreach ($differences as $diff) {
        echo "   {$diff['account_name']} (ID: {$diff['account_id']}):\n";
        echo "      account_balances: {$diff['account_balance']}\n";
        echo "      من القيود: {$diff['gl_balance']}\n";
        echo "      الفرق: {$diff['difference']}\n\n";
    }
} else {
    echo "   ✅ جميع الأرصدة متطابقة\n";
}

// 6. فحص آخر عمليات تحديث الأرصدة
echo "🔍 6. فحص آخر تحديثات الأرصدة:\n";
$recentUpdates = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->whereNotNull('ab.updated_at')
    ->orderBy('ab.updated_at', 'desc')
    ->limit(10)
    ->get(['a.AccountName', 'ab.CurrentBalance', 'ab.updated_at']);

foreach ($recentUpdates as $update) {
    echo "   {$update->AccountName}: {$update->CurrentBalance} (آخر تحديث: {$update->updated_at})\n";
}

// 7. التشخيص النهائي
echo "\n" . str_repeat("=", 60) . "\n";
echo "🎯 التشخيص النهائي:\n\n";

$totalGLDebit = DB::table('gl_entry_lines as gel')
    ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
    ->where('ge.status', 'posted')
    ->sum('gel.debit');

$totalGLCredit = DB::table('gl_entry_lines as gel')
    ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
    ->where('ge.status', 'posted')
    ->sum('gel.credit');

$totalAccountBalances = DB::table('account_balances')->sum('CurrentBalance');

echo "إجمالي المدين في القيود: " . number_format($totalGLDebit, 2) . "\n";
echo "إجمالي الدائن في القيود: " . number_format($totalGLCredit, 2) . "\n";
echo "فرق القيود: " . number_format($totalGLDebit - $totalGLCredit, 2) . "\n";
echo "إجمالي الأرصدة في account_balances: " . number_format($totalAccountBalances, 2) . "\n";

if (abs($totalGLDebit - $totalGLCredit) > 0.01) {
    echo "\n❌ المشكلة الأساسية: القيود المحاسبية غير متوازنة!\n";
    echo "💡 الحل: مراجعة القيود المحاسبية وإصلاح عدم التوازن\n";
} elseif (count($differences) > 0) {
    echo "\n❌ المشكلة: عدم تطابق الأرصدة بين القيود وجدول account_balances\n";
    echo "💡 الحل: إعادة حساب الأرصدة من القيود المحاسبية\n";
} else {
    echo "\n✅ النظام متوازن محاسبياً\n";
}

echo "\n=== انتهى التشخيص ===\n";
