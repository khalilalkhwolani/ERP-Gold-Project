<?php

namespace App\Services;

use App\Models\Transaction;
use App\Models\Payment;
use App\Models\Account;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;

class InvoicePaymentService
{
    protected AccountBalanceService $balanceService;

    public function __construct(AccountBalanceService $balanceService)
    {
        $this->balanceService = $balanceService;
    }

    /**
     * جلب الفواتير المفتوحة مع تفاصيل المدفوعات
     */
    public function getOpenInvoicesWithPayments()
    {
        return DB::select("
            SELECT 
                t.TransactionID,
                t.TransactionNumber,
                t.TransactionType,
                t.TransactionDate,
                t.TotalAmount,
                t.AccountID,
                a.AccountName,
                c.CurrencyName,
                c.CurrencyCode,
                COALESCE(SUM(p.Amount), 0) as PaidAmount,
                (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) as RemainingAmount,
                COUNT(p.PaymentID) as PaymentCount
            FROM transactions t
            LEFT JOIN accounts a ON t.AccountID = a.AccountID
            LEFT JOIN currencies c ON t.CurrencyID = c.CurrencyID
            LEFT JOIN payments p ON t.TransactionID = p.TransactionID
            WHERE t.TransactionType IN ('Sale', 'Purchase', 'SaleReturn', 'PurchaseReturn')
            GROUP BY t.TransactionID, t.TransactionNumber, t.TransactionType, t.TransactionDate, 
                     t.TotalAmount, t.AccountID, a.AccountName, c.CurrencyName, c.CurrencyCode
            HAVING RemainingAmount > 0
            ORDER BY t.TransactionDate DESC
        ");
    }

    /**
     * جلب تفاصيل فاتورة محددة مع المدفوعات
     */
    public function getInvoiceDetails(int $transactionId): ?array
    {
        $transaction = Transaction::with(['account', 'currency'])->find($transactionId);
        
        if (!$transaction) {
            return null;
        }

        // جلب المدفوعات المرتبطة بالفاتورة
        $payments = Payment::with(['fromAccount', 'toAccount', 'currency'])
            ->where('TransactionID', $transactionId)
            ->orderBy('PaymentDate', 'desc')
            ->get();

        $totalPaid = $payments->sum('Amount');
        $remainingAmount = $transaction->TotalAmount - $totalPaid;

        return [
            'invoice' => [
                'id' => $transaction->TransactionID,
                'number' => $transaction->TransactionNumber,
                'type' => $transaction->TransactionType,
                'date' => $transaction->TransactionDate->format('Y-m-d'),
                'customer_supplier_name' => $transaction->account->AccountName ?? 'غير محدد',
                'total_amount' => $transaction->TotalAmount,
                'currency' => $transaction->currency->CurrencyName ?? 'ر.ي',
                'currency_code' => $transaction->currency->CurrencyCode ?? 'YER'
            ],
            'payment_summary' => [
                'total_paid' => $totalPaid,
                'remaining_amount' => $remainingAmount,
                'payment_count' => $payments->count(),
                'is_fully_paid' => $remainingAmount <= 0
            ],
            'payments' => $payments->map(function ($payment) {
                return [
                    'id' => $payment->PaymentID,
                    'number' => $payment->PaymentNumber,
                    'date' => $payment->PaymentDate->format('Y-m-d'),
                    'amount' => $payment->Amount,
                    'from_account' => $payment->fromAccount->AccountName ?? 'غير محدد',
                    'to_account' => $payment->toAccount->AccountName ?? 'غير محدد',
                    'description' => $payment->Description,
                    'currency' => $payment->currency->CurrencyName ?? 'ر.ي'
                ];
            })
        ];
    }

    /**
     * إنشاء مدفوعة جديدة للفاتورة
     */
    public function createInvoicePayment(array $data): array
    {
        try {
            return DB::transaction(function () use ($data) {
                // التحقق من صحة البيانات
                $validation = $this->validatePaymentData($data);
                if (!$validation['valid']) {
                    return ['success' => false, 'errors' => $validation['errors']];
                }

                $transaction = Transaction::findOrFail($data['transaction_id']);
                
                // التحقق من المبلغ المتبقي
                $totalPaid = Payment::where('TransactionID', $transaction->TransactionID)->sum('Amount');
                $remainingAmount = $transaction->TotalAmount - $totalPaid;
                
                if ($data['amount'] > $remainingAmount) {
                    return [
                        'success' => false,
                        'errors' => ['amount' => 'المبلغ المدخل أكبر من المبلغ المتبقي (' . number_format($remainingAmount, 2) . ')']
                    ];
                }

                // إنشاء الدفعة
                $payment = $this->createPaymentRecord($transaction, $data);
                
                // تحديث أرصدة الحسابات
                $this->updateAccountBalances($transaction, $data);

                return [
                    'success' => true,
                    'message' => 'تم حفظ المدفوعة بنجاح',
                    'payment' => [
                        'id' => $payment->PaymentID,
                        'number' => $payment->PaymentNumber,
                        'amount' => $payment->Amount,
                        'remaining_amount' => $remainingAmount - $data['amount']
                    ]
                ];
            });
        } catch (\Exception $e) {
            return [
                'success' => false,
                'errors' => ['general' => 'حدث خطأ أثناء حفظ المدفوعة: ' . $e->getMessage()]
            ];
        }
    }

    /**
     * التحقق من صحة بيانات الدفع
     */
    private function validatePaymentData(array $data): array
    {
        $errors = [];

        if (empty($data['transaction_id'])) {
            $errors['transaction_id'] = 'معرف الفاتورة مطلوب';
        }

        if (empty($data['amount']) || $data['amount'] <= 0) {
            $errors['amount'] = 'مبلغ الدفع يجب أن يكون أكبر من صفر';
        }

        if (empty($data['payment_date'])) {
            $errors['payment_date'] = 'تاريخ الدفع مطلوب';
        }

        if (empty($data['financial_account_id'])) {
            $errors['financial_account_id'] = 'الحساب المالي مطلوب';
        }

        if (empty($data['currency_id'])) {
            $errors['currency_id'] = 'العملة مطلوبة';
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * إنشاء سجل الدفع
     */
    private function createPaymentRecord(Transaction $transaction, array $data): Payment
    {
        // تحديد اتجاه الدفع حسب نوع الفاتورة
        $fromAccountId = $toAccountId = null;
        
        if (in_array($transaction->TransactionType, ['Sale', 'SaleReturn'])) {
            // سند قبض: من العميل إلى الصندوق/البنك
            $fromAccountId = $transaction->AccountID; // العميل
            $toAccountId = $data['financial_account_id']; // الصندوق/البنك
            $prefix = 'RV'; // Receipt Voucher
        } else {
            // سند صرف: من الصندوق/البنك إلى المورد
            $fromAccountId = $data['financial_account_id']; // الصندوق/البنك
            $toAccountId = $transaction->AccountID; // المورد
            $prefix = 'PV'; // Payment Voucher
        }

        // إنشاء رقم الدفعة
        $paymentNumber = $this->generatePaymentNumber($prefix);

        return Payment::create([
            'PaymentNumber' => $paymentNumber,
            'TransactionID' => $transaction->TransactionID,
            'FromAccountID' => $fromAccountId,
            'ToAccountID' => $toAccountId,
            'PaymentDate' => $data['payment_date'],
            'Amount' => $data['amount'],
            'CurrencyID' => $data['currency_id'],
            'Description' => $data['description'] ?? 'دفعة للفاتورة ' . $transaction->TransactionNumber,
            'UserID' => Auth::id()
        ]);
    }

    /**
     * تحديث أرصدة الحسابات
     */
    private function updateAccountBalances(Transaction $transaction, array $data): void
    {
        if (in_array($transaction->TransactionType, ['Sale', 'SaleReturn'])) {
            // تقليل دين العميل وزيادة رصيد الصندوق/البنك
            $this->balanceService->adjust($transaction->AccountID, $data['currency_id'], -$data['amount']);
            $this->balanceService->adjust($data['financial_account_id'], $data['currency_id'], +$data['amount']);
        } else {
            // تقليل رصيد الصندوق/البنك وتقليل دين المورد
            $this->balanceService->adjust($data['financial_account_id'], $data['currency_id'], -$data['amount']);
            $this->balanceService->adjust($transaction->AccountID, $data['currency_id'], -$data['amount']);
        }
    }

    /**
     * إنشاء رقم الدفعة
     */
    private function generatePaymentNumber(string $prefix): string
    {
        $date = date('Ymd');
        $sequence = Payment::where('PaymentNumber', 'LIKE', $prefix . '-' . $date . '-%')->count() + 1;
        
        return $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * جلب الحسابات النقدية (صناديق وبنوك)
     */
    public function getCashAccounts()
    {
        return Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->select('AccountID', 'AccountName', 'AccountType')
            ->orderBy('AccountType')
            ->orderBy('AccountName')
            ->get();
    }

    /**
     * جلب العملات المتاحة
     */
    public function getCurrencies()
    {
        return Currency::select('CurrencyID', 'CurrencyName', 'CurrencyCode', 'IsDefault')
            ->orderBy('IsDefault', 'desc')
            ->orderBy('CurrencyName')
            ->get();
    }

    /**
     * جلب العملة الافتراضية
     */
    public function getDefaultCurrency()
    {
        return Currency::where('IsDefault', 1)->first() ?? 
               Currency::where('CurrencyCode', 'YER')->first();
    }

    /**
     * حساب إحصائيات المدفوعات
     */
    public function getPaymentStatistics(): array
    {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m');

        return [
            'today_receipts' => Payment::receipts()
                ->whereDate('PaymentDate', $today)
                ->sum('Amount'),
            'today_payments' => Payment::payments()
                ->whereDate('PaymentDate', $today)
                ->sum('Amount'),
            'month_receipts' => Payment::receipts()
                ->where('PaymentDate', 'LIKE', $thisMonth . '%')
                ->sum('Amount'),
            'month_payments' => Payment::payments()
                ->where('PaymentDate', 'LIKE', $thisMonth . '%')
                ->sum('Amount'),
            'pending_invoices_count' => count($this->getOpenInvoicesWithPayments())
        ];
    }
}
