<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Transaction;
use App\Models\Payment;
use App\Models\Account;
use App\Models\Currency;
use App\Services\AccountBalanceService;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Illuminate\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

class InvoicePaymentController extends Controller
{
    protected AccountBalanceService $balanceService;

    public function __construct(AccountBalanceService $balanceService)
    {
        $this->balanceService = $balanceService;
    }

    /**
     * عرض صفحة إدارة مدفوعات الفواتير
     */
    public function index(): View
    {
        // جلب الفواتير المفتوحة (التي لها رصيد متبقي)
        $openInvoices = $this->getOpenInvoices();
        
        // جلب الحسابات النقدية (صناديق وبنوك)
        $cashAccounts = Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get();
            
        // جلب العملات
        $currencies = Currency::orderBy('CurrencyName')->get();
        $defaultCurrency = Currency::where('IsDefault', 1)->first() ?? 
                          Currency::where('CurrencyCode', 'YER')->first();

        return view('payments.invoice-payments.index', compact(
            'openInvoices', 
            'cashAccounts', 
            'currencies', 
            'defaultCurrency'
        ));
    }

    /**
     * جلب بيانات فاتورة محددة
     */
    public function getInvoiceData(Request $request): JsonResponse
    {
        $transactionId = $request->get('transaction_id');
        
        if (!$transactionId) {
            return response()->json(['error' => 'معرف الفاتورة مطلوب'], 400);
        }

        $transaction = Transaction::with(['account', 'currency'])
            ->find($transactionId);

        if (!$transaction) {
            return response()->json(['error' => 'الفاتورة غير موجودة'], 404);
        }

        // حساب المبلغ المدفوع والمتبقي
        $totalPaid = Payment::where('TransactionID', $transactionId)->sum('Amount');
        $remainingAmount = $transaction->TotalAmount - $totalPaid;

        return response()->json([
            'success' => true,
            'invoice' => [
                'id' => $transaction->TransactionID,
                'number' => $transaction->TransactionNumber,
                'date' => $transaction->TransactionDate->format('Y-m-d'),
                'customer_name' => $transaction->account->AccountName ?? 'غير محدد',
                'total_amount' => $transaction->TotalAmount,
                'paid_amount' => $totalPaid,
                'remaining_amount' => $remainingAmount,
                'currency' => $transaction->currency->CurrencyName ?? 'ر.ي',
                'type' => $transaction->TransactionType
            ]
        ]);
    }

    /**
     * حفظ مدفوعة جديدة للفاتورة
     */
    public function store(Request $request): JsonResponse
    {
        $request->validate([
            'transaction_id' => 'required|integer|exists:transactions,TransactionID',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'payment_method' => 'required|string|in:Cash,Bank Transfer,Wire Transfer,Check,Credit Card',
            'financial_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'description' => 'nullable|string|max:255'
        ], [
            'transaction_id.required' => 'يجب اختيار الفاتورة',
            'payment_date.required' => 'تاريخ الدفع مطلوب',
            'amount.required' => 'مبلغ الدفع مطلوب',
            'amount.min' => 'مبلغ الدفع يجب أن يكون أكبر من صفر',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'financial_account_id.required' => 'الحساب المالي مطلوب',
            'currency_id.required' => 'العملة مطلوبة'
        ]);

        try {
            return DB::transaction(function () use ($request) {
                $transaction = Transaction::with(['account', 'currency'])->findOrFail($request->transaction_id);
                
                // التحقق من المبلغ المتبقي
                $totalPaid = Payment::where('TransactionID', $transaction->TransactionID)->sum('Amount');
                $remainingAmount = $transaction->TotalAmount - $totalPaid;
                
                if ($request->amount > $remainingAmount) {
                    return response()->json([
                        'success' => false,
                        'message' => 'المبلغ المدخل أكبر من المبلغ المتبقي (' . number_format($remainingAmount, 2) . ')'
                    ], 422);
                }

                // إنشاء رقم الدفعة
                $paymentNumber = $this->generatePaymentNumber($transaction->TransactionType);
                
                // تحديد اتجاه الدفع حسب نوع الفاتورة
                $fromAccountId = $toAccountId = null;
                if (in_array($transaction->TransactionType, ['Sale', 'SaleReturn'])) {
                    // سند قبض: من العميل إلى الصندوق/البنك
                    $fromAccountId = $transaction->AccountID; // العميل
                    $toAccountId = $request->financial_account_id; // الصندوق/البنك
                } else {
                    // سند صرف: من الصندوق/البنك إلى المورد
                    $fromAccountId = $request->financial_account_id; // الصندوق/البنك
                    $toAccountId = $transaction->AccountID; // المورد
                }

                // إنشاء سجل الدفع
                $payment = Payment::create([
                    'PaymentNumber' => $paymentNumber,
                    'TransactionID' => $transaction->TransactionID,
                    'FromAccountID' => $fromAccountId,
                    'ToAccountID' => $toAccountId,
                    'PaymentDate' => $request->payment_date,
                    'Amount' => $request->amount,
                    'CurrencyID' => $request->currency_id,
                    'Description' => $request->description ?? 'دفعة للفاتورة ' . $transaction->TransactionNumber,
                    'UserID' => Auth::id()
                ]);

                // تحديث أرصدة الحسابات
                if (in_array($transaction->TransactionType, ['Sale', 'SaleReturn'])) {
                    // تقليل دين العميل وزيادة رصيد الصندوق/البنك
                    $this->balanceService->adjust($transaction->AccountID, $request->currency_id, -$request->amount);
                    $this->balanceService->adjust($request->financial_account_id, $request->currency_id, +$request->amount);
                } else {
                    // تقليل رصيد الصندوق/البنك وتقليل دين المورد
                    $this->balanceService->adjust($request->financial_account_id, $request->currency_id, -$request->amount);
                    $this->balanceService->adjust($transaction->AccountID, $request->currency_id, -$request->amount);
                }

                return response()->json([
                    'success' => true,
                    'message' => 'تم حفظ المدفوعة بنجاح',
                    'payment' => [
                        'id' => $payment->PaymentID,
                        'number' => $payment->PaymentNumber,
                        'amount' => $payment->Amount,
                        'remaining_amount' => $remainingAmount - $request->amount
                    ]
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حفظ المدفوعة: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب الفواتير المفتوحة
     */
    private function getOpenInvoices()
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
                COALESCE(SUM(p.Amount), 0) as PaidAmount,
                (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) as RemainingAmount
            FROM transactions t
            LEFT JOIN accounts a ON t.AccountID = a.AccountID
            LEFT JOIN currencies c ON t.CurrencyID = c.CurrencyID
            LEFT JOIN payments p ON t.TransactionID = p.TransactionID
            WHERE t.TransactionType IN ('Sale', 'Purchase', 'SaleReturn', 'PurchaseReturn')
            GROUP BY t.TransactionID, t.TransactionNumber, t.TransactionType, t.TransactionDate, 
                     t.TotalAmount, t.AccountID, a.AccountName, c.CurrencyName
            HAVING RemainingAmount > 0
            ORDER BY t.TransactionDate DESC
        ");
    }

    /**
     * إنشاء رقم الدفعة
     */
    private function generatePaymentNumber(string $transactionType): string
    {
        $prefix = in_array($transactionType, ['Sale', 'SaleReturn']) ? 'RV' : 'PV';
        $date = date('Ymd');
        $sequence = Payment::where('PaymentNumber', 'LIKE', $prefix . '-' . $date . '-%')->count() + 1;
        
        return $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);
    }

    /**
     * جلب الحسابات النقدية للـ API
     */
    public function getCashAccounts(): JsonResponse
    {
        $accounts = Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->select('AccountID as id', 'AccountName as name', 'AccountType as type')
            ->orderBy('AccountName')
            ->get();

        return response()->json(['success' => true, 'accounts' => $accounts]);
    }

    /**
     * جلب العملات للـ API
     */
    public function getCurrencies(): JsonResponse
    {
        $currencies = Currency::select('CurrencyID as id', 'CurrencyName as name', 'CurrencyCode as code', 'IsDefault as is_default')
            ->orderBy('CurrencyName')
            ->get();

        return response()->json(['success' => true, 'currencies' => $currencies]);
    }

    /**
     * البحث في الفواتير المفتوحة
     */
    public function searchOpenInvoices(Request $request): JsonResponse
    {
        $search = $request->get('search', '');
        $type = $request->get('type', ''); // Sale, Purchase, etc.

        $query = "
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
                (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) as RemainingAmount
            FROM transactions t
            LEFT JOIN accounts a ON t.AccountID = a.AccountID
            LEFT JOIN currencies c ON t.CurrencyID = c.CurrencyID
            LEFT JOIN payments p ON t.TransactionID = p.TransactionID
            WHERE t.TransactionType IN ('Sale', 'Purchase', 'SaleReturn', 'PurchaseReturn')
        ";

        $params = [];

        if ($search) {
            $query .= " AND (t.TransactionNumber LIKE ? OR a.AccountName LIKE ?)";
            $params[] = "%{$search}%";
            $params[] = "%{$search}%";
        }

        if ($type) {
            $query .= " AND t.TransactionType = ?";
            $params[] = $type;
        }

        $query .= "
            GROUP BY t.TransactionID, t.TransactionNumber, t.TransactionType, t.TransactionDate,
                     t.TotalAmount, t.AccountID, a.AccountName, c.CurrencyName, c.CurrencyCode
            HAVING RemainingAmount > 0
            ORDER BY t.TransactionDate DESC
            LIMIT 50
        ";

        $invoices = DB::select($query, $params);

        return response()->json(['success' => true, 'invoices' => $invoices]);
    }

    /**
     * جلب تاريخ مدفوعات فاتورة محددة
     */
    public function getInvoicePaymentHistory(Request $request): JsonResponse
    {
        $transactionId = $request->get('transaction_id');

        if (!$transactionId) {
            return response()->json(['error' => 'معرف الفاتورة مطلوب'], 400);
        }

        $payments = Payment::with(['fromAccount', 'toAccount', 'currency'])
            ->where('TransactionID', $transactionId)
            ->orderBy('PaymentDate', 'desc')
            ->get()
            ->map(function ($payment) {
                return [
                    'id' => $payment->PaymentID,
                    'number' => $payment->PaymentNumber,
                    'date' => $payment->PaymentDate->format('Y-m-d'),
                    'amount' => $payment->Amount,
                    'from_account' => $payment->fromAccount->AccountName ?? 'غير محدد',
                    'to_account' => $payment->toAccount->AccountName ?? 'غير محدد',
                    'currency' => $payment->currency->CurrencyName ?? 'ر.ي',
                    'description' => $payment->Description
                ];
            });

        return response()->json(['success' => true, 'payments' => $payments]);
    }

    /**
     * حذف مدفوعة (إلغاء)
     */
    public function deletePayment(Request $request): JsonResponse
    {
        $paymentId = $request->get('payment_id');

        if (!$paymentId) {
            return response()->json(['error' => 'معرف المدفوعة مطلوب'], 400);
        }

        try {
            return DB::transaction(function () use ($paymentId) {
                $payment = Payment::findOrFail($paymentId);

                // عكس تأثير المدفوعة على الأرصدة
                $transaction = Transaction::find($payment->TransactionID);

                if ($transaction) {
                    if (in_array($transaction->TransactionType, ['Sale', 'SaleReturn'])) {
                        // عكس سند القبض: زيادة دين العميل وتقليل رصيد الصندوق/البنك
                        $this->balanceService->adjust($payment->FromAccountID, $payment->CurrencyID, +$payment->Amount);
                        $this->balanceService->adjust($payment->ToAccountID, $payment->CurrencyID, -$payment->Amount);
                    } else {
                        // عكس سند الصرف: زيادة رصيد الصندوق/البنك وزيادة دين المورد
                        $this->balanceService->adjust($payment->FromAccountID, $payment->CurrencyID, +$payment->Amount);
                        $this->balanceService->adjust($payment->ToAccountID, $payment->CurrencyID, +$payment->Amount);
                    }
                }

                // حذف المدفوعة
                $payment->delete();

                return response()->json([
                    'success' => true,
                    'message' => 'تم إلغاء المدفوعة بنجاح'
                ]);
            });
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء المدفوعة: ' . $e->getMessage()
            ], 500);
        }
    }

    /**
     * جلب إحصائيات المدفوعات
     */
    public function getPaymentStatistics(): JsonResponse
    {
        $today = date('Y-m-d');
        $thisMonth = date('Y-m');

        $stats = [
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
            'pending_invoices_count' => count($this->getOpenInvoices()),
            'total_outstanding' => DB::select("
                SELECT SUM(t.TotalAmount - COALESCE(SUM(p.Amount), 0)) as total
                FROM transactions t
                LEFT JOIN payments p ON t.TransactionID = p.TransactionID
                WHERE t.TransactionType IN ('Sale', 'Purchase', 'SaleReturn', 'PurchaseReturn')
                GROUP BY t.TransactionID
                HAVING (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) > 0
            ")[0]->total ?? 0
        ];

        return response()->json(['success' => true, 'statistics' => $stats]);
    }
}
