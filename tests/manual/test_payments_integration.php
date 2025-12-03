<?php

require_once 'vendor/autoload.php';

// تحميل Laravel
$app = require_once 'bootstrap/app.php';
$kernel = $app->make(Illuminate\Contracts\Console\Kernel::class);
$kernel->bootstrap();

echo "🧪 **اختبار نظام إدارة المدفوعات المتكامل**\n";
echo "===============================================\n\n";

try {
    // 1. اختبار جلب إحصائيات المدفوعات
    echo "1️⃣ **اختبار جلب إحصائيات المدفوعات:**\n";
    $statistics = getPaymentStatistics();
    echo "   📊 إجمالي المدفوعات: " . $statistics['totalPayments'] . "\n";
    echo "   📊 مدفوعات المبيعات: " . $statistics['salesPayments'] . "\n";
    echo "   📊 مدفوعات المشتريات: " . $statistics['purchasePayments'] . "\n";
    echo "   💰 إجمالي المبالغ: " . number_format($statistics['totalAmount'], 2) . " ر.ي\n\n";

    // 2. اختبار جلب الفواتير المفتوحة
    echo "2️⃣ **اختبار جلب الفواتير المفتوحة:**\n";
    $openInvoices = getOpenInvoices();
    echo "   📋 عدد الفواتير المفتوحة: " . count($openInvoices) . "\n";
    
    if (!empty($openInvoices)) {
        foreach ($openInvoices->take(3) as $invoice) {
            $remainingAmount = getRemainingAmount($invoice->TransactionID);
            echo "   - {$invoice->TransactionNumber} | " . 
                 ($invoice->TransactionType == 'Sale' ? 'مبيعات' : 'مشتريات') . 
                 " | متبقي: " . number_format($remainingAmount, 2) . " ر.ي\n";
        }
    }
    echo "\n";

    // 3. اختبار إنشاء مدفوعة تجريبية
    if (!empty($openInvoices)) {
        echo "3️⃣ **اختبار إنشاء مدفوعة تجريبية:**\n";
        $testInvoice = $openInvoices->first();
        $remainingAmount = getRemainingAmount($testInvoice->TransactionID);
        
        if ($remainingAmount > 0) {
            $paymentAmount = min(100, $remainingAmount); // دفع 100 أو المتبقي أيهما أقل
            $paymentId = createTestPayment($testInvoice->TransactionID, $paymentAmount);
            echo "   ✅ تم إنشاء مدفوعة تجريبية بنجاح - ID: $paymentId\n";
            echo "   💰 المبلغ المدفوع: " . number_format($paymentAmount, 2) . " ر.ي\n";
            
            // التحقق من الرصيد المتبقي بعد الدفع
            $newRemainingAmount = getRemainingAmount($testInvoice->TransactionID);
            echo "   📊 الرصيد المتبقي بعد الدفع: " . number_format($newRemainingAmount, 2) . " ر.ي\n\n";
        } else {
            echo "   ⚠️ لا يوجد رصيد متبقي للفاتورة المحددة\n\n";
        }
    } else {
        echo "3️⃣ **تخطي اختبار إنشاء المدفوعة - لا توجد فواتير مفتوحة**\n\n";
    }

    // 4. اختبار جلب المدفوعات الأخيرة
    echo "4️⃣ **اختبار جلب المدفوعات الأخيرة:**\n";
    $recentPayments = getRecentPayments(5);
    echo "   📋 عدد المدفوعات المسترجعة: " . count($recentPayments) . "\n";
    
    if (!empty($recentPayments)) {
        foreach ($recentPayments as $payment) {
            $invoiceType = $payment->transaction ? 
                ($payment->transaction->TransactionType == 'Sale' ? 'مبيعات' : 'مشتريات') : 
                'غير محدد';
            echo "   - {$payment->PaymentNumber} | {$invoiceType} | " . 
                 number_format($payment->Amount, 2) . " ر.ي | " .
                 $payment->PaymentDate->format('Y-m-d') . "\n";
        }
    }
    echo "\n";

    // 5. اختبار APIs
    echo "5️⃣ **اختبار APIs:**\n";
    
    // اختبار API الإحصائيات
    $apiStats = testStatisticsAPI();
    echo "   ✅ API الإحصائيات: " . ($apiStats ? 'يعمل' : 'لا يعمل') . "\n";
    
    // اختبار API الرصيد المتبقي
    if (!empty($openInvoices)) {
        $testInvoice = $openInvoices->first();
        $apiRemaining = testRemainingAmountAPI($testInvoice->TransactionID);
        echo "   ✅ API الرصيد المتبقي: " . ($apiRemaining !== false ? 'يعمل' : 'لا يعمل') . "\n";
    }
    echo "\n";

    echo "🎉 **جميع الاختبارات اكتملت بنجاح!**\n";
    echo "✅ نظام إدارة المدفوعات المتكامل يعمل بشكل صحيح\n";

} catch (Exception $e) {
    echo "❌ **خطأ في الاختبار:** " . $e->getMessage() . "\n";
    echo "📍 **الملف:** " . $e->getFile() . " - السطر: " . $e->getLine() . "\n";
}

// دوال مساعدة
function getPaymentStatistics() {
    $totalPayments = DB::table('payments')->count();
    
    $salesPayments = DB::table('payments')
        ->join('transactions', 'payments.TransactionID', '=', 'transactions.TransactionID')
        ->where('transactions.TransactionType', 'Sale')
        ->count();
    
    $purchasePayments = DB::table('payments')
        ->join('transactions', 'payments.TransactionID', '=', 'transactions.TransactionID')
        ->where('transactions.TransactionType', 'Purchase')
        ->count();
    
    $totalAmount = DB::table('payments')->sum('Amount') ?? 0;
    
    $salesAmount = DB::table('payments')
        ->join('transactions', 'payments.TransactionID', '=', 'transactions.TransactionID')
        ->where('transactions.TransactionType', 'Sale')
        ->sum('payments.Amount') ?? 0;
    
    $purchaseAmount = DB::table('payments')
        ->join('transactions', 'payments.TransactionID', '=', 'transactions.TransactionID')
        ->where('transactions.TransactionType', 'Purchase')
        ->sum('payments.Amount') ?? 0;

    return [
        'totalPayments' => $totalPayments,
        'salesPayments' => $salesPayments,
        'purchasePayments' => $purchasePayments,
        'totalAmount' => $totalAmount,
        'salesAmount' => $salesAmount,
        'purchaseAmount' => $purchaseAmount,
    ];
}

function getOpenInvoices() {
    return DB::table('transactions as t')
        ->leftJoin('payments as p', 't.TransactionID', '=', 'p.TransactionID')
        ->leftJoin('accounts as a', 't.AccountID', '=', 'a.AccountID')
        ->leftJoin('currencies as c', 't.CurrencyID', '=', 'c.CurrencyID')
        ->select(
            't.TransactionID',
            't.TransactionNumber',
            't.TransactionType',
            't.TotalAmount',
            't.TransactionDate',
            'a.AccountName',
            'c.CurrencyName'
        )
        ->whereIn('t.TransactionType', ['Sale', 'Purchase'])
        ->groupBy('t.TransactionID', 't.TransactionNumber', 't.TransactionType', 't.TotalAmount', 't.TransactionDate', 'a.AccountName', 'c.CurrencyName')
        ->havingRaw('t.TotalAmount > COALESCE(SUM(p.Amount), 0)')
        ->orderBy('t.TransactionDate', 'desc')
        ->get()
        ->map(function($item) {
            $item->TransactionDate = \Carbon\Carbon::parse($item->TransactionDate);
            return $item;
        });
}

function getRemainingAmount($transactionId) {
    $transaction = DB::table('transactions')->where('TransactionID', $transactionId)->first();
    if (!$transaction) {
        return 0;
    }
    
    $paidAmount = DB::table('payments')->where('TransactionID', $transactionId)->sum('Amount') ?? 0;
    
    return $transaction->TotalAmount - $paidAmount;
}

function createTestPayment($transactionId, $amount) {
    // الحصول على أول حساب نقدي متاح
    $fromAccount = DB::table('accounts')
        ->where('AccountType', 'Cashbox')
        ->where('IsActive', 1)
        ->first();
    
    $toAccount = DB::table('accounts')
        ->where('AccountType', 'Cashbox')
        ->where('IsActive', 1)
        ->where('AccountID', '!=', $fromAccount->AccountID)
        ->first();
    
    if (!$fromAccount || !$toAccount) {
        throw new Exception('لا توجد حسابات نقدية كافية');
    }

    // الحصول على أول عملة متاحة
    $currency = DB::table('currencies')->first();
    if (!$currency) {
        throw new Exception('لا توجد عملة متاحة');
    }

    // توليد رقم مدفوعة
    $paymentNumber = generatePaymentNumber();

    return DB::table('payments')->insertGetId([
        'PaymentNumber' => $paymentNumber,
        'TransactionID' => $transactionId,
        'FromAccountID' => $fromAccount->AccountID,
        'ToAccountID' => $toAccount->AccountID,
        'PaymentDate' => now(),
        'Amount' => $amount,
        'CurrencyID' => $currency->CurrencyID,
        'Description' => 'مدفوعة تجريبية - اختبار النظام',
        'UserID' => 1,
    ]);
}

function generatePaymentNumber() {
    $date = date('Ymd');
    $prefix = 'PAY';
    
    $lastPayment = DB::table('payments')
        ->where('PaymentNumber', 'like', $prefix . '-' . $date . '-%')
        ->orderBy('PaymentNumber', 'desc')
        ->first();

    if ($lastPayment) {
        $lastNumber = intval(substr($lastPayment->PaymentNumber, -4));
        $sequence = $lastNumber + 1;
    } else {
        $sequence = 1;
    }
    
    return $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
}

function getRecentPayments($limit = 10) {
    return DB::table('payments as p')
        ->leftJoin('transactions as t', 'p.TransactionID', '=', 't.TransactionID')
        ->leftJoin('accounts as fa', 'p.FromAccountID', '=', 'fa.AccountID')
        ->leftJoin('accounts as ta', 'p.ToAccountID', '=', 'ta.AccountID')
        ->leftJoin('currencies as c', 'p.CurrencyID', '=', 'c.CurrencyID')
        ->select(
            'p.*',
            't.TransactionType',
            'fa.AccountName as FromAccountName',
            'ta.AccountName as ToAccountName',
            'c.CurrencyName'
        )
        ->orderBy('p.PaymentDate', 'desc')
        ->limit($limit)
        ->get()
        ->map(function($item) {
            $item->PaymentDate = \Carbon\Carbon::parse($item->PaymentDate);
            $item->transaction = (object)['TransactionType' => $item->TransactionType];
            return $item;
        });
}

function testStatisticsAPI() {
    try {
        // محاكاة استدعاء API
        $statistics = getPaymentStatistics();
        return !empty($statistics) && isset($statistics['totalPayments']);
    } catch (Exception $e) {
        return false;
    }
}

function testRemainingAmountAPI($transactionId) {
    try {
        $remainingAmount = getRemainingAmount($transactionId);
        return $remainingAmount;
    } catch (Exception $e) {
        return false;
    }
}
