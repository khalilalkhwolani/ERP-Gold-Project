<?php
require __DIR__.'/vendor/autoload.php';
$app = require_once __DIR__.'/bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إنشاء الأرصدة الافتتاحية ===\n\n";

echo "هذا الملف يساعدك في إنشاء الأرصدة الافتتاحية بعد تصفير النظام\n\n";

// عرض الحسابات المتاحة
echo "📋 الحسابات المتاحة:\n";

$accounts = DB::table('accounts')
    ->where('IsActive', 1)
    ->orderBy('AccountType')
    ->orderBy('AccountName')
    ->get();

$accountsByType = [];
foreach ($accounts as $account) {
    $accountsByType[$account->AccountType][] = $account;
}

foreach ($accountsByType as $type => $typeAccounts) {
    echo "\n🔹 {$type}:\n";
    foreach ($typeAccounts as $account) {
        echo "   {$account->AccountID} - {$account->AccountName}\n";
    }
}

// عرض العملات المتاحة
echo "\n💰 العملات المتاحة:\n";
$currencies = DB::table('currencies')->get();
foreach ($currencies as $currency) {
    $default = $currency->IsDefault ? ' (افتراضية)' : '';
    echo "   {$currency->CurrencyID} - {$currency->CurrencyCode}: {$currency->CurrencyName}{$default}\n";
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "📝 إدخال الأرصدة الافتتاحية:\n\n";

$openingBalances = [];
$totalDebit = 0;
$totalCredit = 0;

while (true) {
    echo "أدخل معرف الحساب (أو 'done' للانتهاء): ";
    $accountId = trim(fgets(STDIN));
    
    if (strtolower($accountId) === 'done') {
        break;
    }
    
    if (!is_numeric($accountId)) {
        echo "❌ يجب أن يكون معرف الحساب رقماً\n";
        continue;
    }
    
    $account = DB::table('accounts')->where('AccountID', $accountId)->first();
    if (!$account) {
        echo "❌ الحساب غير موجود\n";
        continue;
    }
    
    echo "الحساب: {$account->AccountName} ({$account->AccountType})\n";
    
    echo "أدخل معرف العملة (افتراضي 1): ";
    $currencyId = trim(fgets(STDIN));
    if (empty($currencyId)) {
        $currencyId = 1;
    }
    
    $currency = DB::table('currencies')->where('CurrencyID', $currencyId)->first();
    if (!$currency) {
        echo "❌ العملة غير موجودة\n";
        continue;
    }
    
    echo "العملة: {$currency->CurrencyCode}\n";
    
    echo "أدخل الرصيد الافتتاحي: ";
    $balance = trim(fgets(STDIN));
    
    if (!is_numeric($balance)) {
        echo "❌ يجب أن يكون الرصيد رقماً\n";
        continue;
    }
    
    $balance = (float) $balance;
    
    // تحديد طبيعة الحساب
    $debitNatureTypes = ['Asset', 'Expense', 'Dividend', 'Cashbox', 'Bank', 'Inventory'];
    $isDebitNature = in_array($account->AccountType, $debitNatureTypes) || $account->AccountType === 'Customer';
    
    if ($isDebitNature) {
        if ($balance >= 0) {
            $totalDebit += $balance;
        } else {
            $totalCredit += abs($balance);
        }
    } else {
        if ($balance >= 0) {
            $totalCredit += $balance;
        } else {
            $totalDebit += abs($balance);
        }
    }
    
    $openingBalances[] = [
        'account_id' => $accountId,
        'account_name' => $account->AccountName,
        'account_type' => $account->AccountType,
        'currency_id' => $currencyId,
        'currency_code' => $currency->CurrencyCode,
        'balance' => $balance,
        'is_debit_nature' => $isDebitNature
    ];
    
    echo "✅ تم إضافة الرصيد\n";
    echo "الإجمالي الحالي - مدين: " . number_format($totalDebit, 2) . " | دائن: " . number_format($totalCredit, 2) . "\n\n";
}

if (empty($openingBalances)) {
    echo "لم يتم إدخال أي أرصدة افتتاحية.\n";
    exit(0);
}

echo "\n" . str_repeat("=", 60) . "\n";
echo "📊 ملخص الأرصدة الافتتاحية:\n\n";

foreach ($openingBalances as $balance) {
    $nature = $balance['is_debit_nature'] ? 'مدين' : 'دائن';
    echo sprintf("%-30s %10s %15s (%s)\n", 
        $balance['account_name'], 
        $balance['currency_code'], 
        number_format($balance['balance'], 2),
        $nature
    );
}

echo "\n" . str_repeat("-", 60) . "\n";
echo sprintf("%-30s %10s %15s\n", "إجمالي المدين:", "", number_format($totalDebit, 2));
echo sprintf("%-30s %10s %15s\n", "إجمالي الدائن:", "", number_format($totalCredit, 2));
echo sprintf("%-30s %10s %15s\n", "الفرق:", "", number_format(abs($totalDebit - $totalCredit), 2));

$isBalanced = abs($totalDebit - $totalCredit) < 0.01;
if ($isBalanced) {
    echo "\n✅ الأرصدة متوازنة\n";
} else {
    echo "\n❌ الأرصدة غير متوازنة - يجب تصحيح الأرصدة\n";
    echo "هل تريد المتابعة رغم عدم التوازن؟ اكتب 'YES': ";
    $confirm = trim(fgets(STDIN));
    if (strtoupper($confirm) !== 'YES') {
        echo "تم إلغاء العملية.\n";
        exit(0);
    }
}

echo "\nهل تريد حفظ هذه الأرصدة؟ اكتب 'YES': ";
$saveConfirm = trim(fgets(STDIN));

if (strtoupper($saveConfirm) !== 'YES') {
    echo "تم إلغاء العملية.\n";
    exit(0);
}

try {
    DB::beginTransaction();
    
    echo "\n💾 حفظ الأرصدة الافتتاحية...\n";
    
    // إنشاء قيد افتتاحي
    $glEntry = [
        'entry_no' => 'OP-' . date('Y-m-d-H-i-s'),
        'entry_date' => date('Y-m-d'),
        'description' => 'الأرصدة الافتتاحية',
        'total_debit' => $totalDebit,
        'total_credit' => $totalCredit,
        'status' => 'posted',
        'currency_id' => 1,
        'created_by' => 1,
        'created_at' => now(),
        'updated_at' => now()
    ];
    
    $entryId = DB::table('gl_entries')->insertGetId($glEntry);
    
    // إنشاء سطور القيد
    foreach ($openingBalances as $balance) {
        $debit = 0;
        $credit = 0;
        
        if ($balance['is_debit_nature']) {
            if ($balance['balance'] >= 0) {
                $debit = $balance['balance'];
            } else {
                $credit = abs($balance['balance']);
            }
        } else {
            if ($balance['balance'] >= 0) {
                $credit = $balance['balance'];
            } else {
                $debit = abs($balance['balance']);
            }
        }
        
        DB::table('gl_entry_lines')->insert([
            'entry_id' => $entryId,
            'account_id' => $balance['account_id'],
            'debit' => $debit,
            'credit' => $credit,
            'description' => 'رصيد افتتاحي - ' . $balance['account_name'],
            'created_at' => now(),
            'updated_at' => now()
        ]);
        
        // تحديث رصيد الحساب
        DB::table('account_balances')
            ->updateOrInsert(
                [
                    'AccountID' => $balance['account_id'],
                    'CurrencyID' => $balance['currency_id']
                ],
                [
                    'CurrentBalance' => $balance['balance']
                ]
            );
    }
    
    DB::commit();
    
    echo "✅ تم حفظ الأرصدة الافتتاحية بنجاح!\n";
    echo "رقم القيد: {$glEntry['entry_no']}\n";
    echo "عدد الحسابات: " . count($openingBalances) . "\n";
    
} catch (Exception $e) {
    DB::rollback();
    echo "❌ حدث خطأ أثناء الحفظ: " . $e->getMessage() . "\n";
    exit(1);
}

echo "\n=== انتهت عملية إنشاء الأرصدة الافتتاحية ===\n";
