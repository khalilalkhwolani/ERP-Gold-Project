<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Services\ReceiptVoucherService;
use App\Models\Currency;

class ReceiptVoucherController extends Controller
{
    protected ReceiptVoucherService $receiptService;

    public function __construct(ReceiptVoucherService $receiptService)
    {
        $this->receiptService = $receiptService;
    }

    /**
     * عرض قائمة سندات القبض
     */
    public function index()
    {
        $statistics = $this->receiptService->getStatistics();
        $cashAccounts = $this->receiptService->getCashAccounts();
        $currencies = $this->receiptService->getCurrencies();

        // الحصول على العملة الافتراضية
        $defaultCurrency = Currency::where('IsDefault', 1)->first() ?? Currency::where('CurrencyCode', 'YER')->first();

        return view('receipt-vouchers.index', compact('statistics', 'cashAccounts', 'currencies', 'defaultCurrency'));
    }



    /**
     * حفظ سند قبض جديد
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'cashbox_account_id' => 'required|integer|exists:accounts,AccountID',
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'received_from' => 'nullable|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque',
            'reference_number' => 'nullable|string|max:100',
            'auto_post' => 'boolean',
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'cashbox_account_id.required' => 'حساب الصندوق/البنك مطلوب',
            'cashbox_account_id.exists' => 'حساب الصندوق/البنك غير صحيح',
            'from_account_id.required' => 'الحساب المستلم منه مطلوب',
            'from_account_id.exists' => 'الحساب المستلم منه غير صحيح',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة غير صحيحة',
            'date.required' => 'التاريخ مطلوب',
            'date.date' => 'التاريخ غير صحيح',
            'description.required' => 'الوصف مطلوب',
            'description.max' => 'الوصف طويل جداً',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'payment_method.in' => 'طريقة الدفع غير صحيحة',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من عدم تساوي الحسابات
        if ($request->cashbox_account_id == $request->from_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أن يكون الصندوق والحساب المستلم منه نفس الحساب'
            ], 422);
        }

        $result = $this->receiptService->createReceiptVoucher($request->all());

        if ($result['success']) {
            return response()->json($result, 201);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * تحديث سند قبض
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'cashbox_account_id' => 'required|integer|exists:accounts,AccountID',
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'received_from' => 'nullable|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque',
            'reference_number' => 'nullable|string|max:100',
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'cashbox_account_id.required' => 'حساب الصندوق/البنك مطلوب',
            'cashbox_account_id.exists' => 'حساب الصندوق/البنك غير صحيح',
            'from_account_id.required' => 'الحساب المستلم منه مطلوب',
            'from_account_id.exists' => 'الحساب المستلم منه غير صحيح',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة غير صحيحة',
            'date.required' => 'التاريخ مطلوب',
            'date.date' => 'التاريخ غير صحيح',
            'description.required' => 'الوصف مطلوب',
            'description.max' => 'الوصف طويل جداً',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'payment_method.in' => 'طريقة الدفع غير صحيحة',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من عدم تساوي الحسابات
        if ($request->cashbox_account_id == $request->from_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أن يكون الصندوق والحساب المستلم منه نفس الحساب'
            ], 422);
        }

        $result = $this->receiptService->updateReceiptVoucher($id, $request->all());

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * عرض تفاصيل سند قبض
     */
    public function show($id): JsonResponse
    {
        $voucher = $this->receiptService->getReceiptVoucherDetails($id);

        if (!$voucher) {
            return response()->json([
                'success' => false,
                'message' => 'السند غير موجود'
            ], 404);
        }

        return response()->json([
            'success' => true,
            'data' => $voucher
        ]);
    }

    /**
     * حذف سند قبض
     */
    public function destroy($id): JsonResponse
    {
        $result = $this->receiptService->deleteReceiptVoucher($id);

        if ($result) {
            return response()->json([
                'success' => true,
                'message' => 'تم حذف السند بنجاح'
            ]);
        } else {
            return response()->json([
                'success' => false,
                'message' => 'فشل في حذف السند'
            ], 400);
        }
    }

    /**
     * ترحيل سند قبض
     */
    public function post($id): JsonResponse
    {
        $result = $this->receiptService->postReceiptVoucher($id);
        
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /**
     * إلغاء ترحيل سند قبض
     */
    public function unpost($id): JsonResponse
    {
        $result = $this->receiptService->unpostReceiptVoucher($id);
        
        return response()->json($result, $result['success'] ? 200 : 400);
    }

    /*
    |--------------------------------------------------------------------------
    | API Methods
    |--------------------------------------------------------------------------
    */

    /**
     * API: الحصول على قائمة سندات القبض
     */
    public function getVouchers(Request $request): JsonResponse
    {
        $filters = [
            'status' => $request->get('status'),
            'date_from' => $request->get('date_from'),
            'date_to' => $request->get('date_to'),
            'search' => $request->get('search'),
        ];

        $page = (int) $request->get('page', 1);
        $perPage = (int) $request->get('per_page', 15);

        $result = $this->receiptService->getReceiptVouchers($filters, $page, $perPage);

        return response()->json([
            'success' => true,
            'data' => $result['data'],
            'pagination' => $result['pagination']
        ]);
    }

    /**
     * API: الحصول على الإحصائيات
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->receiptService->getStatistics();

        return response()->json([
            'success' => true,
            'data' => $statistics
        ]);
    }

    /**
     * API: الحصول على الحسابات النقدية
     */
    public function getCashAccounts(): JsonResponse
    {
        $accounts = $this->receiptService->getCashAccounts();

        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }

    /**
     * API: الحصول على العملات
     */
    public function getCurrencies(): JsonResponse
    {
        $currencies = $this->receiptService->getCurrencies();

        return response()->json([
            'success' => true,
            'data' => $currencies
        ]);
    }

    /**
     * API: البحث في الحسابات
     */
    public function searchAccounts(Request $request): JsonResponse
    {
        $query = $request->get('q', '');
        $types = $request->get('types', []);
        
        if (is_string($types)) {
            $types = explode(',', $types);
        }

        if (strlen($query) < 2) {
            return response()->json([
                'success' => true,
                'data' => []
            ]);
        }

        $accounts = $this->receiptService->searchAccounts($query, $types);

        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }

    /**
     * API: توليد رقم سند جديد
     */
    public function generateVoucherNumber(): JsonResponse
    {
        $voucherNumber = \App\Models\GLEntry::generateEntryNumber('receipt');

        return response()->json([
            'success' => true,
            'voucher_number' => $voucherNumber
        ]);
    }

    /**
     * API: التحقق من رصيد حساب
     */
    public function checkAccountBalance(Request $request): JsonResponse
    {
        $accountId = $request->get('account_id');
        $currencyId = $request->get('currency_id');

        if (!$accountId || !$currencyId) {
            return response()->json([
                'success' => false,
                'message' => 'معرف الحساب والعملة مطلوبان'
            ], 400);
        }

        // هنا يمكن إضافة منطق للتحقق من الرصيد
        // حالياً سنرجع رصيد وهمي
        return response()->json([
            'success' => true,
            'balance' => 0.00,
            'currency' => 'YER'
        ]);
    }
}
