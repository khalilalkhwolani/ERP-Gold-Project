<?php

namespace App\Services;

use App\Models\GLEntry;
use App\Models\Account;
use App\Models\Currency;
use App\Models\AccountBalance;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class TransferVoucherService
{
    /**
     * جلب سند تحويل بالمعرف
     */
    public function getTransferVoucherById($id): ?array
    {
        $entry = GLEntry::with(['lines.account'])
            ->where('id', $id)
            ->where('source_type', 'transfer_voucher')
            ->first();

        if (!$entry) {
            return null;
        }

        // تحويل البيانات إلى تنسيق مناسب للتعديل
        $fromLine = $entry->lines->where('credit', '>', 0)->first();
        $toLine = $entry->lines->where('debit', '>', 0)->first();

        return [
            'id' => $entry->id,
            'entry_no' => $entry->entry_no,
            'date' => $entry->entry_date,
            'description' => $entry->description,
            'amount' => $fromLine ? $fromLine->credit : 0,
            'from_account_id' => $fromLine ? $fromLine->account_id : null,
            'to_account_id' => $toLine ? $toLine->account_id : null,
            'currency_id' => $entry->currency_id,
            'reference_number' => $fromLine ? $fromLine->memo : '',
            'status' => $entry->status,
        ];
    }

    /**
     * إنشاء سند تحويل جديد
     */
    public function createTransferVoucher(array $data): array
    {
        try {
            DB::beginTransaction();

            // التحقق من صحة البيانات
            $this->validateTransferData($data);

            // إنشاء القيد الرئيسي
            $entry = GLEntry::createTransferEntry([
                'date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
                'description' => $data['description'] ?? 'سند تحويل بين الحسابات',
                'currency_id' => $data['currency_id'],
                'created_by' => Auth::id() ?? 1,
            ]);

            // إضافة سطر دائن (حساب التحويل منه) - تقليل الرصيد
            $entry->addLine(
                accountId: $data['from_account_id'],
                debit: 0,
                credit: $data['amount'],
                memo: 'دائن - تحويل من ' . $this->getAccountName($data['from_account_id'])
            );

            // إضافة سطر مدين (حساب التحويل إليه) - زيادة الرصيد
            $entry->addLine(
                accountId: $data['to_account_id'],
                debit: $data['amount'],
                credit: 0,
                memo: 'مدين - تحويل إلى ' . $this->getAccountName($data['to_account_id'])
            );

            // حفظ بيانات إضافية
            $this->saveTransferVoucherDetails($entry->id, $data);

            // ترحيل تلقائي مع افتراضي الترحيل إذا لم يُحدد
            $shouldPost = array_key_exists('auto_post', $data) ? (bool)$data['auto_post'] : true;
            if ($shouldPost) {
                $entry->post();
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم إنشاء سند التحويل بنجاح',
                'data' => [
                    'id' => $entry->id,
                    'voucher_number' => $entry->entry_no,
                    'amount' => $data['amount'],
                    'status' => $entry->status
                ]
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء سند التحويل: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تحديث سند تحويل
     */
    public function updateTransferVoucher(int $id, array $data): array
    {
        try {
            DB::beginTransaction();

            $entry = GLEntry::find($id);
            if (!$entry) {
                return [
                    'success' => false,
                    'message' => 'السند غير موجود'
                ];
            }

            // التحقق من إمكانية التعديل
            if ($entry->status === 'posted') {
                return [
                    'success' => false,
                    'message' => 'لا يمكن تعديل سند مرحل'
                ];
            }

            // التحقق من صحة البيانات
            $this->validateTransferData($data);

            // تحديث القيد الرئيسي
            $entry->update([
                'entry_date' => $data['date'],
                'description' => $data['description'],
                'currency_id' => $data['currency_id'],
            ]);

            // حذف الأسطر القديمة
            $entry->lines()->delete();

            // إضافة الأسطر الجديدة
            $entry->addLine(
                accountId: $data['from_account_id'],
                debit: 0,
                credit: $data['amount'],
                memo: 'دائن - تحويل من ' . $this->getAccountName($data['from_account_id'])
            );

            $entry->addLine(
                accountId: $data['to_account_id'],
                debit: $data['amount'],
                credit: 0,
                memo: 'مدين - تحويل إلى ' . $this->getAccountName($data['to_account_id'])
            );

            // تحديث البيانات الإضافية
            $this->updateTransferVoucherDetails($id, $data);

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم تحديث سند التحويل بنجاح',
                'data' => [
                    'id' => $entry->id,
                    'voucher_number' => $entry->entry_no,
                    'amount' => $data['amount'],
                    'status' => $entry->status
                ]
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث سند التحويل: ' . $e->getMessage()
            ];
        }
    }

    /**
     * حذف سند تحويل
     */
    public function deleteTransferVoucher(int $id): array
    {
        try {
            DB::beginTransaction();

            $entry = GLEntry::find($id);
            if (!$entry) {
                return [
                    'success' => false,
                    'message' => 'السند غير موجود'
                ];
            }

            // التحقق من إمكانية الحذف
            if ($entry->status === 'posted') {
                return [
                    'success' => false,
                    'message' => 'لا يمكن حذف سند مرحل'
                ];
            }

            // حذف الأسطر أولاً
            $entry->lines()->delete();

            // حذف السند
            $entry->delete();

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم حذف سند التحويل بنجاح'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف سند التحويل: ' . $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على تفاصيل سند تحويل
     */
    public function getTransferVoucherDetails(int $id): array
    {
        try {
            $entry = GLEntry::with(['lines.account', 'currency', 'creator'])
                ->where('id', $id)
                ->where('source_type', 'transfer_voucher')
                ->first();

            if (!$entry) {
                return [
                    'success' => false,
                    'message' => 'السند غير موجود'
                ];
            }

            $fromLine = $entry->lines->where('credit', '>', 0)->first();
            $toLine = $entry->lines->where('debit', '>', 0)->first();

            return [
                'success' => true,
                'data' => [
                    'id' => $entry->id,
                    'entry_no' => $entry->entry_no,
                    'date' => $entry->entry_date,
                    'description' => $entry->description,
                    'amount' => $fromLine ? $fromLine->credit : 0,
                    'from_account' => $fromLine ? [
                        'id' => $fromLine->account->AccountID,
                        'name' => $fromLine->account->AccountName,
                        'type' => $fromLine->account->AccountType
                    ] : null,
                    'to_account' => $toLine ? [
                        'id' => $toLine->account->AccountID,
                        'name' => $toLine->account->AccountName,
                        'type' => $toLine->account->AccountType
                    ] : null,
                    'currency' => $entry->currency ? [
                        'id' => $entry->currency->CurrencyID,
                        'name' => $entry->currency->CurrencyName,
                        'code' => $entry->currency->CurrencyCode
                    ] : null,
                    'reference_number' => $fromLine ? $fromLine->memo : '',
                    'status' => $entry->status,
                    'created_by' => $entry->creator ? $entry->creator->FullName : 'غير محدد',
                    'created_at' => $entry->created_at
                ]
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ترحيل سند تحويل
     */
    public function postTransferVoucher(int $id): array
    {
        try {
            $entry = GLEntry::find($id);
            if (!$entry) {
                return [
                    'success' => false,
                    'message' => 'السند غير موجود'
                ];
            }

            if ($entry->status === 'posted') {
                return [
                    'success' => false,
                    'message' => 'السند مرحل بالفعل'
                ];
            }

            $entry->post();

            return [
                'success' => true,
                'message' => 'تم ترحيل السند بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * إلغاء ترحيل سند تحويل
     */
    public function unpostTransferVoucher(int $id): array
    {
        try {
            $entry = GLEntry::find($id);
            if (!$entry) {
                return [
                    'success' => false,
                    'message' => 'السند غير موجود'
                ];
            }

            if ($entry->status !== 'posted') {
                return [
                    'success' => false,
                    'message' => 'السند غير مرحل'
                ];
            }

            $entry->unpost();

            return [
                'success' => true,
                'message' => 'تم إلغاء ترحيل السند بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * جلب السندات مع الفلترة
     */
    public function getVouchersWithFilters($page = 1, $perPage = 15, $search = null, $status = null, $dateFrom = null, $dateTo = null): array
    {
        try {
            $query = GLEntry::with(['lines.account', 'currency', 'creator'])
                ->where('source_type', 'transfer_voucher');

            // البحث
            if (!empty($search)) {
                $query->where(function($q) use ($search) {
                    $q->where('entry_no', 'like', '%' . $search . '%')
                      ->orWhere('description', 'like', '%' . $search . '%');
                });
            }

            // الحالة
            if (!empty($status)) {
                $query->where('status', $status);
            }

            // نطاق التاريخ
            if (!empty($dateFrom)) {
                $query->whereDate('entry_date', '>=', $dateFrom);
            }
            if (!empty($dateTo)) {
                $query->whereDate('entry_date', '<=', $dateTo);
            }

            $total = $query->count();
            $vouchers = $query->orderByDesc('entry_date')
                ->paginate($perPage, ['*'], 'page', $page);

            $data = $vouchers->map(function ($entry) {
                $fromLine = $entry->lines->where('credit', '>', 0)->first();
                $toLine = $entry->lines->where('debit', '>', 0)->first();

                return [
                    'id' => $entry->id,
                    'voucher_number' => $entry->entry_no,
                    'date' => $entry->entry_date,
                    'description' => $entry->description,
                    'amount' => $fromLine ? $fromLine->credit : 0,
                    'from_account_name' => $fromLine ? $fromLine->account->AccountName : 'غير محدد',
                    'to_account_name' => $toLine ? $toLine->account->AccountName : 'غير محدد',
                    'currency_code' => $entry->currency ? $entry->currency->CurrencyCode : 'غير محدد',
                    'status' => $entry->status,
                    'created_by' => $entry->creator ? $entry->creator->FullName : 'غير محدد'
                ];
            })->toArray();

            return [
                'success' => true,
                'data' => $data,
                'pagination' => [
                    'current_page' => $vouchers->currentPage(),
                    'per_page' => $vouchers->perPage(),
                    'total' => $total,
                    'last_page' => $vouchers->lastPage()
                ]
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ: ' . $e->getMessage()
            ];
        }
    }

    /**
     * جلب إحصائيات السندات
     */
    public function getStatistics(): array
    {
        try {
            $totalCount = GLEntry::where('source_type', 'transfer_voucher')->count();
            $postedCount = GLEntry::where('source_type', 'transfer_voucher')->where('status', 'posted')->count();
            $draftCount = GLEntry::where('source_type', 'transfer_voucher')->where('status', 'draft')->count();
            
            $today = Carbon::now()->format('Y-m-d');
            $todayCount = GLEntry::where('source_type', 'transfer_voucher')
                ->whereDate('entry_date', $today)
                ->count();

            return [
                'total_count' => $totalCount,
                'posted_count' => $postedCount,
                'draft_count' => $draftCount,
                'today_count' => $todayCount
            ];
        } catch (\Exception $e) {
            return [
                'total_count' => 0,
                'posted_count' => 0,
                'draft_count' => 0,
                'today_count' => 0
            ];
        }
    }

    /**
     * جلب قائمة الحسابات النقدية والبنكية
     */
    public function getCashAccounts()
    {
        return Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('is_group', false)
            ->active()
            ->orderBy('AccountName')
            ->get();
    }

    /**
     * جلب قائمة العملات
     */
    public function getCurrencies()
    {
        return Currency::orderBy('CurrencyName')->get();
    }

    /**
     * البحث عن الحسابات
     */
    public function searchAccounts($query = '', $excludeId = null): array
    {
        $accounts = Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('is_group', false)
            ->active();

        if (!empty($query)) {
            $accounts->where(function($q) use ($query) {
                $q->where('AccountName', 'like', '%' . $query . '%')
                  ->orWhere('AccountID', 'like', '%' . $query . '%');
            });
        }

        if (!empty($excludeId)) {
            $accounts->where('AccountID', '!=', $excludeId);
        }

        return $accounts->orderBy('AccountName')
            ->limit(10)
            ->get(['AccountID', 'AccountName', 'AccountType'])
            ->map(function($account) {
                return [
                    'id' => $account->AccountID,
                    'name' => $account->AccountName,
                    'type' => $account->AccountType
                ];
            })
            ->toArray();
    }

    /**
     * توليد رقم السند التالي
     */
    public function generateVoucherNumber(): string
    {
        $lastEntry = GLEntry::where('source_type', 'transfer_voucher')
            ->orderBy('id', 'desc')
            ->first(['entry_no']);

        if (!$lastEntry || empty($lastEntry->entry_no)) {
            return 'TRN-001';
        }

        $number = (int)str_replace('TRN-', '', $lastEntry->entry_no);
        $nextNumber = str_pad($number + 1, 3, '0', STR_PAD_LEFT);

        return 'TRN-' . $nextNumber;
    }

    /**
     * جلب رصيد الحساب
     */
    public function getAccountBalance($accountId, $currencyId): float
    {
        $balance = AccountBalance::where('account_id', $accountId)
            ->where('currency_id', $currencyId)
            ->value('current_balance');

        return $balance ?? 0.0;
    }

    /**
     * التحقق من صحة البيانات
     */
    private function validateTransferData(array $data): void
    {
        if (empty($data['amount']) || $data['amount'] <= 0) {
            throw new \Exception('المبلغ يجب أن يكون أكبر من صفر');
        }

        if (empty($data['from_account_id'])) {
            throw new \Exception('حساب التحويل منه مطلوب');
        }

        if (empty($data['to_account_id'])) {
            throw new \Exception('حساب التحويل إليه مطلوب');
        }

        if ($data['from_account_id'] == $data['to_account_id']) {
            throw new \Exception('لا يمكن التحويل بين نفس الحساب');
        }

        if (empty($data['currency_id'])) {
            throw new \Exception('العملة مطلوبة');
        }

        if (empty($data['description'])) {
            throw new \Exception('الوصف مطلوب');
        }
    }

    /**
     * الحصول على اسم الحساب
     */
    private function getAccountName($accountId): string
    {
        $account = Account::find($accountId);
        return $account ? $account->AccountName : 'غير محدد';
    }

    /**
     * حفظ بيانات إضافية لسند التحويل
     */
    private function saveTransferVoucherDetails(int $entryId, array $data): void
    {
        // يمكن إضافة جدول منفصل للبيانات الإضافية إذا لزم الأمر
    }

    /**
     * تحديث البيانات الإضافية لسند التحويل
     */
    private function updateTransferVoucherDetails(int $entryId, array $data): void
    {
        // يمكن تحديث بيانات جدول منفصل إذا لزم الأمر
    }
}