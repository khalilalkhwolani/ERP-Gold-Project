<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Http\JsonResponse;
use Illuminate\Support\Facades\Validator;
use App\Services\TransferVoucherService;
use App\Models\Currency;

class TransferVoucherController extends Controller
{
    protected TransferVoucherService $transferService;

    public function __construct(TransferVoucherService $transferService)
    {
        $this->transferService = $transferService;
    }

    /**
     * عرض قائمة سندات التحويل بين الحسابات
     */
    public function index()
    {
        $statistics = $this->transferService->getStatistics();
        $cashAccounts = $this->transferService->getCashAccounts();
        $currencies = $this->transferService->getCurrencies();

        // الحصول على العملة الافتراضية
        $defaultCurrency = Currency::where('IsDefault', 1)->first() ?? Currency::where('CurrencyCode', 'YER')->first();

        return view('transfer.index', compact('statistics', 'cashAccounts', 'currencies', 'defaultCurrency'));
    }

    /**
     * حفظ سند تحويل جديد
     */
    public function store(Request $request): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
            'auto_post' => 'boolean',
        ], [
            'amount.required' => 'المبلغ مطلوب',
            'amount.numeric' => 'المبلغ يجب أن يكون رقماً',
            'amount.min' => 'المبلغ يجب أن يكون أكبر من صفر',
            'from_account_id.required' => 'حساب التحويل منه مطلوب',
            'from_account_id.exists' => 'حساب التحويل منه غير صحيح',
            'to_account_id.required' => 'حساب التحويل إليه مطلوب',
            'to_account_id.exists' => 'حساب التحويل إليه غير صحيح',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة غير صحيحة',
            'date.required' => 'التاريخ مطلوب',
            'date.date' => 'التاريخ غير صحيح',
            'description.required' => 'الوصف مطلوب',
            'description.max' => 'الوصف طويل جداً',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        // التحقق من عدم تساوي الحسابات
        if ($request->from_account_id == $request->to_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تحويل المبلغ إلى نفس الحساب'
            ], 422);
        }

        $result = $this->transferService->createTransferVoucher($request->all());

        if ($result['success']) {
            return response()->json($result, 201);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * تحديث سند تحويل
     */
    public function update(Request $request, $id): JsonResponse
    {
        $validator = Validator::make($request->all(), [
            'amount' => 'required|numeric|min:0.01',
            'from_account_id' => 'required|integer|exists:accounts,AccountID',
            'to_account_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'date' => 'required|date',
            'description' => 'required|string|max:255',
            'reference_number' => 'nullable|string|max:100',
        ]);

        if ($validator->fails()) {
            return response()->json([
                'success' => false,
                'message' => 'بيانات غير صحيحة',
                'errors' => $validator->errors()
            ], 422);
        }

        if ($request->from_account_id == $request->to_account_id) {
            return response()->json([
                'success' => false,
                'message' => 'لا يمكن تحويل المبلغ إلى نفس الحساب'
            ], 422);
        }

        $result = $this->transferService->updateTransferVoucher($id, $request->all());

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * حذف سند تحويل
     */
    public function destroy($id): JsonResponse
    {
        $result = $this->transferService->deleteTransferVoucher($id);

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * عرض تفاصيل سند تحويل
     */
    public function show($id): JsonResponse
    {
        $result = $this->transferService->getTransferVoucherDetails($id);

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 404);
        }
    }

    /**
     * ترحيل سند تحويل (Post)
     */
    public function post($id): JsonResponse
    {
        $result = $this->transferService->postTransferVoucher($id);

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * إلغاء ترحيل سند تحويل (Unpost)
     */
    public function unpost($id): JsonResponse
    {
        $result = $this->transferService->unpostTransferVoucher($id);

        if ($result['success']) {
            return response()->json($result, 200);
        } else {
            return response()->json($result, 400);
        }
    }

    /**
     * جلب قائمة السندات مع الفلترة والبحث
     */
    public function getVouchers(Request $request): JsonResponse
    {
        $page = $request->query('page', 1);
        $perPage = $request->query('per_page', 15);
        $search = $request->query('search');
        $status = $request->query('status');
        $dateFrom = $request->query('date_from');
        $dateTo = $request->query('date_to');

        $result = $this->transferService->getVouchersWithFilters(
            $page,
            $perPage,
            $search,
            $status,
            $dateFrom,
            $dateTo
        );

        return response()->json($result, 200);
    }

    /**
     * جلب إحصائيات السندات
     */
    public function getStatistics(): JsonResponse
    {
        $statistics = $this->transferService->getStatistics();
        return response()->json($statistics, 200);
    }

    /**
     * جلب قائمة الحسابات النقدية والبنكية
     */
    public function getCashAccounts(): JsonResponse
    {
        $accounts = $this->transferService->getCashAccounts();
        return response()->json($accounts, 200);
    }

    /**
     * جلب قائمة العملات
     */
    public function getCurrencies(): JsonResponse
    {
        $currencies = $this->transferService->getCurrencies();
        return response()->json($currencies, 200);
    }

    /**
     * البحث عن الحسابات
     */
    public function searchAccounts(Request $request): JsonResponse
    {
        $query = $request->query('q');
        $excludeId = $request->query('exclude_id');

        $accounts = $this->transferService->searchAccounts($query, $excludeId);

        return response()->json([
            'success' => true,
            'data' => $accounts
        ], 200);
    }

    /**
     * توليد رقم السند التالي
     */
    public function generateVoucherNumber(): JsonResponse
    {
        $number = $this->transferService->generateVoucherNumber();
        return response()->json([
            'success' => true,
            'voucher_number' => $number
        ], 200);
    }

    /**
     * فحص رصيد الحساب
     */
    public function checkAccountBalance(Request $request): JsonResponse
    {
        $accountId = $request->query('account_id');
        $currencyId = $request->query('currency_id');

        $balance = $this->transferService->getAccountBalance($accountId, $currencyId);

        return response()->json([
            'success' => true,
            'balance' => $balance
        ], 200);
    }
}