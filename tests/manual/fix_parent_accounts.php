<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== إصلاح الحسابات بدون أب ===\n";

// البحث عن مجموعات الحسابات المطلوبة
$customerGroup = DB::table('accounts')->where('AccountType', 'Customer')->where('is_group', 1)->first();
$supplierGroup = DB::table('accounts')->where('AccountType', 'Supplier')->where('is_group', 1)->first();
$cashboxGroup = DB::table('accounts')->where('AccountType', 'Cashbox')->where('is_group', 1)->first();

echo "مجموعة العملاء: " . ($customerGroup ? "ID {$customerGroup->AccountID} - {$customerGroup->AccountName}" : "غير موجودة") . "\n";
echo "مجموعة الموردين: " . ($supplierGroup ? "ID {$supplierGroup->AccountID} - {$supplierGroup->AccountName}" : "غير موجودة") . "\n";
echo "مجموعة الصناديق: " . ($cashboxGroup ? "ID {$cashboxGroup->AccountID} - {$cashboxGroup->AccountName}" : "غير موجودة") . "\n";

// إنشاء مجموعة الموردين إذا لم تكن موجودة
if (!$supplierGroup) {
    echo "\nإنشاء مجموعة الموردين...\n";
    $supplierGroupId = DB::table('accounts')->insertGetId([
        'AccountName' => 'الموردين',
        'AccountType' => 'Supplier',
        'ParentAccountID' => 1, // تحت شجرة الحسابات
        'is_group' => 1,
        'IsActive' => 1,
    ]);
    echo "تم إنشاء مجموعة الموردين بالمعرف: $supplierGroupId\n";
    $supplierGroup = (object)['AccountID' => $supplierGroupId, 'AccountName' => 'الموردين'];
}

// إنشاء مجموعة الصناديق إذا لم تكن موجودة
if (!$cashboxGroup) {
    echo "\nإنشاء مجموعة الصناديق...\n";
    $cashboxGroupId = DB::table('accounts')->insertGetId([
        'AccountName' => 'الصناديق والبنوك',
        'AccountType' => 'Cashbox',
        'ParentAccountID' => 2, // تحت الأصول
        'is_group' => 1,
        'IsActive' => 1,
    ]);
    echo "تم إنشاء مجموعة الصناديق بالمعرف: $cashboxGroupId\n";
    $cashboxGroup = (object)['AccountID' => $cashboxGroupId, 'AccountName' => 'الصناديق والبنوك'];
}

echo "\n=== تحديث الحسابات بدون أب ===\n";

// تحديث العملاء
if ($customerGroup) {
    $customerAccounts = DB::table('accounts')
        ->where('AccountType', 'Customer')
        ->where('is_group', 0)
        ->whereNull('ParentAccountID')
        ->get();
    
    foreach ($customerAccounts as $account) {
        DB::table('accounts')
            ->where('AccountID', $account->AccountID)
            ->update(['ParentAccountID' => $customerGroup->AccountID]);
        echo "تم ربط العميل '{$account->AccountName}' (ID: {$account->AccountID}) بمجموعة العملاء\n";
    }
}

// تحديث الموردين
if ($supplierGroup) {
    $supplierAccounts = DB::table('accounts')
        ->where('AccountType', 'Supplier')
        ->where('is_group', 0)
        ->whereNull('ParentAccountID')
        ->get();
    
    foreach ($supplierAccounts as $account) {
        DB::table('accounts')
            ->where('AccountID', $account->AccountID)
            ->update(['ParentAccountID' => $supplierGroup->AccountID]);
        echo "تم ربط المورد '{$account->AccountName}' (ID: {$account->AccountID}) بمجموعة الموردين\n";
    }
}

// تحديث الصناديق
if ($cashboxGroup) {
    $cashboxAccounts = DB::table('accounts')
        ->where('AccountType', 'Cashbox')
        ->where('is_group', 0)
        ->whereNull('ParentAccountID')
        ->get();
    
    foreach ($cashboxAccounts as $account) {
        DB::table('accounts')
            ->where('AccountID', $account->AccountID)
            ->update(['ParentAccountID' => $cashboxGroup->AccountID]);
        echo "تم ربط الصندوق '{$account->AccountName}' (ID: {$account->AccountID}) بمجموعة الصناديق\n";
    }
}

echo "\n=== التحقق من النتائج ===\n";
$remainingOrphans = DB::table('accounts')->whereNull('ParentAccountID')->where('AccountID', '!=', 1)->count();
echo "الحسابات المتبقية بدون أب (عدا الجذر): $remainingOrphans\n";

if ($remainingOrphans == 0) {
    echo "✅ تم إصلاح جميع الحسابات بنجاح!\n";
} else {
    echo "⚠️ لا تزال هناك حسابات بحاجة إلى إصلاح\n";
}
