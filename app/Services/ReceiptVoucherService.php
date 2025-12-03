<?php

namespace App\Services;

use App\Models\GLEntry;
use App\Models\GLEntryLine;
use App\Models\Account;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class ReceiptVoucherService
{
    /**
     * جلب سند قبض بالمعرف
     */
    public function getVoucherById($id): ?array
    {
        $entry = GLEntry::with(['lines.account'])
            ->where('id', $id)
            ->where('source_type', 'receipt_voucher')
            ->first();

        if (!$entry) {
            return null;
        }

        // تحويل البيانات إلى تنسيق مناسب للتعديل
        $cashboxLine = $entry->lines->where('debit', '>', 0)->first();
        $fromAccountLine = $entry->lines->where('credit', '>', 0)->first();

        return [
            'id' => $entry->id,
            'entry_no' => $entry->entry_no,
            'date' => $entry->entry_date,
            'description' => $entry->description,
            'amount' => $cashboxLine ? $cashboxLine->debit : 0,
            'cashbox_account_id' => $cashboxLine ? $cashboxLine->account_id : null,
            'from_account_id' => $fromAccountLine ? $fromAccountLine->account_id : null,
            'currency_id' => $entry->currency_id,
            'received_from' => $cashboxLine ? $cashboxLine->memo : '',
            'status' => $entry->status,
        ];
    }

    /**
     * إنشاء سند قبض جديد
     */
    public function createReceiptVoucher(array $data): array
    {
        try {
            DB::beginTransaction();

            // التحقق من صحة البيانات
            $this->validateReceiptData($data);

            // إنشاء القيد الرئيسي
            $entry = GLEntry::createReceiptEntry([
                'date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
                'description' => $data['description'] ?? 'سند قبض',
                'currency_id' => $data['currency_id'],
                'created_by' => Auth::id() ?? 1,
            ]);

            // إضافة سطر مدين (الصندوق/البنك)
            $entry->addLine(
                accountId: $data['cashbox_account_id'],
                debit: $data['amount'],
                credit: 0,
                memo: 'مدين - ' . ($data['received_from'] ?? 'غير محدد')
            );

            // إضافة سطر دائن (الحساب المستلم منه)
            $entry->addLine(
                accountId: $data['from_account_id'],
                debit: 0,
                credit: $data['amount'],
                memo: 'دائن - ' . ($data['received_from'] ?? 'غير محدد')
            );

            // حفظ معلومات إضافية في source_id
            $entry->source_id = $entry->id;
            $entry->save();

            // ترحيل القيد إذا كان مطلوباً
            if ($data['auto_post'] ?? false) {
                $entry->post();
            }

            DB::commit();

            return [
                'success' => true,
                'entry_id' => $entry->id,
                'voucher_number' => $entry->entry_no,
                'message' => 'تم إنشاء سند القبض بنجاح'
            ];

        } catch (\Exception $e) {
            DB::rollBack();
            
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إنشاء سند القبض: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تحديث سند قبض
     */
    public function updateReceiptVoucher(int $entryId, array $data): array
    {
        try {
            DB::beginTransaction();

            $entry = GLEntry::receiptVouchers()->find($entryId);

            if (!$entry) {
                throw new \Exception('السند غير موجود');
            }

            if ($entry->status === 'posted') {
                throw new \Exception('لا يمكن تعديل سند مرحل');
            }

            // التحقق من صحة البيانات
            $this->validateReceiptData($data);

            // تحديث بيانات القيد
            $entry->update([
                'entry_date' => $data['date'],
                'description' => $data['description'],
                'currency_id' => $data['currency_id'],
            ]);

            // حذف السطور القديمة
            $entry->lines()->delete();

            // إضافة السطور الجديدة
            // سطر مدين (الصندوق/البنك)
            $entry->addLine(
                accountId: $data['cashbox_account_id'],
                debit: $data['amount'],
                credit: 0,
                memo: 'مدين - ' . ($data['received_from'] ?? 'غير محدد')
            );

            // سطر دائن (الحساب المستلم منه)
            $entry->addLine(
                accountId: $data['from_account_id'],
                debit: 0,
                credit: $data['amount'],
                memo: 'دائن - ' . ($data['received_from'] ?? 'غير محدد')
            );

            DB::commit();

            return [
                'success' => true,
                'entry_id' => $entry->id,
                'voucher_number' => $entry->entry_no,
                'message' => 'تم تحديث سند القبض بنجاح'
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء تحديث سند القبض: ' . $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على قائمة سندات القبض
     */
    public function getReceiptVouchers(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        $query = GLEntry::receiptVouchers()
            ->with(['lines.account', 'currency', 'creator'])
            ->orderByDesc('entry_date')
            ->orderByDesc('created_at');

        // تطبيق الفلاتر
        if (!empty($filters['status'])) {
            if ($filters['status'] === 'posted') {
                $query->posted();
            } elseif ($filters['status'] === 'draft') {
                $query->draft();
            }
        }

        if (!empty($filters['date_from'])) {
            $query->where('entry_date', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('entry_date', '<=', $filters['date_to']);
        }

        if (!empty($filters['search'])) {
            $query->where(function($q) use ($filters) {
                $q->where('entry_no', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('description', 'like', '%' . $filters['search'] . '%');
            });
        }

        // التصفح
        $total = $query->count();
        $vouchers = $query->skip(($page - 1) * $perPage)
                         ->take($perPage)
                         ->get();

        // تحويل البيانات للتنسيق المطلوب
        $data = $vouchers ? $vouchers->map(function($entry) {
            return $this->formatVoucherData($entry);
        }) : collect();

        return [
            'data' => $data,
            'pagination' => [
                'current_page' => $page,
                'per_page' => $perPage,
                'total' => $total,
                'last_page' => ceil($total / $perPage),
                'from' => ($page - 1) * $perPage + 1,
                'to' => min($page * $perPage, $total),
            ]
        ];
    }

    /**
     * الحصول على تفاصيل سند قبض
     */
    public function getReceiptVoucherDetails(int $entryId): ?array
    {
        $entry = GLEntry::receiptVouchers()
            ->with(['lines.account', 'currency', 'creator'])
            ->find($entryId);

        if (!$entry) {
            return null;
        }

        return $this->formatVoucherData($entry, true);
    }

    /**
     * حذف سند قبض
     */
    public function deleteReceiptVoucher(int $entryId): bool
    {
        try {
            DB::beginTransaction();

            $entry = GLEntry::receiptVouchers()->find($entryId);
            
            if (!$entry) {
                throw new \Exception('السند غير موجود');
            }

            if ($entry->status === 'posted') {
                throw new \Exception('لا يمكن حذف سند مرحل');
            }

            // حذف السطور أولاً
            $entry->lines()->delete();
            
            // حذف القيد
            $entry->delete();

            DB::commit();
            return true;

        } catch (\Exception $e) {
            DB::rollBack();
            return false;
        }
    }

    /**
     * ترحيل سند قبض
     */
    public function postReceiptVoucher(int $entryId): array
    {
        try {
            $entry = GLEntry::receiptVouchers()->find($entryId);
            
            if (!$entry) {
                throw new \Exception('السند غير موجود');
            }

            $entry->post();

            return [
                'success' => true,
                'message' => 'تم ترحيل السند بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * إلغاء ترحيل سند قبض
     */
    public function unpostReceiptVoucher(int $entryId): array
    {
        try {
            $entry = GLEntry::receiptVouchers()->find($entryId);
            
            if (!$entry) {
                throw new \Exception('السند غير موجود');
            }

            $entry->unpost();

            return [
                'success' => true,
                'message' => 'تم إلغاء ترحيل السند بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على إحصائيات سندات القبض
     */
    public function getStatistics(): array
    {
        $today = Carbon::today();
        $thisMonth = Carbon::now()->startOfMonth();

        return [
            'total_count' => GLEntry::receiptVouchers()->count(),
            'posted_count' => GLEntry::receiptVouchers()->posted()->count(),
            'draft_count' => GLEntry::receiptVouchers()->draft()->count(),
            'today_count' => GLEntry::receiptVouchers()->whereDate('entry_date', $today)->count(),
            'month_count' => GLEntry::receiptVouchers()->where('entry_date', '>=', $thisMonth)->count(),
            'total_amount' => GLEntry::receiptVouchers()->posted()->sum('total_debit'),
            'today_amount' => GLEntry::receiptVouchers()->posted()->whereDate('entry_date', $today)->sum('total_debit'),
            'month_amount' => GLEntry::receiptVouchers()->posted()->where('entry_date', '>=', $thisMonth)->sum('total_debit'),
        ];
    }

    /**
     * الحصول على الحسابات النقدية (صناديق وبنوك)
     */
    public function getCashAccounts(): array
    {
        return Account::whereIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', true)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType'])
            ->toArray();
    }

    /**
     * الحصول على العملات
     */
    public function getCurrencies(): array
    {
        return Currency::orderBy('CurrencyName')
            ->get(['CurrencyID', 'CurrencyCode', 'CurrencyName', 'IsDefault'])
            ->toArray();
    }

    /**
     * البحث في الحسابات
     */
    public function searchAccounts(string $query, array $types = []): array
    {
        $accountQuery = Account::where('IsActive', true)
            ->where(function($q) use ($query) {
                $q->where('AccountName', 'like', '%' . $query . '%');
            });

        if (!empty($types)) {
            $accountQuery->whereIn('AccountType', $types);
        }

        return $accountQuery->orderBy('AccountName')
            ->limit(20)
            ->get(['AccountID', 'AccountName', 'AccountType'])
            ->toArray();
    }

    /**
     * التحقق من صحة بيانات سند القبض
     */
    private function validateReceiptData(array $data): void
    {
        if (empty($data['amount']) || $data['amount'] <= 0) {
            throw new \Exception('المبلغ مطلوب ويجب أن يكون أكبر من صفر');
        }

        if (empty($data['cashbox_account_id'])) {
            throw new \Exception('حساب الصندوق/البنك مطلوب');
        }

        if (empty($data['from_account_id'])) {
            throw new \Exception('الحساب المستلم منه مطلوب');
        }

        if ($data['cashbox_account_id'] == $data['from_account_id']) {
            throw new \Exception('لا يمكن أن يكون الصندوق والحساب المستلم منه نفس الحساب');
        }

        if (empty($data['currency_id'])) {
            throw new \Exception('العملة مطلوبة');
        }
    }

    /**
     * ترجمة نوع الحساب إلى العربية
     */
    private function translateAccountType(string $type): string
    {
        $translations = [
            'Customer' => 'عميل',
            'Supplier' => 'مورد',
            'Cashbox' => 'صندوق',
            'Bank' => 'بنك',
            'Expense' => 'مصروف',
            'Revenue' => 'إيراد',
            'Asset' => 'أصل',
            'Liability' => 'التزام',
            'Equity' => 'حقوق ملكية'
        ];

        return $translations[$type] ?? $type;
    }

    /**
     * تنسيق بيانات السند للعرض
     */
    private function formatVoucherData(GLEntry $entry, bool $includeDetails = false): array
    {
        $debitLine = $entry->lines->where('debit', '>', 0)->first();
        $creditLine = $entry->lines->where('credit', '>', 0)->first();

        $data = [
            'id' => $entry->id,
            'voucher_number' => $entry->entry_no,
            'date' => $entry->entry_date ? $entry->entry_date->format('Y-m-d H:i:s') : now()->format('Y-m-d H:i:s'),
            'description' => $entry->description ?? '',
            'amount' => $debitLine ? $debitLine->debit : 0,
            'currency' => $entry->currency->CurrencyCode ?? 'YER',
            'status' => $entry->status ?? 'draft',
            'posted_at' => $entry->posted_at?->format('Y-m-d H:i:s'),
            'created_at' => $entry->created_at->format('Y-m-d H:i:s'),
            'cashbox_account' => $debitLine?->account->AccountName ?? 'غير محدد',
            'from_account' => $creditLine?->account->AccountName ?? 'غير محدد',
        ];

        if ($includeDetails) {
            $data['lines'] = $entry->lines->map(function($line) {
                return [
                    'account_id' => $line->account_id,
                    'account_name' => $line->account->AccountName,
                    'account_type' => $this->translateAccountType($line->account->AccountType),
                    'debit' => $line->debit,
                    'credit' => $line->credit,
                    'memo' => $line->memo,
                ];
            })->toArray();
        }

        return $data;
    }
}
