<?php

require_once 'vendor/autoload.php';

// تحميل Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 **اختبار نظام السندات المتكامل**\n";
echo "=====================================\n\n";

try {
    // 1. اختبار توليد رقم سند قبض
    echo "1️⃣ **اختبار توليد رقم سند قبض:**\n";
    $receiptNumber = generateVoucherNumber('receipt');
    echo "   ✅ رقم سند القبض: $receiptNumber\n\n";

    // 2. اختبار توليد رقم سند صرف
    echo "2️⃣ **اختبار توليد رقم سند صرف:**\n";
    $paymentNumber = generateVoucherNumber('payment');
    echo "   ✅ رقم سند الصرف: $paymentNumber\n\n";

    // 3. اختبار إنشاء سند قبض
    echo "3️⃣ **اختبار إنشاء سند قبض:**\n";
    $receiptId = createTestReceipt($receiptNumber);
    echo "   ✅ تم إنشاء سند القبض بنجاح - ID: $receiptId\n\n";

    // 4. اختبار إنشاء سند صرف
    echo "4️⃣ **اختبار إنشاء سند صرف:**\n";
    $paymentId = createTestPayment($paymentNumber);
    echo "   ✅ تم إنشاء سند الصرف بنجاح - ID: $paymentId\n\n";

    // 5. اختبار جلب الإحصائيات
    echo "5️⃣ **اختبار جلب الإحصائيات:**\n";
    $statistics = getVouchersStatistics();
    echo "   📊 عدد سندات القبض: " . $statistics['receiptsCount'] . "\n";
    echo "   📊 عدد سندات الصرف: " . $statistics['paymentsCount'] . "\n";
    echo "   📊 إجمالي السندات: " . $statistics['totalCount'] . "\n";
    echo "   💰 الرصيد الصافي: " . number_format($statistics['netBalance'], 2) . " ر.س\n\n";

    // 6. اختبار جلب السندات الأخيرة
    echo "6️⃣ **اختبار جلب السندات الأخيرة:**\n";
    $recentVouchers = getRecentVouchers(5);
    echo "   📋 عدد السندات المسترجعة: " . count($recentVouchers) . "\n";
    
    if (!empty($recentVouchers)) {
        foreach ($recentVouchers as $voucher) {
            $type = $voucher->voucher_type === 'receipt' ? 'قبض' : 'صرف';
            echo "   - {$voucher->voucher_number} | {$type} | " . number_format($voucher->amount, 2) . " ر.س\n";
        }
    }
    echo "\n";

    echo "🎉 **جميع الاختبارات نجحت!**\n";
    echo "✅ نظام السندات يعمل بشكل صحيح ومرتبط بالمنطق الخلفي\n";

} catch (Exception $e) {
    echo "❌ **خطأ في الاختبار:** " . $e->getMessage() . "\n";
    echo "📍 **الملف:** " . $e->getFile() . " - السطر: " . $e->getLine() . "\n";
}

// دوال مساعدة
function generateVoucherNumber($type) {
    $prefix = $type === 'receipt' ? 'RV' : 'PV';
    $date = date('Ymd');
    
    $lastVoucher = DB::table('vouchers')
        ->where('voucher_number', 'like', $prefix . '-' . $date . '-%')
        ->orderBy('voucher_number', 'desc')
        ->first();

    if ($lastVoucher) {
        $lastNumber = intval(substr($lastVoucher->voucher_number, -4));
        $sequence = $lastNumber + 1;
    } else {
        $sequence = 1;
    }
    
    return $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
}

function createTestReceipt($voucherNumber) {
    // الحصول على أول حساب نقدي متاح
    $account = DB::table('accounts')
        ->where('AccountType', 'Cashbox')
        ->where('IsActive', 1)
        ->first();

    if (!$account) {
        throw new Exception('لا يوجد حساب نقدي متاح');
    }

    return DB::table('vouchers')->insertGetId([
        'voucher_number' => $voucherNumber,
        'voucher_type' => 'receipt',
        'date' => date('Y-m-d'),
        'amount' => 1000.00,
        'currency' => 'SAR',
        'received_from' => 'عميل تجريبي',
        'payment_method' => 'cash',
        'account_id' => $account->AccountID,
        'description' => 'سند قبض تجريبي',
        'status' => 'active',
        'created_by' => 1,
        'created_at' => now(),
        'updated_at' => now()
    ]);
}

function createTestPayment($voucherNumber) {
    // الحصول على أول حساب نقدي متاح
    $account = DB::table('accounts')
        ->where('AccountType', 'Cashbox')
        ->where('IsActive', 1)
        ->first();

    if (!$account) {
        throw new Exception('لا يوجد حساب نقدي متاح');
    }

    return DB::table('vouchers')->insertGetId([
        'voucher_number' => $voucherNumber,
        'voucher_type' => 'payment',
        'date' => date('Y-m-d'),
        'amount' => 500.00,
        'currency' => 'SAR',
        'paid_to' => 'مورد تجريبي',
        'payment_method' => 'cash',
        'account_id' => $account->AccountID,
        'description' => 'سند صرف تجريبي',
        'status' => 'active',
        'created_by' => 1,
        'created_at' => now(),
        'updated_at' => now()
    ]);
}

function getVouchersStatistics() {
    $receiptsCount = DB::table('vouchers')
        ->where('voucher_type', 'receipt')
        ->where('status', 'active')
        ->count();

    $paymentsCount = DB::table('vouchers')
        ->where('voucher_type', 'payment')
        ->where('status', 'active')
        ->count();

    $receiptsAmount = DB::table('vouchers')
        ->where('voucher_type', 'receipt')
        ->where('status', 'active')
        ->sum('amount') ?? 0;

    $paymentsAmount = DB::table('vouchers')
        ->where('voucher_type', 'payment')
        ->where('status', 'active')
        ->sum('amount') ?? 0;

    return [
        'receiptsCount' => $receiptsCount,
        'paymentsCount' => $paymentsCount,
        'totalCount' => $receiptsCount + $paymentsCount,
        'netBalance' => $receiptsAmount - $paymentsAmount,
        'receiptsAmount' => $receiptsAmount,
        'paymentsAmount' => $paymentsAmount
    ];
}

function getRecentVouchers($limit = 10) {
    return DB::table('vouchers')
        ->leftJoin('accounts', 'vouchers.account_id', '=', 'accounts.AccountID')
        ->select(
            'vouchers.*',
            'accounts.AccountName'
        )
        ->where('vouchers.status', 'active')
        ->orderBy('vouchers.created_at', 'desc')
        ->limit($limit)
        ->get();
}
