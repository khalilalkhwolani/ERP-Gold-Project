<?php

namespace App\Services;

use App\Models\GLEntry;
use App\Models\Account;
use App\Models\Currency;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

class PaymentVoucherService
{
    /**
     * جلب سند صرف بالمعرف
     */
    public function getVoucherById($id): ?array
    {
        $entry = GLEntry::with(['lines.account'])
            ->where('id', $id)
            ->where('source_type', 'payment_voucher')
            ->first();

        if (!$entry) {
            return null;
        }

        // تحويل البيانات إلى تنسيق مناسب للتعديل
        $cashboxLine = $entry->lines->where('credit', '>', 0)->first();
        $toAccountLine = $entry->lines->where('debit', '>', 0)->first();

        return [
            'id' => $entry->id,
            'entry_no' => $entry->entry_no,
            'date' => $entry->entry_date,
            'description' => $entry->description,
            'amount' => $cashboxLine ? $cashboxLine->credit : 0,
            'cashbox_account_id' => $cashboxLine ? $cashboxLine->account_id : null,
            'to_account_id' => $toAccountLine ? $toAccountLine->account_id : null,
            'currency_id' => $entry->currency_id,
            'paid_to' => $toAccountLine ? $toAccountLine->memo : '',
            'status' => $entry->status,
        ];
    }

    /**
     * إنشاء سند صرف جديد
     * 
     * cashbox_account_id: حساب الصندوق الرئيسي (الحساب الذي يُصرف منه - يتم خصم المبلغ)
     * to_account_id: حساب المقابل (الحساب الذي يُصرف إليه - يتم إضافة المبلغ)
     */
    public function createPaymentVoucher(array $data): array
    {
        try {
            DB::beginTransaction();

            // التحقق من صحة البيانات
            $this->validatePaymentData($data);

            // تحويل البيانات إلى الأنواع الصحيحة
            $cashboxAccountId = (int) $data['cashbox_account_id']; // الصندوق الرئيسي (يُصرف منه)
            $toAccountId = (int) $data['to_account_id']; // حساب المصدر (يُصرف إليه)
            $amount = (float) $data['amount'];
            $currencyId = (int) $data['currency_id'];

            // إنشاء القيد الرئيسي
            $entry = GLEntry::createPaymentEntry([
                'date' => $data['date'] ?? Carbon::now()->format('Y-m-d'),
                'description' => $data['description'] ?? 'سند صرف',
                'currency_id' => $currencyId,
                'created_by' => Auth::id() ?? 1,
            ]);

            // إضافة سطر دائن (الصندوق الرئيسي) - تقليل الرصيد
            $entry->addLine(
                accountId: $cashboxAccountId,
                debit: 0,
                credit: $amount,
                memo: 'دائن - صرف من ' . $this->getAccountName($cashboxAccountId)
            );

            // إضافة سطر مدين (الحساب المصروف منه) - زيادة الرصيد
            $entry->addLine(
                accountId: $toAccountId,
                debit: $amount,
                credit: 0,
                memo: 'مدين - ' . ($data['paid_to'] ?? 'غير محدد')
            );

            // حفظ بيانات إضافية في جدول منفصل إذا لزم الأمر
            $this->savePaymentVoucherDetails($entry->id, $data);

            // ترحيل تلقائي إذا طُلب
            if (!empty($data['auto_post']) && ($data['auto_post'] == 1 || $data['auto_post'] === true)) {
                try {
                    $entry->post();
                } catch (\Exception $e) {
                    throw new \Exception('فشل الترحيل التلقائي: ' . $e->getMessage());
                }
            }

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم إنشاء سند الصرف بنجاح',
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
                'message' => 'حدث خطأ أثناء إنشاء سند الصرف: ' . $e->getMessage()
            ];
        }
    }

    /**
     * تحديث سند صرف
     * 
     * cashbox_account_id: حساب الصندوق الرئيسي (الحساب الذي يُصرف منه - يتم خصم المبلغ)
     * to_account_id: حساب المقابل (الحساب الذي يُصرف إليه - يتم إضافة المبلغ)
     */
    public function updatePaymentVoucher(int $id, array $data): array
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
            $this->validatePaymentData($data);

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
                accountId: $data['cashbox_account_id'],
                debit: 0,
                credit: $data['amount'],
                memo: 'دائن - صرف من ' . $this->getAccountName($data['cashbox_account_id'])
            );

            $entry->addLine(
                accountId: $data['to_account_id'],
                debit: $data['amount'],
                credit: 0,
                memo: 'مدين - ' . ($data['paid_to'] ?? 'غير محدد')
            );

            // تحديث البيانات الإضافية
            $this->updatePaymentVoucherDetails($id, $data);

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم تحديث سند الصرف بنجاح',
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
                'message' => 'حدث خطأ أثناء تحديث سند الصرف: ' . $e->getMessage()
            ];
        }
    }

    /**
     * الحصول على تفاصيل سند صرف
     */
    public function getPaymentVoucherDetails(int $id): ?array
    {
        try {
            $entry = GLEntry::with(['lines.account', 'currency', 'creator'])
                ->where('id', $id)
                ->where('source_type', 'payment_voucher')
                ->first();

            if (!$entry) {
                return null;
            }

            // الحصول على البيانات الإضافية
            $details = $this->getPaymentVoucherExtraDetails($id);

            // الحساب الدائن (الصندوق الرئيسي - يُصرف منه)
            $cashboxLine = $entry->lines->where('credit', '>', 0)->first();
            // الحساب المدين (الحساب المصروف إليه)
            $fromAccountLine = $entry->lines->where('debit', '>', 0)->first();

            return [
                'id' => $entry->id,
                'voucher_number' => $entry->entry_no,
                'date' => $entry->entry_date,
                'description' => $entry->description,
                'amount' => $entry->lines->sum('credit'),
                'currency' => $entry->currency->CurrencyCode ?? 'YER',
                'currency_name' => $entry->currency->CurrencyName ?? 'ريال يمني',
                'status' => $entry->status,
                'created_by' => $entry->creator->name ?? 'غير محدد',
                'created_at' => $entry->created_at,
                'posted_at' => $entry->posted_at,
                'cashbox_account_name' => $cashboxLine ? ($cashboxLine->account->AccountName ?? 'غير محدد') : 'غير محدد',
                'from_account_name' => $fromAccountLine ? ($fromAccountLine->account->AccountName ?? 'غير محدد') : 'غير محدد',
                'lines' => $entry->lines->map(function ($line) {
                    return [
                        'account_id' => $line->account_id,
                        'account_name' => $line->account->AccountName ?? 'غير محدد',
                        'debit' => $line->debit_amount,
                        'credit' => $line->credit_amount,
                        'memo' => $line->memo,
                    ];
                }),
                'payment_method' => $details['payment_method'] ?? 'cash',
                'reference_number' => $details['reference_number'] ?? null,
                'paid_to' => $details['paid_to'] ?? null,
            ];

        } catch (\Exception $e) {
            return null;
        }
    }

    /**
     * الحصول على قائمة سندات الصرف
     */
    public function getPaymentVouchers(array $filters = [], int $page = 1, int $perPage = 15): array
    {
        try {
            $query = GLEntry::with(['currency', 'creator', 'lines.account'])
                ->where('source_type', 'payment_voucher')
                ->orderBy('created_at', 'desc');

            // تطبيق الفلاتر
            if (!empty($filters['search'])) {
                $search = $filters['search'];
                $query->where(function ($q) use ($search) {
                    $q->where('entry_number', 'like', "%{$search}%")
                      ->orWhere('description', 'like', "%{$search}%");
                });
            }

            if (!empty($filters['status'])) {
                if ($filters['status'] === 'posted') {
                    $query->where('status', 'posted');
                } elseif ($filters['status'] === 'draft') {
                    $query->where('status', 'draft');
                }
            }

            if (!empty($filters['date_from'])) {
                $query->whereDate('entry_date', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $query->whereDate('entry_date', '<=', $filters['date_to']);
            }

            // التصفح
            $total = $query->count();
            $vouchers = $query->skip(($page - 1) * $perPage)
                            ->take($perPage)
                            ->get();

            return [
                'success' => true,
                'data' => $vouchers->map(function ($entry) {
                    $amount = $entry->lines->sum('credit');

                    // الحصول على أسماء الحسابات من سطور القيد
                    $cashboxAccount = 'غير محدد';
                    $toAccount = 'غير محدد';
                    $paidTo = 'غير محدد';

                    foreach ($entry->lines as $line) {
                        if ($line->credit > 0) {
                            // الحساب الدائن (الصندوق الرئيسي - يُصرف منه)
                            $cashboxAccount = $line->account->AccountName ?? 'غير محدد';
                        } elseif ($line->debit > 0) {
                            // الحساب المدين (الحساب الذي يُصرف إليه)
                            $toAccount = $line->account->AccountName ?? 'غير محدد';
                            if ($line->account->AccountType === 'Customer' || $line->account->AccountType === 'Supplier') {
                                $paidTo = $line->account->AccountName ?? 'غير محدد';
                            }
                        }
                    }

                    return [
                        'id' => $entry->id,
                        'voucher_number' => $entry->entry_no,
                        'date' => $entry->entry_date->format('Y-m-d'),
                        'description' => $entry->description,
                        'amount' => $amount,
                        'currency' => $entry->currency->CurrencyCode ?? 'YER',
                        'status' => $entry->status,
                        'created_at' => $entry->created_at->format('Y-m-d H:i:s'),
                        'paid_to' => $paidTo,
                        'cashbox_account' => $cashboxAccount,
                        'to_account' => $toAccount,
                    ];
                }),
                'pagination' => [
                    'current_page' => $page,
                    'per_page' => $perPage,
                    'total' => $total,
                    'last_page' => ceil($total / $perPage),
                    'from' => ($page - 1) * $perPage + 1,
                    'to' => min($page * $perPage, $total),
                ]
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء جلب البيانات: ' . $e->getMessage(),
                'data' => [],
                'pagination' => [
                    'current_page' => 1,
                    'per_page' => 15,
                    'total' => 0,
                    'last_page' => 1,
                    'from' => 0,
                    'to' => 0
                ]
            ];
        }
    }



    /**
     * الحصول على الإحصائيات
     */
    public function getStatistics(): array
    {
        try {
            $total = GLEntry::where('source_type', 'payment_voucher')->count();
            $posted = GLEntry::where('source_type', 'payment_voucher')->where('status', 'posted')->count();
            $draft = GLEntry::where('source_type', 'payment_voucher')->where('status', 'draft')->count();
            $today = GLEntry::where('source_type', 'payment_voucher')
                           ->whereDate('created_at', Carbon::today())
                           ->count();



            return [
                'total' => $total,
                'posted' => $posted,
                'draft' => $draft,
                'today' => $today,
            ];

        } catch (\Exception $e) {
            return [
                'total' => 0,
                'posted' => 0,
                'draft' => 0,
                'today' => 0,
            ];
        }
    }

    /**
     * الحصول على الحسابات النقدية
     */
    public function getCashAccounts(): array
    {
        try {
            return Account::where('is_group', 0)
                         ->where('IsActive', 1)
                         ->where(function ($query) {
                             $query->where('AccountType', 'Cashbox')
                                   ->orWhere('AccountType', 'Bank');
                         })
                         ->select('AccountID', 'AccountName', 'AccountType')
                         ->get()
                         ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * الحصول على العملات
     */
    public function getCurrencies(): array
    {
        try {
            return Currency::select('CurrencyID', 'CurrencyCode', 'CurrencyName')
                          ->get()
                          ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    /**
     * البحث في الحسابات
     */
    public function searchAccounts(string $search): array
    {
        try {
            return Account::where('AccountName', 'like', "%{$search}%")
                         ->where('IsActive', 1)
                         ->where('is_group', 0)
                         ->whereIn('AccountType', ['Customer', 'Supplier', 'Expense', 'Revenue', 'Asset', 'Liability'])
                         ->select('AccountID', 'AccountName', 'AccountType')
                         ->limit(10)
                         ->get()
                         ->toArray();
        } catch (\Exception $e) {
            return [];
        }
    }

    // دوال مساعدة خاصة
    private function validatePaymentData(array $data): void
    {
        if (empty($data['amount']) || $data['amount'] <= 0) {
            throw new \Exception('المبلغ يجب أن يكون أكبر من صفر');
        }

        if (empty($data['cashbox_account_id'])) {
            throw new \Exception('الصندوق/البنك مطلوب');
        }

        if (empty($data['to_account_id'])) {
            throw new \Exception('الحساب المدفوع إليه مطلوب');
        }

        if ($data['cashbox_account_id'] == $data['to_account_id']) {
            throw new \Exception('لا يمكن أن يكون الصندوق والحساب المدفوع إليه نفس الحساب');
        }
    }

    private function getAccountName(int $accountId): string
    {
        try {
            $account = Account::find($accountId);
            return $account ? $account->AccountName : 'غير محدد';
        } catch (\Exception $e) {
            return 'غير محدد';
        }
    }

    private function savePaymentVoucherDetails(int $entryId, array $data): void
    {
        // يمكن حفظ تفاصيل إضافية في جدول منفصل إذا لزم الأمر
        // مثل payment_method, reference_number, paid_to
    }

    private function updatePaymentVoucherDetails(int $entryId, array $data): void
    {
        // تحديث التفاصيل الإضافية
    }

    private function getPaymentVoucherExtraDetails(int $entryId): array
    {
        // جلب التفاصيل الإضافية من جدول منفصل
        return [
            'payment_method' => 'cash',
            'reference_number' => null,
            'paid_to' => null,
        ];
    }

    private function getCashboxAccountName(int $entryId): string
    {
        try {
            $entry = GLEntry::with('lines.account')->find($entryId);
            if ($entry) {
                $creditLine = $entry->lines->where('credit_amount', '>', 0)->first();
                return $creditLine ? $creditLine->account->AccountName : 'غير محدد';
            }
            return 'غير محدد';
        } catch (\Exception $e) {
            return 'غير محدد';
        }
    }

    private function getToAccountName(int $entryId): string
    {
        try {
            $entry = GLEntry::with('lines.account')->find($entryId);
            if ($entry) {
                $debitLine = $entry->lines->where('debit_amount', '>', 0)->first();
                return $debitLine ? $debitLine->account->AccountName : 'غير محدد';
            }
            return 'غير محدد';
        } catch (\Exception $e) {
            return 'غير محدد';
        }
    }

    /**
     * حذف سند صرف
     */
    public function deletePaymentVoucher(int $id): array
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

            // حذف الأسطر
            $entry->lines()->delete();

            // حذف القيد
            $entry->delete();

            DB::commit();

            return [
                'success' => true,
                'message' => 'تم حذف سند الصرف بنجاح'
            ];

        } catch (\Exception $e) {
            DB::rollBack();

            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء حذف سند الصرف: ' . $e->getMessage()
            ];
        }
    }

    /**
     * ترحيل سند صرف
     */
    public function postPaymentVoucher(int $id): array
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
                    'message' => 'السند مرحل مسبقاً'
                ];
            }

            $entry->post();

            return [
                'success' => true,
                'message' => 'تم ترحيل سند الصرف بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء ترحيل السند: ' . $e->getMessage()
            ];
        }
    }

    /**
     * إلغاء ترحيل سند صرف
     */
    public function unpostPaymentVoucher(int $id): array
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
                'message' => 'تم إلغاء ترحيل سند الصرف بنجاح'
            ];

        } catch (\Exception $e) {
            return [
                'success' => false,
                'message' => 'حدث خطأ أثناء إلغاء ترحيل السند: ' . $e->getMessage()
            ];
        }
    }
}
