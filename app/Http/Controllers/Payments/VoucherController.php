<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Validator;

class VoucherController extends Controller
{
    /**
     * عرض قائمة السندات
     */
    public function index()
    {
        // جلب الإحصائيات
        $statistics = $this->getVouchersStatistics();

        // جلب السندات الأخيرة
        $recentVouchers = $this->getRecentVouchers();

        return view('vouchers.index', compact('statistics', 'recentVouchers'));
    }

    /**
     * API لجلب إحصائيات السندات
     */
    public function getStatistics()
    {
        $statistics = $this->getVouchersStatistics();
        return response()->json($statistics);
    }

    /**
     * API لجلب السندات الأخيرة
     */
    public function getVouchersData()
    {
        $vouchers = $this->getRecentVouchers();
        return response()->json($vouchers);
    }

    /**
     * عرض صفحة إنشاء سند قبض
     */
    public function createReceipt()
    {
        // Use centralized helpers for lookups
        $cashAccounts = fetch_cash_accounts();
        $currencies = fetch_currencies();
        return view('vouchers.receipt.create', compact('cashAccounts', 'currencies'));
    }

    /**
     * عرض صفحة إنشاء سند صرف
     */
    public function createPayment()
    {
        // Use centralized helpers for lookups
        $cashAccounts = fetch_cash_accounts();
        $currencies = fetch_currencies();
        return view('vouchers.payment.create', compact('cashAccounts', 'currencies'));
    }

    /**
     * حفظ سند قبض جديد
     */
    public function storeReceipt(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'voucher_number' => 'required|string|max:50|unique:vouchers,voucher_number',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:3',
            'received_from' => 'required|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,check,card',
            'account_id' => 'required|integer|exists:accounts,AccountID',
            'description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            // إنشاء السند مع وصف محسن
            $enhancedDescription = "سند قبض رقم {$request->voucher_number}";
            if ($request->received_from) {
                $enhancedDescription .= " - {$request->received_from}";
            }
            if ($request->description) {
                $enhancedDescription .= " - {$request->description}";
            }

            $voucherId = DB::table('vouchers')->insertGetId([
                'voucher_number' => $request->voucher_number,
                'voucher_type' => 'receipt',
                'date' => $request->date,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'received_from' => $request->received_from,
                'paid_to' => null,
                'payment_method' => $request->payment_method,
                'account_id' => $request->account_id,
                'description' => $enhancedDescription,
                'notes' => $request->notes,
                'status' => 'active',
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // إنشاء قيد محاسبي
            $this->createJournalEntry($voucherId, 'receipt', $request);

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم حفظ سند القبض بنجاح',
                    'voucher_id' => $voucherId,
                    'redirect' => route('vouchers.index')
                ]);
            }

            return redirect()->route('vouchers.index')
                ->with('success', 'تم حفظ سند القبض بنجاح');

        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء حفظ السند: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'حدث خطأ أثناء حفظ السند')
                ->withInput();
        }
    }

    /**
     * حفظ سند صرف جديد
     */
    public function storePayment(Request $request)
    {
        $validator = Validator::make($request->all(), [
            'voucher_number' => 'required|string|max:50|unique:vouchers,voucher_number',
            'date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'currency' => 'required|string|max:3',
            'paid_to' => 'required|string|max:255',
            'payment_method' => 'required|string|in:cash,bank_transfer,check,card',
            'account_id' => 'required|integer|exists:accounts,AccountID',
            'description' => 'nullable|string|max:500',
            'notes' => 'nullable|string|max:1000'
        ]);

        if ($validator->fails()) {
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'بيانات غير صحيحة',
                    'errors' => $validator->errors()
                ], 422);
            }
            return back()->withErrors($validator)->withInput();
        }

        try {
            DB::beginTransaction();

            // إنشاء السند مع وصف محسن
            $enhancedDescription = "سند صرف رقم {$request->voucher_number}";
            if ($request->paid_to) {
                $enhancedDescription .= " - {$request->paid_to}";
            }
            if ($request->description) {
                $enhancedDescription .= " - {$request->description}";
            }

            $voucherId = DB::table('vouchers')->insertGetId([
                'voucher_number' => $request->voucher_number,
                'voucher_type' => 'payment',
                'date' => $request->date,
                'amount' => $request->amount,
                'currency' => $request->currency,
                'received_from' => null,
                'paid_to' => $request->paid_to,
                'payment_method' => $request->payment_method,
                'account_id' => $request->account_id,
                'description' => $enhancedDescription,
                'notes' => $request->notes,
                'status' => 'active',
                'created_by' => auth()->id(),
                'created_at' => now(),
                'updated_at' => now()
            ]);

            // إنشاء قيد محاسبي
            $this->createJournalEntry($voucherId, 'payment', $request);

            DB::commit();

            if ($request->expectsJson()) {
                return response()->json([
                    'success' => true,
                    'message' => 'تم حفظ سند الصرف بنجاح',
                    'voucher_id' => $voucherId,
                    'redirect' => route('vouchers.index')
                ]);
            }

            return redirect()->route('vouchers.index')
                ->with('success', 'تم حفظ سند الصرف بنجاح');

        } catch (\Exception $e) {
            DB::rollBack();
            
            if ($request->expectsJson()) {
                return response()->json([
                    'success' => false,
                    'message' => 'حدث خطأ أثناء حفظ السند: ' . $e->getMessage()
                ], 500);
            }

            return back()->with('error', 'حدث خطأ أثناء حفظ السند')
                ->withInput();
        }
    }

    /**
     * إنشاء قيد محاسبي للسند
     */
    private function createJournalEntry($voucherId, $type, $request)
    {
        // الحصول على معلومات الحساب
        $account = DB::table('accounts')->where('AccountID', $request->account_id)->first();
        
        if (!$account) {
            throw new \Exception('الحساب المحدد غير موجود');
        }

        // إنشاء القيد المحاسبي
        $journalEntryId = DB::table('journal_entries')->insertGetId([
            'entry_number' => 'JE-' . date('Ymd') . '-' . str_pad(DB::table('journal_entries')->count() + 1, 4, '0', STR_PAD_LEFT),
            'date' => $request->date,
            'description' => $request->description ?: ($type === 'receipt' ? 'سند قبض' : 'سند صرف'),
            'reference_type' => 'voucher',
            'reference_id' => $voucherId,
            'total_debit' => $request->amount,
            'total_credit' => $request->amount,
            'status' => 'posted',
            'created_by' => auth()->id(),
            'created_at' => now(),
            'updated_at' => now()
        ]);

        if ($type === 'receipt') {
            // سند قبض: مدين الحساب النقدي، دائن حساب العميل/الإيراد
            DB::table('journal_entry_lines')->insert([
                [
                    'journal_entry_id' => $journalEntryId,
                    'account_id' => $request->account_id,
                    'debit_amount' => $request->amount,
                    'credit_amount' => 0,
                    'description' => 'استلام نقدية - ' . $request->received_from,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'journal_entry_id' => $journalEntryId,
                    'account_id' => $this->getDefaultIncomeAccountId(),
                    'debit_amount' => 0,
                    'credit_amount' => $request->amount,
                    'description' => 'إيراد من - ' . $request->received_from,
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
        } else {
            // سند صرف: دائن الحساب النقدي، مدين حساب المصروف
            DB::table('journal_entry_lines')->insert([
                [
                    'journal_entry_id' => $journalEntryId,
                    'account_id' => $this->getDefaultExpenseAccountId(),
                    'debit_amount' => $request->amount,
                    'credit_amount' => 0,
                    'description' => 'مصروف إلى - ' . $request->paid_to,
                    'created_at' => now(),
                    'updated_at' => now()
                ],
                [
                    'journal_entry_id' => $journalEntryId,
                    'account_id' => $request->account_id,
                    'debit_amount' => 0,
                    'credit_amount' => $request->amount,
                    'description' => 'صرف نقدية إلى - ' . $request->paid_to,
                    'created_at' => now(),
                    'updated_at' => now()
                ]
            ]);
        }
    }

    /**
     * الحصول على حساب الإيراد الافتراضي
     */
    private function getDefaultIncomeAccountId()
    {
        $account = DB::table('accounts')
            ->where('AccountType', 'Income')
            ->where('IsActive', 1)
            ->first();
        
        return $account ? $account->AccountID : 1; // fallback
    }

    /**
     * الحصول على حساب المصروف الافتراضي
     */
    private function getDefaultExpenseAccountId()
    {
        $account = DB::table('accounts')
            ->where('AccountType', 'Expense')
            ->where('IsActive', 1)
            ->first();
        
        return $account ? $account->AccountID : 1; // fallback
    }

    /**
     * جلب إحصائيات السندات
     */
    private function getVouchersStatistics()
    {
        try {
            // التحقق من وجود جدول السندات
            if (!DB::getSchemaBuilder()->hasTable('vouchers')) {
                return [
                    'receiptsCount' => 0,
                    'paymentsCount' => 0,
                    'totalCount' => 0,
                    'netBalance' => 0,
                    'receiptsAmount' => 0,
                    'paymentsAmount' => 0
                ];
            }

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
        } catch (\Exception $e) {
            return [
                'receiptsCount' => 0,
                'paymentsCount' => 0,
                'totalCount' => 0,
                'netBalance' => 0,
                'receiptsAmount' => 0,
                'paymentsAmount' => 0
            ];
        }
    }

    /**
     * جلب السندات الأخيرة
     */
    private function getRecentVouchers($limit = 10)
    {
        try {
            // التحقق من وجود جدول السندات
            if (!DB::getSchemaBuilder()->hasTable('vouchers')) {
                return [];
            }

            return DB::table('vouchers')
                ->leftJoin('accounts', 'vouchers.account_id', '=', 'accounts.AccountID')
                ->leftJoin('users', 'vouchers.created_by', '=', 'users.id')
                ->select(
                    'vouchers.*',
                    'accounts.AccountName',
                    'users.name as created_by_name'
                )
                ->where('vouchers.status', 'active')
                ->orderBy('vouchers.created_at', 'desc')
                ->limit($limit)
                ->get()
                ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * توليد رقم سند جديد
     */
    public function generateVoucherNumber(Request $request)
    {
        $type = $request->get('type', 'receipt'); // receipt or payment
        $prefix = $type === 'receipt' ? 'RV' : 'PV';
        $date = date('Ymd');

        try {
            // التحقق من وجود جدول السندات
            if (!DB::getSchemaBuilder()->hasTable('vouchers')) {
                $sequence = 1;
            } else {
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
            }

            $voucherNumber = $prefix . '-' . $date . '-' . str_pad($sequence, 4, '0', STR_PAD_LEFT);

            return response()->json([
                'success' => true,
                'voucher_number' => $voucherNumber
            ]);
        } catch (\Exception $e) {
            return response()->json([
                'success' => false,
                'message' => 'خطأ في توليد رقم السند'
            ], 500);
        }
    }
}
