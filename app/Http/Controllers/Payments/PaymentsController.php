<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\PaymentService;
use App\Models\User;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\View\View;

/**
 * PaymentsController - كونترولر إدارة المدفوعات
 * 
 * يتولى جميع العمليات المتعلقة بسندات القبض والصرف
 * مع واجهات المستخدم والـ APIs
 */
class PaymentsController extends Controller
{
    private PaymentService $paymentService;

    public function __construct(PaymentService $paymentService)
    {
        $this->paymentService = $paymentService;

        // تطبيق الصلاحيات
        $this->middleware('auth');
        $this->middleware('can:view_payments')->only(['index', 'show']);
        $this->middleware('can:create_payments')->only(['create', 'store', 'createReceipt', 'storeReceipt', 'createPayment', 'storePayment']);
        $this->middleware('can:edit_payments')->only(['edit', 'update']);
        $this->middleware('can:delete_payments')->only(['destroy']);
    }

    /**
     * عرض الصفحة الرئيسية لإدارة المدفوعات
     */
    public function index(Request $request): View
    {
        $filters = $request->only(['search', 'type', 'date_from', 'date_to', 'user_id']);
        $payments = $this->paymentService->getPayments($filters);

        // جلب المستخدمين للفلترة
        $users = User::orderBy('FullName')->get(['UserID', 'FullName']);

        // جلب الإحصائيات
        $stats = $this->paymentService->getPaymentStats($filters);

        return view('payments.index', compact('payments', 'users', 'stats', 'filters'));
    }

    /**
     * عرض صفحة إنشاء دفعة مرتبطة بفاتورة
     */
    public function create(Request $request): View
    {
        $cashAccounts = $this->paymentService->getCashAndBankAccounts();
        $currencies = $this->paymentService->getCurrencies();

        // معلومات الفاتورة المرتبطة
        $transactionData = [
            'transaction_id' => $request->get('transaction_id'),
            'transaction_number' => $request->get('transaction_number'),
            'remaining_amount' => $request->get('remaining_amount', 0),
            'type' => $request->get('type', 'purchase') // purchase or sale
        ];

        return view('payments.create', compact('cashAccounts', 'currencies', 'transactionData'));
    }

    /**
     * عرض صفحة إنشاء سند قبض
     */
    public function createReceipt(): View
    {
        $cashAccounts = $this->paymentService->getCashAndBankAccounts();
        $currencies = $this->paymentService->getCurrencies();

        return view('payments.create-receipt', compact('cashAccounts', 'currencies'));
    }

    /**
     * حفظ سند قبض جديد
     */
    public function storeReceipt(Request $request): JsonResponse
    {
        $request->validate([
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'amount' => 'required|numeric|min:0.01',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'description' => 'required|string|max:255',
            'payment_date' => 'nullable|date',
        ]);

        $result = $this->paymentService->createReceipt($request->all());

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 422);
    }

    /**
     * حفظ دفعة مرتبطة بفاتورة
     */
    public function store(Request $request)
    {
        $request->validate([
            'transaction_id' => 'required|integer',
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'amount' => 'required|numeric|min:0.01',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'payment_date' => 'required|date',
            'description' => 'nullable|string|max:500',
            'type' => 'required|in:purchase,sale'
        ], [
            'type.required' => 'نوع العملية مطلوب.',
            'type.in' => 'نوع العملية المحدد غير صحيح.',
            'from_account_id.required' => 'حساب المصدر مطلوب.',
            'to_account_id.required' => 'حساب الوجهة مطلوب.',
            'amount.required' => 'المبلغ مطلوب.',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر.',
            'payment_date.required' => 'تاريخ الدفع مطلوب.',
        ]);

        $result = $this->paymentService->createInvoicePayment($request->all());

        if ($result['success']) {
            $redirectRoute = $request->input('type') === 'purchase' ? 'purchases.index' : 'sales.index';
            return redirect()->route($redirectRoute)->with('success', $result['message']);
        }

        return back()->withErrors($result['errors'])->withInput();
    }

    /**
     * عرض صفحة إنشاء سند صرف
     */
    public function createPayment(): View
    {
        $cashAccounts = $this->paymentService->getCashAndBankAccounts();
        $currencies = $this->paymentService->getCurrencies();

        return view('payments.create-payment', compact('cashAccounts', 'currencies'));
    }

    /**
     * حفظ سند صرف جديد
     */
    public function storePayment(Request $request): JsonResponse
    {
        $request->validate([
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'amount' => 'required|numeric|min:0.01',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'description' => 'required|string|max:255',
            'payment_date' => 'nullable|date',
        ]);

        $result = $this->paymentService->createPayment($request->all());

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 422);
    }

    /**
     * عرض تفاصيل سند
     */
    public function show($id): View
    {
        $result = $this->paymentService->getPaymentDetails((int)$id);

        if (!$result['success']) {
            abort(404, $result['error']);
        }

        return view('payments.show', ['payment' => $result['payment']]);
    }

    /**
     * عرض صفحة تعديل سند
     */
    public function edit(int $id): View
    {
        $result = $this->paymentService->getPaymentDetails($id);

        if (!$result['success']) {
            abort(404, $result['error']);
        }

        $payment = $result['payment'];
        $cashAccounts = $this->paymentService->getCashAndBankAccounts();
        $currencies = $this->paymentService->getCurrencies();

        return view('payments.edit', compact('payment', 'cashAccounts', 'currencies'));
    }

    /**
     * تحديث سند موجود
     */
    public function update(Request $request, int $id): JsonResponse
    {
        $request->validate([
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'amount' => 'required|numeric|min:0.01',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'description' => 'required|string|max:255',
            'payment_date' => 'nullable|date',
        ]);

        $result = $this->paymentService->updatePayment($id, $request->all());

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 422);
    }

    /**
     * حذف سند
     */
    public function destroy(int $id): JsonResponse
    {
        $result = $this->paymentService->deletePayment($id);

        if ($result['success']) {
            return response()->json($result);
        }

        return response()->json($result, 422);
    }

    /*
    |--------------------------------------------------------------------------
    | APIs للبحث والاستعلام
    |--------------------------------------------------------------------------
    */

    /**
     * البحث في المدفوعات (API)
     */
    public function search(Request $request): JsonResponse
    {
        $filters = $request->only(['search', 'type', 'date_from', 'date_to', 'user_id', 'per_page']);
        $result = $this->paymentService->getPayments($filters);

        return response()->json($result);
    }

    /**
     * جلب حسابات الصناديق والبنوك
     */
    public function getCashAccounts(): JsonResponse
    {
        $accounts = $this->paymentService->getCashAndBankAccounts();
        return response()->json($accounts);
    }

    public function storeLightCustomer(Request $request)
    {
        $data = $request->validate([
            'AccountName' => 'required|string|max:255',
            'AccountType' => 'required|in:Customer',
            'PhoneNumber' => 'nullable|string|max:50',
            'Address' => 'nullable|string|max:255',
        ]);

        // البحث عن مجموعة العملاء
        $customerGroup = \App\Models\Account::where('AccountType', 'Customer')
            ->where('is_group', 1)
            ->first();

        if (!$customerGroup) {
            return response()->json([
                'success' => false,
                'message' => 'مجموعة العملاء غير موجودة'
            ], 400);
        }

        $account = \App\Models\Account::create([
            'AccountName' => $data['AccountName'],
            'AccountType' => $data['AccountType'],
            'ParentAccountID' => $customerGroup->AccountID,
            'PhoneNumber' => $data['PhoneNumber'] ?? null,
            'Address' => $data['Address'] ?? null,
            'IsActive' => 1,
        ]);

        return response()->json([
            'success' => true,
            'account' => $account,
        ], 201);
    }



    /**
     * البحث في الحسابات الأخرى
     */
    public function searchAccounts(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $excludeCashBank = $request->boolean('exclude_cash_bank', true);

        $accounts = $this->paymentService->searchAccounts($query, $excludeCashBank);
        return response()->json($accounts);
    }

    /**
     * جلب العملات المتاحة
     */
    public function getCurrencies(): JsonResponse
    {
        $currencies = $this->paymentService->getCurrencies();
        return response()->json($currencies);
    }

    /**
     * جلب إحصائيات المدفوعات
     */
    public function getStats(Request $request): JsonResponse
    {
        $filters = $request->only(['date_from', 'date_to']);
        $stats = $this->paymentService->getPaymentStats($filters);

        return response()->json($stats);
    }

    /**
     * طباعة سند
     */
    public function print(int $id): View
    {
        $result = $this->paymentService->getPaymentDetails($id);

        if (!$result['success']) {
            abort(404, $result['error']);
        }

        return view('payments.print', ['payment' => $result['payment']]);
    }
}
