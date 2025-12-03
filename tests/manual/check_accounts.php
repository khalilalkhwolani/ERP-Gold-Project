<?php

require 'vendor/autoload.php';

$app = require 'bootstrap/app.php';
$app->make('Illuminate\Contracts\Console\Kernel')->bootstrap();

use Illuminate\Support\Facades\DB;

echo "=== فحص الحسابات ===\n";

// عدد الحسابات الإجمالي
$totalAccounts = DB::table('accounts')->count();
echo "إجمالي الحسابات: $totalAccounts\n";

// عدد الحسابات التي لها حساب أب
$withParent = DB::table('accounts')->whereNotNull('ParentAccountID')->count();
echo "الحسابات التي لها حساب أب: $withParent\n";

// عدد الحسابات التي ليس لها حساب أب (NULL)
$withoutParent = DB::table('accounts')->whereNull('ParentAccountID')->count();
echo "الحسابات التي ليس لها حساب أب: $withoutParent\n";

echo "\n=== عينة من الحسابات ===\n";

// عرض عينة من الحسابات
$accounts = DB::table('accounts')
    ->select('AccountID', 'AccountName', 'ParentAccountID', 'AccountType', 'is_group')
    ->orderBy('AccountID')
    ->take(10)
    ->get();

foreach ($accounts as $account) {
    $parentText = $account->ParentAccountID ? $account->ParentAccountID : 'NULL';
    $groupText = $account->is_group ? 'مجموعة' : 'حساب نهائي';
    echo "ID: {$account->AccountID} | الاسم: {$account->AccountName} | الأب: $parentText | النوع: {$account->AccountType} | $groupText\n";
}

echo "\n=== الحسابات الجذرية (بدون أب) ===\n";
$rootAccounts = DB::table('accounts')
    ->select('AccountID', 'AccountName', 'AccountType', 'is_group')
    ->whereNull('ParentAccountID')
    ->get();

foreach ($rootAccounts as $account) {
    $groupText = $account->is_group ? 'مجموعة' : 'حساب نهائي';
    echo "ID: {$account->AccountID} | الاسم: {$account->AccountName} | النوع: {$account->AccountType} | $groupText\n";
}

echo "\n=== فحص الحساب 131 (مجموعة العملاء) ===\n";
$account131 = DB::table('accounts')->where('AccountID', 131)->first();
if ($account131) {
    $groupText = $account131->is_group ? 'مجموعة' : 'حساب نهائي';
    echo "ID: {$account131->AccountID} | الاسم: {$account131->AccountName} | النوع: {$account131->AccountType} | $groupText\n";
} else {
    echo "الحساب 131 غير موجود!\n";
}

echo "\n=== البحث عن مجموعة العملاء ===\n";
$customerGroups = DB::table('accounts')
    ->select('AccountID', 'AccountName', 'AccountType', 'is_group')
    ->where('AccountType', 'Customer')
    ->where('is_group', 1)
    ->get();

if ($customerGroups->count() > 0) {
    foreach ($customerGroups as $group) {
        echo "ID: {$group->AccountID} | الاسم: {$group->AccountName} | النوع: {$group->AccountType} | مجموعة\n";
    }
} else {
    echo "لا توجد مجموعة للعملاء!\n";
}
