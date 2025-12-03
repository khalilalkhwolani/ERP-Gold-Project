<?php

namespace App\Services;

use App\Models\Payment;
use App\Models\Account;
use App\Models\Currency;
use App\Models\GlEntry;
use App\Models\GlEntryLine;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Auth;
use Carbon\Carbon;

/**
 * PaymentService - خدمة إدارة المدفوعات
 * 
 * تتولى جميع العمليات المتعلقة بسندات القبض والصرف
 * مع إنشاء القيود المحاسبية التلقائية
 */
class PaymentService
{
    /**
     * جلب قائمة المدفوعات مع الفلترة والبحث - جميع الأنواع
     */
    public function getPayments(array $filters = []): array
    {
        $allPayments = collect();

        // 1. جلب المدفوعات من جدول payments
        $paymentsQuery = Payment::with(['fromAccount', 'toAccount', 'currency', 'user'])
            ->orderBy('PaymentDate', 'desc');

        if (!empty($filters['search'])) {
            $paymentsQuery->where(function($q) use ($filters) {
                $q->where('PaymentNumber', 'like', '%' . $filters['search'] . '%')
                  ->orWhere('Description', 'like', '%' . $filters['search'] . '%');
            });
        }

        if (!empty($filters['date_from'])) {
            $paymentsQuery->where('PaymentDate', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $paymentsQuery->where('PaymentDate', '<=', $filters['date_to']);
        }

        $payments = $paymentsQuery->get()->map(function($payment) {
            return (object)[
                'id' => $payment->PaymentID,
                'number' => $payment->PaymentNumber,
                'date' => $payment->PaymentDate,
                'type' => $payment->FromAccountID && $payment->ToAccountID ?
                    ($payment->fromAccount && $payment->fromAccount->AccountType == 'Customer' ? 'receipt' : 'payment') : 'transfer',
                'type_label' => $payment->FromAccountID && $payment->ToAccountID ?
                    ($payment->fromAccount && $payment->fromAccount->AccountType == 'Customer' ? 'سند قبض' : 'سند صرف') : 'تحويل',
                'type_icon' => $payment->FromAccountID && $payment->ToAccountID ?
                    ($payment->fromAccount && $payment->fromAccount->AccountType == 'Customer' ? 'fa-hand-holding-usd' : 'fa-money-bill-alt') : 'fa-exchange-alt',
                'type_key' => $payment->FromAccountID && $payment->ToAccountID ?
                    ($payment->fromAccount && $payment->fromAccount->AccountType == 'Customer' ? 'receipt' : 'payment') : 'transfer',
                'from_account' => $payment->fromAccount->AccountName ?? '',
                'to_account' => $payment->toAccount->AccountName ?? '',
                'amount' => $payment->Amount,
                'currency' => $payment->currency->CurrencyCode ?? 'YER',
                'description' => $payment->Description,
                'user' => $payment->user->FullName ?? '',
                'source' => 'payments',
                'PaymentID' => $payment->PaymentID,
                'PaymentDate' => $payment->PaymentDate,
                'Amount' => $payment->Amount,
                'Description' => $payment->Description,
                'fromAccount' => $payment->fromAccount,
                'toAccount' => $payment->toAccount,
                'currency' => $payment->currency,
                'user' => $payment->user
            ];
        });

        $allPayments = $allPayments->merge($payments);

        // 2. جلب مدفوعات المبيعات
        try {
            $salesPayments = DB::table('sales_invoices as si')
                ->join('sales_payments as sp', 'si.InvoiceID', '=', 'sp.InvoiceID')
                ->join('accounts as from_acc', 'sp.FromAccountID', '=', 'from_acc.AccountID')
                ->join('accounts as to_acc', 'sp.ToAccountID', '=', 'to_acc.AccountID')
                ->join('currencies as c', 'sp.CurrencyID', '=', 'c.CurrencyID')
                ->leftJoin('users as u', 'sp.UserID', '=', 'u.UserID')
                ->select(
                    'sp.PaymentID as id',
                    'si.InvoiceNumber as number',
                    'sp.PaymentDate as date',
                    'from_acc.AccountName as from_account',
                    'to_acc.AccountName as to_account',
                    'sp.Amount as amount',
                    'c.CurrencyCode as currency',
                    'sp.Description as description',
                    'u.FullName as user',
                    'sp.*'
                );

            if (!empty($filters['search'])) {
                $salesPayments->where(function($q) use ($filters) {
                    $q->where('si.InvoiceNumber', 'like', '%' . $filters['search'] . '%')
                      ->orWhere('sp.Description', 'like', '%' . $filters['search'] . '%');
                });
            }

            if (!empty($filters['date_from'])) {
                $salesPayments->where('sp.PaymentDate', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $salesPayments->where('sp.PaymentDate', '<=', $filters['date_to']);
            }

            $salesPaymentsData = $salesPayments->get()->map(function($payment) {
                return (object)[
                    'id' => 'sales_' . $payment->id,
                    'number' => $payment->number,
                    'date' => $payment->date,
                    'type' => 'sales_payment',
                    'type_label' => 'دفعة مبيعات',
                    'type_icon' => 'fa-shopping-cart',
                    'type_key' => 'sales',
                    'from_account' => $payment->from_account,
                    'to_account' => $payment->to_account,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'description' => $payment->description,
                    'user' => $payment->user,
                    'source' => 'sales',
                    'PaymentID' => $payment->PaymentID,
                    'PaymentDate' => $payment->date,
                    'Amount' => $payment->amount,
                    'Description' => $payment->description
                ];
            });

            $allPayments = $allPayments->merge($salesPaymentsData);
        } catch (\Exception $e) {
            // في حالة عدم وجود جداول المبيعات
        }

        // 3. جلب مدفوعات المشتريات
        try {
            $purchasePayments = DB::table('purchase_invoices as pi')
                ->join('purchase_payments as pp', 'pi.InvoiceID', '=', 'pp.InvoiceID')
                ->join('accounts as from_acc', 'pp.FromAccountID', '=', 'from_acc.AccountID')
                ->join('accounts as to_acc', 'pp.ToAccountID', '=', 'to_acc.AccountID')
                ->join('currencies as c', 'pp.CurrencyID', '=', 'c.CurrencyID')
                ->leftJoin('users as u', 'pp.UserID', '=', 'u.UserID')
                ->select(
                    'pp.PaymentID as id',
                    'pi.InvoiceNumber as number',
                    'pp.PaymentDate as date',
                    'from_acc.AccountName as from_account',
                    'to_acc.AccountName as to_account',
                    'pp.Amount as amount',
                    'c.CurrencyCode as currency',
                    'pp.Description as description',
                    'u.FullName as user',
                    'pp.*'
                );

            if (!empty($filters['search'])) {
                $purchasePayments->where(function($q) use ($filters) {
                    $q->where('pi.InvoiceNumber', 'like', '%' . $filters['search'] . '%')
                      ->orWhere('pp.Description', 'like', '%' . $filters['search'] . '%');
                });
            }

            if (!empty($filters['date_from'])) {
                $purchasePayments->where('pp.PaymentDate', '>=', $filters['date_from']);
            }

            if (!empty($filters['date_to'])) {
                $purchasePayments->where('pp.PaymentDate', '<=', $filters['date_to']);
            }

            $purchasePaymentsData = $purchasePayments->get()->map(function($payment) {
                return (object)[
                    'id' => 'purchase_' . $payment->id,
                    'number' => $payment->number,
                    'date' => $payment->date,
                    'type' => 'purchase_payment',
                    'type_label' => 'دفعة مشتريات',
                    'type_icon' => 'fa-shopping-bag',
                    'type_key' => 'purchase',
                    'from_account' => $payment->from_account,
                    'to_account' => $payment->to_account,
                    'amount' => $payment->amount,
                    'currency' => $payment->currency,
                    'description' => $payment->description,
                    'user' => $payment->user,
                    'source' => 'purchases',
                    'PaymentID' => $payment->PaymentID,
                    'PaymentDate' => $payment->date,
                    'Amount' => $payment->amount,
                    'Description' => $payment->description
                ];
            });

            $allPayments = $allPayments->merge($purchasePaymentsData);
        } catch (\Exception $e) {
            // في حالة عدم وجود جداول المشتريات
        }

        // ترتيب النتائج حسب التاريخ
        $allPayments = $allPayments->sortByDesc('date');

        // تطبيق فلتر النوع
        if (!empty($filters['type'])) {
            $allPayments = $allPayments->filter(function($payment) use ($filters) {
                return $payment->type_key === $filters['type'];
            });
        }

        // التصفح اليدوي
        $perPage = $filters['per_page'] ?? 20;
        $currentPage = $filters['page'] ?? 1;
        $total = $allPayments->count();
        $items = $allPayments->forPage($currentPage, $perPage)->values();

        return [
            'success' => true,
            'data' => $items->toArray(),
            'pagination' => [
                'current_page' => (int)$currentPage,
                'last_page' => (int)ceil($total / $perPage),
                'per_page' => (int)$perPage,
                'total' => $total,
            ]
        ];
    }

    /**
     * إنشاء سند قبض جديد
     */
    public function createReceipt(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // التحقق من البيانات
            $validation = $this->validateReceiptData($data);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            // إنشاء السند
            $payment = new Payment([
                'PaymentNumber' => Payment::generatePaymentNumber('RV'),
                'FromAccountID' => $data['from_account_id'], // العميل/المصدر
                'ToAccountID' => $data['to_account_id'], // الصندوق/البنك
                'PaymentDate' => $data['payment_date'] ?? now(),
                'Amount' => $data['amount'],
                'CurrencyID' => $data['currency_id'],
                'Description' => $data['description'],
                'UserID' => Auth::id(),
            ]);

            $payment->save();

            // تحديث أرصدة الحسابات (account_balances)
            $this->adjustBalance($payment->ToAccountID, $payment->CurrencyID, (float)$payment->Amount);
            $this->adjustBalance($payment->FromAccountID, $payment->CurrencyID, - (float)$payment->Amount);

            // إنشاء القيد المحاسبي
            $this->createAccountingEntry($payment, 'receipt');

            return [
                'success' => true,
                'payment' => $payment->load(['fromAccount', 'toAccount', 'currency']),
                'message' => 'تم إنشاء سند القبض بنجاح'
            ];
        });
    }

    /**
     * إنشاء سند صرف جديد
     */
    public function createPayment(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // التحقق من البيانات
            $validation = $this->validatePaymentData($data);
            if (!$validation['valid']) {
                return ['success' => false, 'errors' => $validation['errors']];
            }

            // التحقق من الرصيد
            $balanceCheck = $this->checkAccountBalance($data['from_account_id'], $data['amount']);
            if (!$balanceCheck['sufficient']) {
                return [
                    'success' => false, 
                    'errors' => ['الرصيد غير كافي. الرصيد المتاح: ' . $balanceCheck['available']]
                ];
            }

            // إنشاء السند
            $payment = new Payment([
                'PaymentNumber' => Payment::generatePaymentNumber('PV'),
                'FromAccountID' => $data['from_account_id'], // الصندوق/البنك
                'ToAccountID' => $data['to_account_id'], // المورد/المصروف
                'PaymentDate' => $data['payment_date'] ?? now(),
                'Amount' => $data['amount'],
                'CurrencyID' => $data['currency_id'],
                'Description' => $data['description'],
                'UserID' => Auth::id(),
            ]);

            $payment->save();

            // تحديث أرصدة الحسابات (account_balances)
            $this->adjustBalance($payment->FromAccountID, $payment->CurrencyID, - (float)$payment->Amount);
            $this->adjustBalance($payment->ToAccountID, $payment->CurrencyID, (float)$payment->Amount);

            // إنشاء القيد المحاسبي
            $this->createAccountingEntry($payment, 'payment');

            return [
                'success' => true,
                'payment' => $payment->load(['fromAccount', 'toAccount', 'currency']),
                'message' => 'تم إنشاء سند الصرف بنجاح'
            ];
        });
    }

    /**
     * إنشاء دفعة مرتبطة بفاتورة
     */
    public function createInvoicePayment(array $data): array
    {
        return DB::transaction(function () use ($data) {
            // التحقق من وجود الفاتورة
            $transaction = DB::table('transactions')
                ->where('TransactionID', $data['transaction_id'])
                ->first();

            if (!$transaction) {
                return ['success' => false, 'errors' => ['الفاتورة غير موجودة']];
            }

            // تحديد نوع السند حسب نوع الفاتورة
            $isReceipt = $data['type'] === 'sale'; // فاتورة بيع = سند قبض

            // تحديد الحسابات
            if ($isReceipt) {
                // سند قبض: من العميل إلى الصندوق
                $fromAccountId = $transaction->AccountID; // العميل
                $toAccountId = $data['payment_account_id']; // الصندوق
                $paymentNumber = Payment::generatePaymentNumber('RV');
                $description = "دفعة من العميل لفاتورة بيع رقم {$transaction->TransactionNumber}";
            } else {
                // سند صرف: من الصندوق إلى المورد
                $fromAccountId = $data['payment_account_id']; // الصندوق
                $toAccountId = $transaction->AccountID; // المورد
                $paymentNumber = Payment::generatePaymentNumber('PV');
                $description = "دفعة للمورد لفاتورة شراء رقم {$transaction->TransactionNumber}";
            }

            // إنشاء السند
            $payment = new Payment([
                'PaymentNumber' => $paymentNumber,
                'TransactionID' => $data['transaction_id'],
                'FromAccountID' => $fromAccountId,
                'ToAccountID' => $toAccountId,
                'PaymentDate' => now(),
                'Amount' => $data['amount'],
                'CurrencyID' => $data['currency_id'],
                'Description' => $data['payment_notes'] ?: $description,
                'UserID' => Auth::id(),
            ]);

            $payment->save();

            // إنشاء القيد المحاسبي
            $this->createPaymentGLEntry($payment, $isReceipt);

            return [
                'success' => true,
                'message' => 'تم حفظ الدفعة بنجاح',
                'payment' => $payment
            ];
        });
    }

    /**
     * تحديث سند موجود
     */
    public function updatePayment(int $paymentId, array $data): array
    {
        return DB::transaction(function () use ($paymentId, $data) {
            $payment = Payment::find($paymentId);
            if (!$payment) {
                return ['success' => false, 'errors' => ['السند غير موجود']];
            }

            // عكس الأثر السابق على الأرصدة وحذف القيد المحاسبي القديم
            $this->applyBalanceForPayment($payment, -1);
            $this->deleteAccountingEntry($payment);

            // تحديث البيانات
            $payment->update([
                'FromAccountID' => $data['from_account_id'],
                'ToAccountID' => $data['to_account_id'],
                'PaymentDate' => $data['payment_date'],
                'Amount' => $data['amount'],
                'CurrencyID' => $data['currency_id'],
                'Description' => $data['description'],
            ]);

            // تطبيق الأثر الجديد وإنشاء قيد محاسبي جديد
            $type = $payment->type_key === 'receipt' ? 'receipt' : 'payment';
            $this->applyBalanceForPayment($payment, +1);
            $this->createAccountingEntry($payment, $type);

            return [
                'success' => true,
                'payment' => $payment->load(['fromAccount', 'toAccount', 'currency']),
                'message' => 'تم تحديث السند بنجاح'
            ];
        });
    }

    /**
     * حذف سند
     */
    public function deletePayment(int $paymentId): array
    {
        return DB::transaction(function () use ($paymentId) {
            $payment = Payment::find($paymentId);
            if (!$payment) {
                return ['success' => false, 'errors' => ['السند غير موجود']];
            }

            // عكس أثر الأرصدة أولاً
            $this->applyBalanceForPayment($payment, -1);

            // حذف القيد المحاسبي
            $this->deleteAccountingEntry($payment);

            // حذف السند
            $payment->delete();

            return [
                'success' => true,
                'message' => 'تم حذف السند بنجاح'
            ];
        });
    }

    /**
     * جلب حسابات الصناديق والبنوك
     */
    public function getCashAndBankAccounts(): array
    {
        // Get cash accounts from "Cash Boxes and Banks" parent group and its children
        $cashBoxesGroup = Account::where(function($query) {
                $query->where('AccountName', 'like', '%صناديق%')
                      ->orWhere('AccountName', 'like', '%بنك%')
                      ->orWhere('AccountName', 'الخزينة');
            })
            ->where('is_group', 1)
            ->pluck('AccountID');

        $accounts = Account::where('is_group', 0)
            ->where('IsActive', 1)
            ->where(function($query) use ($cashBoxesGroup) {
                $query->whereIn('AccountType', ['Cashbox', 'Bank'])
                      ->orWhereIn('ParentAccountID', $cashBoxesGroup);
            })
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);

        return $accounts->toArray();
    }

    /**
     * جلب الحسابات الأخرى (غير الصناديق والبنوك)
     */
    public function getOtherAccounts(): array
    {
        $accounts = Account::whereNotIn('AccountType', ['Cashbox', 'Bank'])
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get(['AccountID', 'AccountName', 'AccountType']);

        return $accounts->toArray();
    }

    /**
     * البحث في الحسابات
     */
    public function searchAccounts(string $query, bool $excludeCashBank = false): array
    {
        $accountsQuery = Account::where('IsActive', 1)
            ->where(function ($q) use ($query) {
                $q->where('AccountName', 'like', "%{$query}%")
                  ->orWhere('AccountID', $query);
            });

        if ($excludeCashBank) {
            $accountsQuery->whereNotIn('AccountType', ['Cashbox', 'Bank']);
        }

        $accounts = $accountsQuery->orderBy('AccountName')
            ->limit(20)
            ->get(['AccountID', 'AccountName', 'AccountType']);

        return $accounts->toArray();
    }

    /**
     * جلب العملات المتاحة
     */
    public function getCurrencies(): array
    {
        $currencies = Currency::orderBy('CurrencyName')
            ->get(['CurrencyID', 'CurrencyCode', 'CurrencyName', 'IsDefault']);

        return $currencies->toArray();
    }

    /**
     * التحقق من رصيد الحساب
     */
    private function checkAccountBalance(int $accountId, float $amount): array
    {
        // تفضيل قراءة الرصيد من account_balances إن وجد (أسرع وأدق للصناديق/البنوك)
        $acctCol = \Illuminate\Support\Facades\Schema::hasColumn('account_balances','account_id') ? 'account_id' : 'AccountID';
        $balCol  = \Illuminate\Support\Facades\Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';

        // مجموع أرصدة كل العملات (يمكن لاحقاً تقييدها بعملة معينة عند الحاجة)
        $balance = (float) DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->sum($balCol);

        // إن لم تتوفر الأرصدة في الجدول، اسقط على GL lines
        if ($balance === 0.0) {
            $balance = (float) GlEntryLine::where('account_id', $accountId)
                ->selectRaw('COALESCE(SUM(debit),0) - COALESCE(SUM(credit),0) as balance')
                ->value('balance') ?? 0.0;
        }

        return [
            'sufficient' => $balance >= $amount,
            'available' => $balance,
            'requested' => $amount
        ];
    }

    /**
     * ضبط رصيد حساب/عملة في جدول account_balances
     */
    private function adjustBalance(int $accountId, int $currencyId, float $delta): void
    {
        $acctCol = \Illuminate\Support\Facades\Schema::hasColumn('account_balances','account_id') ? 'account_id' : 'AccountID';
        $currCol = \Illuminate\Support\Facades\Schema::hasColumn('account_balances','currency_id') ? 'currency_id' : 'CurrencyID';
        $balCol  = \Illuminate\Support\Facades\Schema::hasColumn('account_balances','current_balance') ? 'current_balance' : 'CurrentBalance';

        // تأكد من وجود السطر
        $exists = DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->exists();
        if (!$exists) {
            $payload = [
                $acctCol => $accountId,
                $currCol => $currencyId,
                $balCol  => 0,
            ];
            if (\Illuminate\Support\Facades\Schema::hasColumn('account_balances','created_at')) {
                $payload['created_at'] = now();
            }
            if (\Illuminate\Support\Facades\Schema::hasColumn('account_balances','updated_at')) {
                $payload['updated_at'] = now();
            }
            DB::table('account_balances')->insert($payload);
        }

        $update = [ $balCol => DB::raw($balCol.' + '.($delta+0)) ];
        if (\Illuminate\Support\Facades\Schema::hasColumn('account_balances','updated_at')) {
            $update['updated_at'] = now();
        }
        DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->update($update);
    }

    /**
     * تطبيق أثر السند على الأرصدة (+1 للتطبيق، -1 للعكس)
     */
    private function applyBalanceForPayment(Payment $payment, int $sign = 1): void
    {
        $amount = (float) $payment->Amount * $sign;
        $this->adjustBalance($payment->ToAccountID, $payment->CurrencyID, $amount);
        $this->adjustBalance($payment->FromAccountID, $payment->CurrencyID, -$amount);
    }

    /**
     * التحقق من صحة بيانات سند القبض
     */
    private function validateReceiptData(array $data): array
    {
        $errors = [];

        if (empty($data['from_account_id'])) {
            $errors[] = 'يجب اختيار الحساب المُرسِل';
        }

        if (empty($data['to_account_id'])) {
            $errors[] = 'يجب اختيار حساب الاستلام';
        }

        if (empty($data['amount']) || $data['amount'] <= 0) {
            $errors[] = 'يجب إدخال مبلغ صحيح';
        }

        if (empty($data['currency_id'])) {
            $errors[] = 'يجب اختيار العملة';
        }

        if (empty($data['description'])) {
            $errors[] = 'يجب إدخال وصف للعملية';
        }

        // التحقق من أن حساب الاستلام هو صندوق أو بنك
        if (!empty($data['to_account_id'])) {
            $toAccount = Account::find($data['to_account_id']);
            if (!$toAccount || !in_array($toAccount->AccountType, ['Cashbox', 'Bank'])) {
                $errors[] = 'حساب الاستلام يجب أن يكون صندوق أو بنك';
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * التحقق من صحة بيانات سند الصرف
     */
    private function validatePaymentData(array $data): array
    {
        $errors = [];

        if (empty($data['from_account_id'])) {
            $errors[] = 'يجب اختيار حساب الدفع';
        }

        if (empty($data['to_account_id'])) {
            $errors[] = 'يجب اختيار الحساب المُستفيد';
        }

        if (empty($data['amount']) || $data['amount'] <= 0) {
            $errors[] = 'يجب إدخال مبلغ صحيح';
        }

        if (empty($data['currency_id'])) {
            $errors[] = 'يجب اختيار العملة';
        }

        if (empty($data['description'])) {
            $errors[] = 'يجب إدخال وصف للعملية';
        }

        // التحقق من أن حساب الدفع هو صندوق أو بنك
        if (!empty($data['from_account_id'])) {
            $fromAccount = Account::find($data['from_account_id']);
            if (!$fromAccount || !in_array($fromAccount->AccountType, ['Cashbox', 'Bank'])) {
                $errors[] = 'حساب الدفع يجب أن يكون صندوق أو بنك';
            }
        }

        return ['valid' => empty($errors), 'errors' => $errors];
    }

    /**
     * إنشاء القيد المحاسبي للسند
     */
    private function createAccountingEntry(Payment $payment, string $type): void
    {
        // توليد رقم القيد GL-YYYYMMDD-#### كما هو مستخدم في المبيعات
        $date = now()->format('Ymd');
        $lastNumber = GlEntry::where('entry_no', 'like', "GL-{$date}-%")
            ->orderByDesc('id')
            ->value('entry_no');
        if ($lastNumber) {
            $parts = explode('-', $lastNumber);
            $sequence = (int) end($parts) + 1;
        } else {
            $sequence = 1;
        }
        $entryNo = "GL-{$date}-" . str_pad($sequence, 4, '0', STR_PAD_LEFT);

        // إنشاء القيد الرئيسي بالحقول المعيارية (snake_case)
        $glEntry = GlEntry::create([
            'entry_no'     => $entryNo,
            'entry_date'   => $payment->PaymentDate,
            'description'  => $payment->Description,
            'currency_id'  => $payment->CurrencyID,
            'status'       => 'posted',
            'posted_at'    => now(),
            'created_by'   => $payment->UserID,
            'source_type'  => 'payment',
            'source_id'    => $payment->PaymentID,
            'total_debit'  => $payment->Amount,
            'total_credit' => $payment->Amount,
        ]);

        $lineNo = 1;
        if ($type === 'receipt') {
            // سند قبض: مدين الصندوق/البنك، دائن الحساب الآخر
            GlEntryLine::create([
                'entry_id'  => $glEntry->id,
                'account_id'=> $payment->ToAccountID,
                'line_no'   => $lineNo++,
                'debit'     => $payment->Amount,
                'credit'    => 0,
                'memo'      => "استلام من: " . optional($payment->fromAccount)->AccountName,
            ]);

            GlEntryLine::create([
                'entry_id'  => $glEntry->id,
                'account_id'=> $payment->FromAccountID,
                'line_no'   => $lineNo++,
                'debit'     => 0,
                'credit'    => $payment->Amount,
                'memo'      => "دفع إلى: " . optional($payment->toAccount)->AccountName,
            ]);
        } else {
            // سند صرف: مدين الحساب الآخر، دائن الصندوق/البنك
            GlEntryLine::create([
                'entry_id'  => $glEntry->id,
                'account_id'=> $payment->ToAccountID,
                'line_no'   => $lineNo++,
                'debit'     => $payment->Amount,
                'credit'    => 0,
                'memo'      => "دفع من: " . optional($payment->fromAccount)->AccountName,
            ]);

            GlEntryLine::create([
                'entry_id'  => $glEntry->id,
                'account_id'=> $payment->FromAccountID,
                'line_no'   => $lineNo++,
                'debit'     => 0,
                'credit'    => $payment->Amount,
                'memo'      => "استلام في: " . optional($payment->toAccount)->AccountName,
            ]);
        }
    }

    /**
     * حذف القيد المحاسبي للسند
     */
    private function deleteAccountingEntry(Payment $payment): void
    {
        $glEntry = GlEntry::where('source_type', 'payment')
            ->where('source_id', $payment->PaymentID)
            ->first();

        if ($glEntry) {
            // حذف تفاصيل القيد
            GlEntryLine::where('entry_id', $glEntry->id)->delete();

            // حذف القيد الرئيسي
            $glEntry->delete();
        }
    }

    /**
     * جلب تفاصيل سند واحد
     */
    public function getPaymentDetails(int $paymentId): array
    {
        $payment = Payment::with(['fromAccount', 'toAccount', 'currency', 'user'])
            ->find($paymentId);

        if (!$payment) {
            return ['success' => false, 'error' => 'السند غير موجود'];
        }

        return [
            'success' => true,
            'payment' => $payment
        ];
    }

    /**
     * جلب إحصائيات المدفوعات
     */
    public function getPaymentStats(array $filters = []): array
    {
        $query = Payment::query();

        // تطبيق فلاتر التاريخ
        if (!empty($filters['date_from'])) {
            $query->where('PaymentDate', '>=', $filters['date_from']);
        }

        if (!empty($filters['date_to'])) {
            $query->where('PaymentDate', '<=', $filters['date_to']);
        }

        // حساب الإحصائيات
        $totalReceipts = (clone $query)->receipts()->sum('Amount');
        $totalPayments = (clone $query)->payments()->sum('Amount');
        $countReceipts = (clone $query)->receipts()->count();
        $countPayments = (clone $query)->payments()->count();

        return [
            'total_receipts' => $totalReceipts,
            'total_payments' => $totalPayments,
            'net_flow' => $totalReceipts - $totalPayments,
            'count_receipts' => $countReceipts,
            'count_payments' => $countPayments,
            'total_transactions' => $countReceipts + $countPayments,
        ];
    }
}
