<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إنشاء قيد تسوية لإصلاح عدم التوازن ===\n\n";

// 1. تحليل المشكلة
echo "1. تحليل المشكلة:\n";

$scrapGoldBalance = DB::table('account_balances as ab')
    ->join('accounts as a', 'ab.AccountID', '=', 'a.AccountID')
    ->where('ab.AccountID', 122) // مخزون الذهب الكسر
    ->select('a.AccountName', 'ab.CurrentBalance')
    ->first();

if ($scrapGoldBalance) {
    echo "   مخزون الذهب الكسر: " . number_format($scrapGoldBalance->CurrentBalance, 2) . "\n";
    
    if ($scrapGoldBalance->CurrentBalance < 0) {
        $adjustmentAmount = abs($scrapGoldBalance->CurrentBalance);
        echo "   المبلغ المطلوب للتسوية: " . number_format($adjustmentAmount, 2) . "\n";
        
        // 2. إنشاء قيد التسوية
        echo "\n2. إنشاء قيد التسوية...\n";
        
        try {
            DB::beginTransaction();
            
            // إنشاء القيد الرئيسي
            $entryId = DB::table('gl_entries')->insertGetId([
                'entry_no' => 'ADJ-' . now()->format('Ymd-His'),
                'entry_date' => now()->format('Y-m-d'),
                'description' => 'قيد تسوية مخزون الذهب الكسر - إصلاح الرصيد السالب',
                'currency_id' => 1,
                'total_debit' => $adjustmentAmount,
                'total_credit' => $adjustmentAmount,
                'status' => 'posted',
                'posted_at' => now(),
                'created_by' => 1, // افتراض أن المستخدم رقم 1 هو المدير
                'source_type' => 'adjustment',
                'source_id' => 0,
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // سطر القيد الأول: مدين مخزون الذهب الكسر
            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => 122, // مخزون الذهب الكسر
                'line_no' => 1,
                'debit' => $adjustmentAmount,
                'credit' => 0,
                'memo' => 'تسوية مخزون الذهب الكسر',
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // سطر القيد الثاني: دائن حساب التسوية (سنستخدم حساب أرباح وخسائر مرحلة)
            $adjustmentAccountId = 302; // أرباح وخسائر مرحلة

            DB::table('gl_entry_lines')->insert([
                'entry_id' => $entryId,
                'account_id' => $adjustmentAccountId,
                'line_no' => 2,
                'debit' => 0,
                'credit' => $adjustmentAmount,
                'memo' => 'تسوية مخزون الذهب الكسر - أرباح وخسائر',
                'created_at' => now(),
                'updated_at' => now()
            ]);
            
            // 3. تحديث أرصدة الحسابات
            echo "   تحديث الأرصدة...\n";
            
            // تحديث رصيد مخزون الذهب الكسر
            DB::table('account_balances')
                ->where('AccountID', 122)
                ->update([
                    'CurrentBalance' => 0, // سيصبح صفر بعد التسوية
                    'updated_at' => now()
                ]);
            
            // إنشاء أو تحديث رصيد حساب أرباح وخسائر مرحلة
            $existingBalance = DB::table('account_balances')
                ->where('AccountID', $adjustmentAccountId)
                ->where('CurrencyID', 1)
                ->first();
            
            if ($existingBalance) {
                DB::table('account_balances')
                    ->where('AccountID', $adjustmentAccountId)
                    ->where('CurrencyID', 1)
                    ->update([
                        'CurrentBalance' => $existingBalance->CurrentBalance - $adjustmentAmount,
                        'updated_at' => now()
                    ]);
            } else {
                DB::table('account_balances')->insert([
                    'AccountID' => $adjustmentAccountId,
                    'CurrencyID' => 1,
                    'CurrentBalance' => -$adjustmentAmount,
                    'updated_at' => now()
                ]);
            }
            
            DB::commit();
            
            echo "   ✅ تم إنشاء قيد التسوية بنجاح (رقم القيد: $entryId)\n";
            
        } catch (Exception $e) {
            DB::rollback();
            echo "   ❌ خطأ في إنشاء قيد التسوية: " . $e->getMessage() . "\n";
            exit(1);
        }
        
        // 4. التحقق من التوازن بعد التسوية
        echo "\n3. التحقق من التوازن بعد التسوية...\n";
        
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
            echo "   ✅ الميزان متوازن الآن!\n";
        } else {
            echo "   ❌ الميزان لا يزال غير متوازن\n";
        }
        
    } else {
        echo "   ✅ مخزون الذهب الكسر له رصيد موجب، لا حاجة للتسوية\n";
    }
} else {
    echo "   ❌ لم يتم العثور على حساب مخزون الذهب الكسر\n";
}

echo "\n=== انتهى إنشاء قيد التسوية ===\n";
