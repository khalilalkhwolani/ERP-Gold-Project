<?php

namespace App\Http\Controllers\Payments;

use App\Http\Controllers\Controller;
use App\Models\Account;
use App\Models\AccountBalance;
use App\Models\Currency;
use App\Models\Payment;
use App\Models\GlEntry;
use App\Models\GlEntryLine;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\View\View;

class PaymentController extends Controller
{
    public function index(): View
    {
        // جلب الإحصائيات
        $statistics = $this->getPaymentStatistics();

        // جلب السندات من gl_entries (النظام المحاسبي)
        // فقط القيود التي تحتوي على حسابات نقدية وتمثل سندات فعلية
        $glEntries = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->leftJoin('users as u', 'ge.created_by', '=', 'u.UserID')
            ->select([
                'ge.id as PaymentID',
                'ge.entry_no as PaymentNumber',
                'ge.entry_date as PaymentDate',
                'ge.description as Description',
                'ge.source_type',
                'gel.debit',
                'gel.credit',
                'gel.memo',
                'acc.AccountName as AccountName',
                'acc.AccountType',
                'u.FullName as UserName',
                'ge.created_at',
                DB::raw("'gl_entry' as source_table"),
                DB::raw('NULL as TransactionID')
            ])
            ->where(function($query) {
                // فقط القيود التي تحتوي على حسابات نقدية (صناديق/بنوك)
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where(function($query) {
                // فقط القيود التي لها مبلغ (مدين أو دائن)
                $query->where('gel.debit', '>', 0)
                      ->orWhere('gel.credit', '>', 0);
            })
            ->where(function($query) {
                // فقط السندات الفعلية (ليس قيود المبيعات/المشتريات العادية)
                $query->where('ge.source_type', 'receipt_voucher')
                      ->orWhere('ge.source_type', 'payment_voucher')
                      ->orWhere('ge.source_type', 'manual_entry')
                      ->orWhereNull('ge.source_type');
            });

        // جلب مدفوعات الفواتير من جدول payments
        $invoicePayments = DB::table('payments as p')
            ->leftJoin('transactions as t', 'p.TransactionID', '=', 't.TransactionID')
            ->leftJoin('accounts as acc', 't.AccountID', '=', 'acc.AccountID')
            ->leftJoin('users as u', 'p.UserID', '=', 'u.UserID')
            ->select([
                'p.PaymentID',
                'p.PaymentNumber',
                'p.PaymentDate',
                'p.Description',
                DB::raw("'invoice_payment' as source_type"),
                DB::raw('0 as debit'),
                'p.Amount as credit',
                'p.Description as memo',
                DB::raw("COALESCE(acc.AccountName, 'غير محدد') as AccountName"),
                DB::raw("COALESCE(acc.AccountType, 'Unknown') as AccountType"),
                'u.FullName as UserName',
                DB::raw('NOW() as created_at'), // استخدام NOW() بدلاً من العمود المفقود
                DB::raw("'payment' as source_table"),
                'p.TransactionID'
            ])
            ->whereNotNull('p.Amount')
            ->where('p.Amount', '>', 0);

        // دمج النتائج وترتيبها
        $payments = $glEntries
            ->union($invoicePayments)
            ->orderByDesc('PaymentDate')
            ->orderByDesc('PaymentID')
            ->paginate(15);

        // تحويل البيانات إلى تنسيق مناسب للعرض
        $payments->getCollection()->transform(function ($item) {
            $item->Amount = max($item->debit, $item->credit);

            // تحديد نوع السند بناءً على source_type أو AccountType
            if (isset($item->source_type)) {
                if ($item->source_type === 'receipt_voucher') {
                    $item->type_label = 'سند قبض';
                    $item->type_icon = 'fa-arrow-down text-success';
                    $item->type_key = 'receipt';
                } elseif ($item->source_type === 'payment_voucher') {
                    $item->type_label = 'سند صرف';
                    $item->type_icon = 'fa-arrow-up text-danger';
                    $item->type_key = 'payment';
                } else {
                    $item->type_label = $item->debit > 0 ? 'سند قبض' : 'سند صرف';
                    $item->type_icon = $item->debit > 0 ? 'fa-arrow-down text-success' : 'fa-arrow-up text-danger';
                    $item->type_key = $item->debit > 0 ? 'receipt' : 'payment';
                }
            } else {
                $item->type_label = $item->debit > 0 ? 'سند قبض' : 'سند صرف';
                $item->type_icon = $item->debit > 0 ? 'fa-arrow-down text-success' : 'fa-arrow-up text-danger';
                $item->type_key = $item->debit > 0 ? 'receipt' : 'payment';
            }

            $item->fromAccount = (object)['AccountName' => $item->debit > 0 ? 'عميل/مورد' : $item->AccountName];
            $item->toAccount = (object)['AccountName' => $item->debit > 0 ? $item->AccountName : 'عميل/مورد'];
            $item->currency = (object)['CurrencyCode' => 'YER']; // افتراضي
            $item->user = (object)['FullName' => $item->UserName ?? 'غير محدد'];
            return $item;
        });

        // جلب الحسابات النقدية للفلاتر
        $cashAccounts = Account::where('AccountType', 'Cashbox')
            ->where('IsActive', 1)
            ->orderBy('AccountName')
            ->get();

        // جلب العملات
        $currencies = Currency::orderBy('CurrencyName')->get();

        // جلب المستخدمين للفلاتر
        $users = \App\Models\User::orderBy('FullName')->get(['UserID', 'FullName']);

        return view('payments.index', compact('payments', 'statistics', 'cashAccounts', 'currencies', 'users'));
    }

    public function destroy(int $id): RedirectResponse
    {
        // Soft business rule: reverse effects before delete
        $p = Payment::with(['fromAccount','toAccount'])->where('PaymentID', $id)->first();
        if (!$p) return redirect()->route('payments.index')->with('error', 'لم يتم العثور على السند');

        DB::transaction(function () use ($p) {
            // Reverse balances
            $fromId = $p->FromAccountID ?? $p->from_account_id;
            $toId   = $p->ToAccountID   ?? $p->to_account_id;
            $curId  = $p->CurrencyID    ?? $p->currency_id;
            $amt    = (float)($p->Amount ?? $p->amount ?? 0);

            // Reverse via central balance service
            $balSvc = new \App\Services\Accounting\AccountBalanceService();
            $balSvc->adjust((int)$toId, (int)$curId, -(float)$amt);
            $balSvc->adjust((int)$fromId, (int)$curId, +(float)$amt);

            // If linked to transaction, decrease PaidAmount
            $txnId = $p->TransactionID ?? $p->transaction_id;
            if ($txnId && Schema::hasColumn('transactions','PaidAmount')) {
                DB::table('transactions')->where('TransactionID',$txnId)->update([
                    'PaidAmount' => DB::raw('PaidAmount - '.($amt+0)),
                ]);
            }

            // Delete row using query builder to handle legacy keys
            $idCol = Schema::hasColumn('payments','id') ? 'id' : 'PaymentID';
            $val = $p->PaymentID ?? $p->id ?? null;
            if ($val !== null) {
                DB::table('payments')->where($idCol, $val)->delete();
            }
        });

        return redirect()->route('payments.index')->with('success','تم حذف السند وعكس تأثيره بنجاح');
    }

    /**
     * عرض نموذج إنشاء دفعة جديدة
     */
    public function create(): View
    {
        return $this->createCommon('receipt');
    }

    public function createReceipt(): View
    {
        return $this->createCommon('receipt');
    }

    public function createDisbursement(): View
    {
        return $this->createCommon('disbursement');
    }

    public function createTransfer(): View
    {
        return $this->createCommon('transfer');
    }

    private function createCommon(string $type): View
    {
        // Fetch accounts by type for selects, only active
        $cashAndBanks = Account::whereIn('AccountType', ['Cashbox', 'Bank'])->where('is_group', false)->active()->orderBy('AccountName')->get();
        $customers    = Account::where('AccountType', 'Customer')->where('is_group', false)->active()->orderBy('AccountName')->get();
        $suppliers    = Account::where('AccountType', 'Supplier')->where('is_group', false)->active()->orderBy('AccountName')->get();
        $currencies   = Currency::orderBy('CurrencyName')->get();

        // If a transaction is referenced in query, resolve and lock currency in the form
        $linkedTransaction = null;
        $txParam = request('transaction_id');
        if (!empty($txParam)) {
            $typed = (string) $txParam;
            $resolvedId = DB::table('transactions')->where('TransactionID', $typed)->value('TransactionID');
            if (!$resolvedId) {
                $resolvedId = DB::table('transactions')->where('TransactionNumber', $typed)->value('TransactionID');
            }
            if ($resolvedId) {
                $trx = DB::table('transactions')->where('TransactionID', $resolvedId)->first(['TransactionID','CurrencyID']);
                if ($trx) {
                    $cur = DB::table('currencies')->where('CurrencyID', $trx->CurrencyID)->first(['CurrencyID','CurrencyName','CurrencyCode']);
                    $linkedTransaction = [
                        'id' => (int)$trx->TransactionID,
                        'currency_id' => (int)$trx->CurrencyID,
                        'currency_label' => ($cur->CurrencyName ?? $cur->CurrencyCode ?? ('#'.$trx->CurrencyID)),
                    ];
                }
            }
        }

        $openInvoices = $type === 'receipt' ? $this->getOpenInvoices() : collect();

        return view('payments.create', compact('type', 'cashAndBanks', 'customers', 'suppliers', 'currencies', 'linkedTransaction', 'openInvoices'));
    }

    public function store(\App\Http\Requests\PaymentStoreRequest $request): RedirectResponse
    {
        // Validated input via FormRequest
        $data = $request->validated();

        // Business rules depending on type
        if ($data['type'] === 'receipt') {
            // from: Customer, to: Cash/Bank
            $this->ensureAccountTypes($data['from_account_id'], ['Customer']);
            $this->ensureAccountTypes($data['to_account_id'], ['Cashbox', 'Bank']);
        } elseif ($data['type'] === 'disbursement') {
            // from: Cash/Bank, to: Supplier/Employee/Expenses (we have Supplier only now)
            $this->ensureAccountTypes($data['from_account_id'], ['Cashbox', 'Bank']);
            $this->ensureAccountTypes($data['to_account_id'], ['Supplier']);
        } else { // transfer
            // from: Cash/Bank, to: Cash/Bank
            $this->ensureAccountTypes($data['from_account_id'], ['Cashbox', 'Bank']);
            $this->ensureAccountTypes($data['to_account_id'], ['Cashbox', 'Bank']);
        }

        $userId = Auth::id();

        // If user entered an invoice number instead of internal ID, resolve it
        if (!empty($data['transaction_id'])) {
            $typed = (string)$data['transaction_id'];
            $resolvedId = DB::table('transactions')->where('TransactionID', $typed)->value('TransactionID');
            if (!$resolvedId) {
                $resolvedId = DB::table('transactions')->where('TransactionNumber', $typed)->value('TransactionID');
            }
            $data['transaction_id'] = $resolvedId ?: null;
        }

        // Business validation: prevent paying fully-paid invoices and enforce currency match
        if (!empty($data['transaction_id'])) {
            // Fetch base fields, include PaidAmount only if column exists in current schema
            $cols = ['TotalAmount','CurrencyID'];
            $hasPaidCol = Schema::hasColumn('transactions','PaidAmount');
            if ($hasPaidCol) { $cols[] = 'PaidAmount'; }

            $trx = DB::table('transactions')->where('TransactionID', $data['transaction_id'])->first($cols);
            if ($trx) {
                // Enforce currency consistency
                if ((int)$data['currency_id'] !== (int)$trx->CurrencyID) {
                    return back()->withErrors(['currency_id' => 'عملة السند لا تطابق عملة الفاتورة المرتبطة.'])->withInput();
                }

                // Determine already-paid amount (column or derived from payments)
                $paid = 0.0;
                if ($hasPaidCol) {
                    $paid = (float)($trx->PaidAmount ?? 0);
                } else {
                    $txnCol = Schema::hasColumn('payments','transaction_id') ? 'transaction_id' : 'TransactionID';
                    $amtCol = Schema::hasColumn('payments','amount') ? 'amount' : 'Amount';
                    $paid = (float) DB::table('payments')->where($txnCol, $data['transaction_id'])->sum($amtCol);
                }

                $remaining = max(0.0, (float)$trx->TotalAmount - $paid);
                if ($remaining <= 0.00001) {
                    return back()->withErrors(['transaction_id' => 'لا يمكن إضافة دفعة: الفاتورة مدفوعة بالكامل'])->withInput();
                }
                if ((float)$data['amount'] > $remaining + 0.00001) {
                    return back()->withErrors(['amount' => 'المبلغ يتجاوز المتبقي على الفاتورة (' . number_format($remaining,2) . ')'])->withInput();
                }
            }
        }

        // Currency sanity with cash/bank accounts (avoid cross-currency mistakes without FX)
        $acctCol = Schema::hasColumn('account_balances', 'account_id') ? 'account_id' : 'AccountID';
        $currCol = Schema::hasColumn('account_balances', 'currency_id') ? 'currency_id' : 'CurrencyID';

        $fromAcc = Account::where('AccountID', $data['from_account_id'])->first(['AccountID','AccountType']);
        $toAcc   = Account::where('AccountID', $data['to_account_id'])->first(['AccountID','AccountType']);

        $isCashOrBank = fn($t) => in_array($t, ['Cashbox','Bank'], true);
        $fetchCurrencies = function(int $accountId) use ($acctCol, $currCol) {
            return DB::table('account_balances')->where($acctCol, $accountId)->pluck($currCol)->unique()->filter()->values()->all();
        };

        if ($fromAcc && $isCashOrBank($fromAcc->AccountType)) {
            $fromCurrencies = $fetchCurrencies($fromAcc->AccountID);
            if (count($fromCurrencies) === 1 && (int)$fromCurrencies[0] !== (int)$data['currency_id']) {
                return back()->withErrors(['currency_id' => 'العملة المختارة لا تطابق عملة الصندوق/البنك (من).'])->withInput();
            }
        }
        if ($toAcc && $isCashOrBank($toAcc->AccountType)) {
            $toCurrencies = $fetchCurrencies($toAcc->AccountID);
            if (count($toCurrencies) === 1 && (int)$toCurrencies[0] !== (int)$data['currency_id']) {
                return back()->withErrors(['currency_id' => 'العملة المختارة لا تطابق عملة الصندوق/البنك (إلى).'])->withInput();
            }
        }
        if ($data['type'] === 'transfer' && $fromAcc && $toAcc && $isCashOrBank($fromAcc->AccountType) && $isCashOrBank($toAcc->AccountType)) {
            // For transfer ensure both have the selected currency (or at least not uniquely different)
            $fromCurrencies = $fromCurrencies ?? $fetchCurrencies($fromAcc->AccountID);
            $toCurrencies   = $toCurrencies   ?? $fetchCurrencies($toAcc->AccountID);
            $fromHas = in_array((int)$data['currency_id'], array_map('intval', $fromCurrencies), true);
            $toHas   = in_array((int)$data['currency_id'], array_map('intval', $toCurrencies), true);
            if (!$fromHas || !$toHas) {
                return back()->withErrors(['currency_id' => 'لا يمكن التحويل: العملة غير متوفرة في أحد الصندوقين/البنكين.'])->withInput();
            }
        }

        DB::transaction(function () use ($data, $userId) {
            // Detect column names for payments table (legacy vs new)
            $idCol = Schema::hasColumn('payments', 'id') ? 'id' : 'PaymentID';
            $txnCol = Schema::hasColumn('payments', 'transaction_id') ? 'transaction_id' : 'TransactionID';
            $fromCol = Schema::hasColumn('payments', 'from_account_id') ? 'from_account_id' : 'FromAccountID';
            $toCol = Schema::hasColumn('payments', 'to_account_id') ? 'to_account_id' : 'ToAccountID';
            $dateCol = Schema::hasColumn('payments', 'payment_date') ? 'payment_date' : 'PaymentDate';
            $amtCol = Schema::hasColumn('payments', 'amount') ? 'amount' : 'Amount';
            $curCol = Schema::hasColumn('payments', 'currency_id') ? 'currency_id' : 'CurrencyID';
            $descCol = Schema::hasColumn('payments', 'description') ? 'description' : 'Description';
            $userCol = Schema::hasColumn('payments', 'user_id') ? 'user_id' : 'UserID';

            // Determine if a payment number column exists
            $hasSnakeNum = Schema::hasColumn('payments', 'payment_number');
            $hasPascalNum = Schema::hasColumn('payments', 'PaymentNumber');

            // Build insert payload (base fields)
            $payload = [
                $txnCol => $data['transaction_id'] ?? null,
                $fromCol => $data['from_account_id'],
                $toCol => $data['to_account_id'],
                $dateCol => $data['payment_date'],
                $amtCol => $data['amount'],
                $curCol => $data['currency_id'],
                $descCol => $data['description'] ?? null,
                $userCol => $userId,
            ];

            // Conditionally include payment number if the column exists
            if ($hasSnakeNum || $hasPascalNum) {
                $nextSeq = (int) (DB::table('payments')->max($idCol)) + 1;
                $paymentNumber = 'PAY-' . str_pad((string)$nextSeq, 6, '0', STR_PAD_LEFT);
                $payload[$hasSnakeNum ? 'payment_number' : 'PaymentNumber'] = $paymentNumber;
            }

            // Insert payment (use query builder to avoid fillable/name coupling)
            DB::table('payments')->insert($payload);

            // Update balances atomically via central service
            $bal = new \App\Services\Accounting\AccountBalanceService();
            $bal->adjust((int)$data['to_account_id'], (int)$data['currency_id'], (float)$data['amount']);   // credit to
            $bal->adjust((int)$data['from_account_id'], (int)$data['currency_id'], -(float)$data['amount']); // debit from

            // If linked to transaction, bump PaidAmount
            if (!empty($data['transaction_id']) && Schema::hasColumn('transactions', 'PaidAmount')) {
                DB::table('transactions')
                    ->where('TransactionID', $data['transaction_id'])
                    ->update([
                        'PaidAmount' => DB::raw('PaidAmount + ' . ((float)$data['amount'])),
                    ]);
            }
        });

        return redirect()->route('payments.index')->with('success', 'تم حفظ سند الدفع بنجاح');
    }

    private function ensureAccountTypes(int $accountId, array $allowedTypes): void
    {
        $acc = Account::where('AccountID', $accountId)->first();
        abort_if(!$acc, 422, 'الحساب غير موجود');
        abort_if($acc->is_group, 422, 'لا يمكن اختيار مجموعة في العمليات المالية');
        abort_if(!in_array($acc->AccountType, $allowedTypes, true), 422, 'نوع الحساب غير مسموح لهذه العملية');
        // Active status check (legacy/new columns)
        $isActive = (bool)($acc->is_active ?? $acc->IsActive ?? false);
        abort_if(!$isActive, 422, 'الحساب غير فعال');
    }

    private function adjustBalance(int $accountId, int $currencyId, float $delta): void
    {
        // Detect schema columns
        $acctCol = Schema::hasColumn('account_balances', 'account_id') ? 'account_id' : 'AccountID';
        $currCol = Schema::hasColumn('account_balances', 'currency_id') ? 'currency_id' : 'CurrencyID';
        $balCol  = Schema::hasColumn('account_balances', 'current_balance') ? 'current_balance' : 'CurrentBalance';

        // Ensure row exists
        $exists = DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->exists();
        if (!$exists) {
            $payload = [
                $acctCol => $accountId,
                $currCol => $currencyId,
                $balCol => 0,
            ];
            // Only include timestamps if columns exist
            if (Schema::hasColumn('account_balances', 'created_at')) {
                $payload['created_at'] = now();
            }
            if (Schema::hasColumn('account_balances', 'updated_at')) {
                $payload['updated_at'] = now();
            }
            DB::table('account_balances')->insert($payload);
        }

        // Apply delta
        $update = [
            $balCol => DB::raw($balCol . ' + ' . ($delta + 0)),
        ];
        if (Schema::hasColumn('account_balances', 'updated_at')) {
            $update['updated_at'] = now();
        }
        DB::table('account_balances')
            ->where($acctCol, $accountId)
            ->where($currCol, $currencyId)
            ->update($update);
    }

    /**
     * جلب إحصائيات المدفوعات
     *
     * @return array
     */
    private function getPaymentStatistics()
    {
        // إحصائيات من gl_entries (النظام المحاسبي)
        $glPaymentsCount = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->where(function($query) {
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where(function($query) {
                $query->where('gel.debit', '>', 0)
                      ->orWhere('gel.credit', '>', 0);
            })
            ->where(function($query) {
                $query->where('ge.source_type', 'receipt_voucher')
                      ->orWhere('ge.source_type', 'payment_voucher')
                      ->orWhere('ge.source_type', 'manual_entry')
                      ->orWhereNull('ge.source_type');
            })
            ->count();

        $invoicePaymentsCount = DB::table('payments')
            ->whereNotNull('Amount')
            ->where('Amount', '>', 0)
            ->count();

        $totalPayments = $glPaymentsCount + $invoicePaymentsCount;

        // إحصائيات المبالغ من gl_entries
        $receiptAmount = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->where(function($query) {
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where('gel.debit', '>', 0)
            ->sum('gel.debit') ?? 0;

        $paymentAmount = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->where(function($query) {
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where('gel.credit', '>', 0)
            ->sum('gel.credit') ?? 0;

        $invoicePaymentAmount = DB::table('payments')->sum('Amount') ?? 0;

        // عدد سندات القبض والصرف
        $receiptCount = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->where(function($query) {
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where('gel.debit', '>', 0)
            ->count();

        $paymentCount = DB::table('gl_entries as ge')
            ->join('gl_entry_lines as gel', 'ge.id', '=', 'gel.entry_id')
            ->join('accounts as acc', 'gel.account_id', '=', 'acc.AccountID')
            ->where(function($query) {
                $query->where('acc.AccountType', 'Cashbox')
                      ->orWhere('acc.AccountType', 'Bank');
            })
            ->where('gel.credit', '>', 0)
            ->count();

        return [
            'totalPayments' => $totalPayments,
            'salesPayments' => $receiptCount, // سندات القبض
            'purchasePayments' => $paymentCount, // سندات الصرف
            'totalAmount' => $receiptAmount + $paymentAmount + $invoicePaymentAmount,
            'salesAmount' => $receiptAmount, // مبالغ سندات القبض
            'purchaseAmount' => $paymentAmount, // مبالغ سندات الصرف
        ];
    }

    /**
     * API لجلب إحصائيات المدفوعات
     *
     * @return \Illuminate\Http\JsonResponse
     */
    public function getStatisticsApi()
    {
        $statistics = $this->getPaymentStatistics();

        return response()->json([
            'success' => true,
            'statistics' => $statistics
        ]);
    }

    /**
     * عرض نموذج إضافة مدفوعة جديدة لفاتورة محددة
     *
     * @param Request $request
     * @return \Illuminate\View\View
     */
    public function createForInvoice(Request $request)
    {
        // جلب معرف الفاتورة
        $transactionId = $request->get('transaction_id');
        $transaction = null;

        if ($transactionId) {
            $transaction = \App\Models\Transaction::with(['account', 'currency'])
                ->find($transactionId);
        }

        // جلب الحسابات النقدية
        $cashAccounts = Account::where('AccountType', 'Cashbox')
            ->where('IsActive', 1)
            ->get();

        // جلب العملات
        $currencies = Currency::all();

        // جلب الفواتير المفتوحة (التي لها رصيد متبقي)
        $openInvoices = $this->getOpenInvoices();

        return view('payments.create-for-invoice', compact('transaction', 'cashAccounts', 'currencies', 'openInvoices'));
    }

    /**
     * جلب الفواتير المفتوحة (التي لها رصيد متبقي)
     *
     * @return \Illuminate\Support\Collection
     */
    private function getOpenInvoices()
    {
        // استخدام raw SQL للحصول على الفواتير التي لها رصيد متبقي
        $openInvoices = DB::select("
            SELECT
                t.TransactionID,
                t.TransactionNumber,
                t.TransactionType,
                t.TotalAmount,
                t.TransactionDate,
                a.AccountName,
                c.CurrencyName,
                COALESCE(SUM(p.Amount), 0) as PaidAmount,
                (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) as RemainingAmount
            FROM transactions t
            LEFT JOIN payments p ON t.TransactionID = p.TransactionID
            LEFT JOIN accounts a ON t.AccountID = a.AccountID
            LEFT JOIN currencies c ON t.CurrencyID = c.CurrencyID
            WHERE t.TransactionType IN ('Sale', 'Purchase')
            GROUP BY t.TransactionID, t.TransactionNumber, t.TransactionType, t.TotalAmount, t.TransactionDate, a.AccountName, c.CurrencyName
            HAVING (t.TotalAmount - COALESCE(SUM(p.Amount), 0)) > 0
            ORDER BY t.TransactionDate DESC
        ");

        return collect($openInvoices)->map(function($item) {
            $item->TransactionDate = \Carbon\Carbon::parse($item->TransactionDate);
            return $item;
        });
    }

    /**
     * حساب الرصيد المتبقي للفاتورة
     *
     * @param int $transactionId
     * @return float
     */
    public function getRemainingAmount($transactionId)
    {
        $transaction = \App\Models\Transaction::find($transactionId);
        if (!$transaction) {
            return 0;
        }

        $paidAmount = DB::table('payments')->where('TransactionID', $transactionId)->sum('Amount') ?? 0;

        return $transaction->TotalAmount - $paidAmount;
    }

    /**
     * API لجلب الرصيد المتبقي للفاتورة
     *
     * @param Request $request
     * @return \Illuminate\Http\JsonResponse
     */
    public function apiGetRemainingAmount(Request $request)
    {
        $transactionId = $request->get('transaction_id');
        $remainingAmount = $this->getRemainingAmount($transactionId);

        return response()->json([
            'success' => true,
            'remaining_amount' => $remainingAmount
        ]);
    }
}