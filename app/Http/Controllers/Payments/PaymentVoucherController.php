<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Services\PaymentVoucherService;
use App\Models\Currency;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use Illuminate\Support\Facades\Auth;

class PaymentVoucherController extends Controller
{
    protected PaymentVoucherService $paymentService;

    public function __construct(PaymentVoucherService $paymentService)
    {
        $this->paymentService = $paymentService;
    }

    /**
     * عرض قائمة سندات الصرف
     */
    public function index()
    {
        $statistics = $this->paymentService->getStatistics();
        $cashAccounts = $this->paymentService->getCashAccounts();
        $currencies = $this->paymentService->getCurrencies();

        // الحصول على العملة الافتراضية
        $defaultCurrency = Currency::where('IsDefault', 1)->first() ?? Currency::where('CurrencyCode', 'YER')->first();

        return view('payment-vouchers.index', compact('statistics', 'cashAccounts', 'currencies', 'defaultCurrency'));
    }

    /**
     * حفظ سند صرف جديد
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'cashbox_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date_format:Y-m-d H:i:s',
            'description' => 'required|string|max:255',
            'paid_to' => 'nullable|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque',
            'reference_number' => 'nullable|string|max:100',
            'auto_post' => 'nullable|in:0,1',
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'cashbox_account_id.required' => 'الصندوق الرئيسي (يُصرف منه) مطلوب',
            'cashbox_account_id.exists' => 'الصندوق الرئيسي المحدد غير صحيح',
            'to_account_id.required' => 'حساب المستقبل (يُصرف إليه) مطلوب',
            'to_account_id.exists' => 'حساب المستقبل غير صحيح',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة المحددة غير صحيحة',
            'date.required' => 'التاريخ مطلوب',
            'date.date' => 'التاريخ غير صحيح',
            'description.required' => 'الوصف مطلوب',
            'description.max' => 'الوصف لا يجب أن يتجاوز 255 حرف',
            'paid_to.max' => 'اسم المستلم لا يجب أن يتجاوز 255 حرف',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'payment_method.in' => 'طريقة الدفع غير صحيحة',
            'reference_number.max' => 'رقم المرجع لا يجب أن يتجاوز 100 حرف',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من عدم تساوي الحسابات
        if ($request->cashbox_account_id == $request->to_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أن يكون الصندوق الرئيسي وحساب المصدر نفس الحساب'
            ], 422);
        }

        $result = $this->paymentService->createPaymentVoucher($request->all());

        if ($result['success']) {
            return response()->json($result, 201);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * تحديث سند صرف
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'cashbox_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date_format:Y-m-d H:i:s',
            'description' => 'required|string|max:255',
            'paid_to' => 'nullable|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,cheque',
            'reference_number' => 'nullable|string|max:100',
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'cashbox_account_id.required' => 'الصندوق الرئيسي (يُصرف منه) مطلوب',
            'cashbox_account_id.exists' => 'الصندوق الرئيسي المحدد غير صحيح',
            'to_account_id.required' => 'حساب المستقبل (يُصرف إليه) مطلوب',
            'to_account_id.exists' => 'حساب المستقبل غير صحيح',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة المحددة غير صحيحة',
            'date.required' => 'التاريخ مطلوب',
            'date.date' => 'التاريخ غير صحيح',
            'description.required' => 'الوصف مطلوب',
            'description.max' => 'الوصف لا يجب أن يتجاوز 255 حرف',
            'paid_to.max' => 'اسم المستلم لا يجب أن يتجاوز 255 حرف',
            'payment_method.required' => 'طريقة الدفع مطلوبة',
            'payment_method.in' => 'طريقة الدفع غير صحيحة',
            'reference_number.max' => 'رقم المرجع لا يجب أن يتجاوز 100 حرف',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من عدم تساوي الحسابات
        if ($request->cashbox_account_id == $request->to_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن أن يكون الصندوق الرئيسي وحساب المصدر نفس الحساب'
            ], 422);
        }

        $result = $this->paymentService->updatePaymentVoucher($id, $request->all());

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * عرض تفاصيل سند صرف
     */
    public function show($id): JsonResponse
    {
        $voucher = $this->paymentService->getPaymentVoucherDetails($id);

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
     * طباعة سند صرف
     */
    public function print($id)
    {
        return view('payment-vouchers.print');
    }

    /**
     * حذف سند صرف
     */
    public function destroy($id): JsonResponse
    {
        try {
            $result = $this->paymentService->deletePaymentVoucher($id);
            
            if ($result['success']) {
                return response()->json($result, 200);
            } else {
                return response()->json($result, 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف السند'
            ], 500);
        }
    }

    /**
     * ترحيل سند صرف
     */
    public function post($id): JsonResponse
    {
        try {
            $result = $this->paymentService->postPaymentVoucher($id);
            
            if ($result['success']) {
                return response()->json($result, 200);
            } else {
                return response()->json($result, 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء ترحيل السند'
            ], 500);
        }
    }

    /**
     * إلغاء ترحيل سند صرف
     */
    public function unpost($id): JsonResponse
    {
        try {
            $result = $this->paymentService->unpostPaymentVoucher($id);
            
            if ($result['success']) {
                return response()->json($result, 200);
            } else {
                return response()->json($result, 400);
            }
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء ترحيل السند'
            ], 500);
        }
    }

    // API Methods
    
    /**
     * API: الحصول على قائمة السندات
     */
    public function getVouchers(Request $request): JsonResponse
    {
        try {
            $filters = [
                'search' => $request->get('search'),
                'status' => $request->get('status'),
                'date_from' => $request->get('date_from'),
                'date_to' => $request->get('date_to'),
            ];

            $page = $request->get('page', 1);
            $perPage = $request->get('per_page', 15);

            $result = $this->paymentService->getPaymentVouchers($filters, $page, $perPage);

            return response()->json($result);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'فشل في جلب السندات: ' . $e->getMessage(),
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 15,
                    'total' => 0,
                    'last_page' => 1,
                    'from' => 0,
                    'to' => 0
                ]
            ], 500);
        }
    }



    /**
     * API: الحصول على الإحصائيات
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->paymentService->getStatistics();
        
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
        $accounts = $this->paymentService->getCashAccounts();
        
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
        $currencies = $this->paymentService->getCurrencies();
        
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
        $search = $request->get('search', '');
        $accounts = $this->paymentService->searchAccounts($search);
        
        return response()->json([
            'success' => true,
            'data' => $accounts
        ]);
    }

    /**
     * API: الحصول على رقم السند التالي
     */
    public function getNextVoucherNumber(): JsonResponse
    {
        try {
            // يمكن تحسين هذا لاحقاً لإنشاء رقم تسلسلي
            $nextNumber = 'PV-' . date('Y') . '-' . str_pad(rand(1, 9999), 4, '0', STR_PAD_LEFT);
            
            return response()->json([
                'success' => true,
                'data' => ['voucher_number' => $nextNumber]
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'حدث خطأ في إنشاء رقم السند'
            ], 500);
        }
    }
}
