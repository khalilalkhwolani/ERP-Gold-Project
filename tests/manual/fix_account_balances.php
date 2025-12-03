<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إصلاح أرصدة الحسابات ===\n\n";

try {
    DB::beginTransaction();
    
    echo "🔍 1. فحص الوضع الحالي:\n";
    
    // فحص إجمالي الأرصدة الحالية
    $currentTotal = DB::table('account_balances')->sum('CurrentBalance');
    echo "   إجمالي الأرصدة الحالية: " . number_format($currentTotal, 2) . "\n";
    
    // فحص توازن القيود
    $totalDebit = DB::table('gl_entry_lines as gel')
        ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
        ->where('ge.status', 'posted')
        ->sum('gel.debit');
    
    $totalCredit = DB::table('gl_entry_lines as gel')
        ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
        ->where('ge.status', 'posted')
        ->sum('gel.credit');
    
    echo "   إجمالي المدين في القيود: " . number_format($totalDebit, 2) . "\n";
    echo "   إجمالي الدائن في القيود: " . number_format($totalCredit, 2) . "\n";
    echo "   فرق القيود: " . number_format($totalDebit - $totalCredit, 2) . "\n\n";
    
    if (abs($totalDebit - $totalCredit) > 0.01) {
        echo "❌ خطأ: القيود المحاسبية غير متوازنة! يجب إصلاح القيود أولاً.\n";
        DB::rollBack();
        exit(1);
    }
    
    echo "✅ القيود المحاسبية متوازنة\n\n";
    
    echo "🔧 2. إعادة حساب جميع الأرصدة:\n";
    
    // مسح جميع الأرصدة الحالية
    echo "   مسح الأرصدة الحالية...\n";
    DB::table('account_balances')->update(['CurrentBalance' => 0]);
    
    // حساب الأرصدة الجديدة من القيود
    echo "   حساب الأرصدة من القيود المحاسبية...\n";
    
    $newBalances = DB::table('gl_entry_lines as gel')
        ->join('gl_entries as ge', 'gel.entry_id', '=', 'ge.id')
        ->where('ge.status', 'posted')
        ->select(
            'gel.account_id',
            'ge.currency_id',
            DB::raw('SUM(gel.debit - gel.credit) as net_balance')
        )
        ->groupBy('gel.account_id', 'ge.currency_id')
        ->get();
    
    $updatedCount = 0;
    $createdCount = 0;
    
    foreach ($newBalances as $balance) {
        // التحقق من وجود السجل
        $exists = DB::table('account_balances')
            ->where('AccountID', $balance->account_id)
            ->where('CurrencyID', $balance->currency_id)
            ->exists();
        
        if ($exists) {
            // تحديث الرصيد الموجود
            DB::table('account_balances')
                ->where('AccountID', $balance->account_id)
                ->where('CurrencyID', $balance->currency_id)
                ->update([
                    'CurrentBalance' => $balance->net_balance,
                    'updated_at' => now()
                ]);
            $updatedCount++;
        } else {
            // إنشاء رصيد جديد
            DB::table('account_balances')->insert([
                'AccountID' => $balance->account_id,
                'CurrencyID' => $balance->currency_id,
                'CurrentBalance' => $balance->net_balance,
                'updated_at' => now()
            ]);
            $createdCount++;
        }
        
        // عرض تفاصيل الحساب
        $accountName = DB::table('accounts')
            ->where('AccountID', $balance->account_id)
            ->value('AccountName');
        
        echo "   ✅ {$accountName} (ID: {$balance->account_id}): " . number_format($balance->net_balance, 2) . "\n";
    }
    
    echo "\n📊 3. ملخص العملية:\n";
    echo "   عدد الأرصدة المُحدثة: {$updatedCount}\n";
    echo "   عدد الأرصدة المُنشأة: {$createdCount}\n";
    
    // فحص التوازن الجديد
    $newTotal = DB::table('account_balances')->sum('CurrentBalance');
    echo "   إجمالي الأرصدة الجديدة: " . number_format($newTotal, 2) . "\n";
    
    // فحص التوازن حسب طبيعة الحسابات
    echo "\n🔍 4. فحص التوازن حسب طبيعة الحسابات:\n";
    
    $balancesByType = DB::table('account_balances as ab')
        ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
        ->select(
            'a.AccountType',
            DB::raw('SUM(ab.CurrentBalance) as total_balance'),
            DB::raw('COUNT(*) as account_count')
        )
        ->where('ab.CurrentBalance', '!=', 0)
        ->groupBy('a.AccountType')
        ->get();
    
    $debitSide = 0;
    $creditSide = 0;
    
    foreach ($balancesByType as $typeBalance) {
        echo "   {$typeBalance->AccountType}: " . number_format($typeBalance->total_balance, 2) . " ({$typeBalance->account_count} حساب)\n";
        
        // تصنيف الأرصدة حسب الطبيعة المحاسبية
        if (in_array($typeBalance->AccountType, ['Asset', 'Expense'])) {
            $debitSide += $typeBalance->total_balance;
        } elseif (in_array($typeBalance->AccountType, ['Liability', 'Equity', 'Revenue'])) {
            $creditSide += abs($typeBalance->total_balance); // أخذ القيمة المطلقة للأرصدة السالبة
        } elseif ($typeBalance->AccountType === 'Customer') {
            $debitSide += max(0, $typeBalance->total_balance); // الأرصدة الموجبة فقط
            $creditSide += abs(min(0, $typeBalance->total_balance)); // الأرصدة السالبة
        } elseif ($typeBalance->AccountType === 'Supplier') {
            $creditSide += max(0, abs($typeBalance->total_balance)); // الأرصدة السالبة (دائنة)
            $debitSide += max(0, $typeBalance->total_balance); // الأرصدة الموجبة (مدينة)
        }
    }
    
    echo "\n📊 ملخص التوازن:\n";
    echo "   إجمالي الجانب المدين: " . number_format($debitSide, 2) . "\n";
    echo "   إجمالي الجانب الدائن: " . number_format($creditSide, 2) . "\n";
    echo "   الفرق: " . number_format($debitSide - $creditSide, 2) . "\n";
    
    if (abs($debitSide - $creditSide) <= 0.01) {
        echo "   ✅ ميزان المراجعة متوازن!\n";
    } else {
        echo "   ⚠️ ميزان المراجعة غير متوازن - قد يكون بسبب طبيعة الحسابات\n";
    }
    
    // عرض الأرصدة النهائية
    echo "\n📋 5. الأرصدة النهائية (غير الصفرية):\n";
    $finalBalances = DB::table('account_balances as ab')
        ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
        ->where('ab.CurrentBalance', '!=', 0)
        ->orderBy('ab.CurrentBalance', 'desc')
        ->get(['a.AccountName', 'ab.AccountID', 'ab.CurrentBalance', 'a.AccountType']);
    
    foreach ($finalBalances as $balance) {
        $sign = $balance->CurrentBalance >= 0 ? '+' : '';
        echo "   {$balance->AccountName} ({$balance->AccountType}): {$sign}" . number_format($balance->CurrentBalance, 2) . "\n";
    }
    
    DB::commit();
    
    echo "\n✅ تم إصلاح أرصدة الحسابات بنجاح!\n";
    echo "💡 يُنصح بفحص ميزان المراجعة للتأكد من صحة النتائج\n";
    
} catch (Exception $e) {
    DB::rollBack();
    echo "\n❌ حدث خطأ أثناء الإصلاح: " . $e->getMessage() . "\n";
    echo "تم التراجع عن جميع التغييرات\n";
    exit(1);
}

echo "\n=== انتهى الإصلاح ===\n";
