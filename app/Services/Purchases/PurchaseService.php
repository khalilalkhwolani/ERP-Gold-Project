<?php

namespace App\Services\Purchases;

use App\Models\Transaction;
use App\Models\TransactionDetail;
use App\Models\Payment;
use App\Models\AuditLog;
use App\Models\Account;
use App\Models\InventoryItem;
use App\Models\Category;
use App\Models\Product;
use App\Models\GoldPrice;
use App\Models\Warehouse;
use App\Services\Accounting\AccountBalanceService;
use App\Services\Accounting\GlPostingService;
use App\Services\Purchases\Helpers\InventoryHelper;
use App\Services\Purchases\Helpers\AccountHelper;
use App\Services\Purchases\Helpers\NumberingHelper;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Schema;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Log;
use InvalidArgumentException;
/**
 * Class PurchaseService
 *
 * خدمة معالجة عمليات الشراء (الذهب الجديد والكسر).
 * تم إعادة هيكلة الكلاس ليتوافق مع مبدأ المسؤولية الواحدة (SRP)
 * وتم فصل منطق الحسابات والمخزون والترقيم إلى خدمات مساعدة.
 */
class PurchaseService
{
    protected AccountBalanceService $balanceService;
    protected GlPostingService $glService;
    protected InventoryHelper $inventoryHelper;
    protected AccountHelper $accountHelper;
    protected NumberingHelper $numberingHelper;

    public function __construct(
        AccountBalanceService $balanceService,
        GlPostingService $glService,
        InventoryHelper $inventoryHelper,
        AccountHelper $accountHelper,
        NumberingHelper $numberingHelper
    ) {
        $this->balanceService = $balanceService;
        $this->glService = $glService;
        $this->inventoryHelper = $inventoryHelper;
        $this->accountHelper = $accountHelper;
        $this->numberingHelper = $numberingHelper;
    }

    /**
     * إنشاء فاتورة شراء جديدة (ذهب جديد أو كسر).
     *
     * @param array $data بيانات الفاتورة
     * @param int $userId معرف المستخدم المنشئ
     * @return object
     * @throws \Throwable
     */
    public function createInvoice(array $data, int $userId): object
    {
        return DB::transaction(function () use ($data, $userId) {
            $currencyId = (int) ($data['currency_id'] ?? config('gold_accounts.default_currency_id'));
            $trxType = $data['type']; // Purchase | ScrapPurchase
            $warehouseId = (int) ($data['warehouse_id'] ?? 0);

            // 1) إنشاء المعاملة
            $trx = $this->createTransactionHeader($data, $currencyId, $userId);

            // 2) معالجة التفاصيل والمخزون وحساب الإجمالي
            $total = $this->processTransactionDetails($trx, $data, $warehouseId);

            // 3) تحديث إجمالي المعاملة
            $otherExpenses = (float) ($data['other_expenses'] ?? 0);
            $grandTotal = round($total + $otherExpenses, 2);
            $trx->TotalAmount = $grandTotal;
            $trx->save();

            // 4) معالجة الدفعة الاختيارية
            $payment = $this->processOptionalPayment($trx, $data, $grandTotal, $currencyId, $userId);
            $paid = $payment->Amount ?? 0.0;

            // 5) قيود اليومية
            $this->glService->postPurchaseGl(
                $trx,
                $paid,
                $trxType,
                $payment->FromAccountID ?? null,
                $userId
            );

            // 6) تحديث أرصدة الحسابات
            $this->updateAccountBalances($trx, $grandTotal, $paid, $payment->FromAccountID ?? null);

            // 7) سجل تدقيق
            $this->logAudit($trx, $currencyId, $userId);

            return (object) ['transaction' => $trx];
        });
    }

    /**
     * إنشاء رأس المعاملة (Transaction Header).
     */
    protected function createTransactionHeader(array $data, int $currencyId, int $userId): Transaction
    {
        $trx = new Transaction();
        $trx->TransactionNumber = $this->numberingHelper->generateTransactionNumber();
        $trx->TransactionType   = $data['type'];
        $trx->AccountID         = $this->accountHelper->resolveAccountId($data);
        $trx->CurrencyID        = $currencyId;
        $trx->TotalAmount       = 0; // سيُحسب لاحقًا
        $trx->Notes             = $data['notes'] ?? null;
        $trx->UserID            = $userId;
        $trx->save();

        return $trx;
    }

    /**
     * معالجة بنود الفاتورة (التفاصيل والمخزون).
     */
    protected function processTransactionDetails(Transaction $trx, array $data, int $warehouseId): float
    {
        $total = 0.0;
        $trxType = $trx->TransactionType;

        foreach ($data['items'] as $line) {
            $lineTotal = 0.0;
            $itemId = null;
            $weight = 0.0;
            $gPrice = 0.0;

            if ($trxType === 'Purchase') {
                // شراء ذهب جديد
                $result = $this->inventoryHelper->processNewGoldItem($line, $warehouseId);
                $itemId = $result['item_id'];
                $lineTotal = $result['line_total'];
                $weight = $result['net_weight'];
                $gPrice = $result['purchase_price_per_gram'];
                $labor = $result['labor_cost'];
                $stone = $result['stone_price'];
            } elseif ($trxType === 'ScrapPurchase') {
                // شراء ذهب كسر
                $result = $this->inventoryHelper->processScrapGoldItem($line, $warehouseId, $data, $trx->TransactionID);
                $itemId = $result['item_id'];
                $lineTotal = $result['line_total'];
                $weight = $result['weight'];
                $gPrice = $result['buy_price_per_gram'];
                $labor = 0;
                $stone = 0;
            }

            // إنشاء تفاصيل الفاتورة
            $det = new TransactionDetail();
            $det->TransactionID     = $trx->TransactionID;
            $det->ItemID            = $itemId;
            $det->Quantity          = 1;
            $det->Weight            = $weight;
            $det->GoldPricePerGram  = $gPrice;
            $det->LaborCost         = $labor ?? 0;
            $det->StonePrice        = $stone ?? 0;
            $det->LineTotal         = $lineTotal;
            $det->save();

            $total += $lineTotal;
        }

        return $total;
    }

    /**
     * معالجة الدفعة الاختيارية المرفقة مع الفاتورة.
     */
    protected function processOptionalPayment(Transaction $trx, array $data, float $grandTotal, int $currencyId, int $userId): ?Payment
    {
        $paymentData = $data['payment'] ?? null;

        if (!is_array($paymentData)) {
            return null;
        }

        $amount = $paymentData['force_full_payment'] ?? false
            ? $grandTotal
            : (float) ($paymentData['amount'] ?? 0);

        if ($amount <= 0) {
            return null;
        }

        $payment = new Payment();
        $payment->PaymentNumber = $this->numberingHelper->generatePaymentNumber();
        $payment->TransactionID = $trx->TransactionID;
        $payment->FromAccountID = (int) ($paymentData['from_account_id'] ?? config('gold_accounts.default_cashbox_yer'));
        $payment->ToAccountID   = $trx->AccountID; // مورد
        $payment->Amount        = $amount;
        $payment->CurrencyID    = $currencyId;
        $payment->Description   = $paymentData['notes'] ?? 'دفعة فاتورة شراء';
        $payment->UserID        = $userId;
        $payment->PaymentDate   = now();
        $payment->save();

        return $payment;
    }

    /**
     * تحديث أرصدة الحسابات بعد إنشاء الفاتورة.
     */
    protected function updateAccountBalances(Transaction $trx, float $grandTotal, float $paid, ?int $cashAccountId): void
    {
        try {
            $currencyId = $trx->CurrencyID;
            $trxType = $trx->TransactionType;

            // 1. زيادة رصيد المخزون
            $inventoryAccountId = (int) ($trxType === 'Purchase'
                ? config('gold_accounts.inventory_new_gold')
                : config('gold_accounts.inventory_scrap_gold'));
            $this->balanceService->adjust($inventoryAccountId, $currencyId, $grandTotal);

            // 2. معالجة الدفعة النقدية
            if ($paid > 0 && $cashAccountId) {
                // تقليل رصيد النقدية
                $this->balanceService->adjust($cashAccountId, $currencyId, -$paid);
            }

            // 3. زيادة دين المورد بالمبلغ المتبقي
            $remaining = $grandTotal - $paid;
            if ($remaining > 0) {
                $this->balanceService->adjust($trx->AccountID, $currencyId, $remaining);
            }

            Log::info("تم تحديث أرصدة المشتريات", [
                'transaction_id' => $trx->TransactionID,
                'inventory_increase' => $grandTotal,
                'cash_decrease' => $paid,
                'supplier_payable_increase' => $remaining
            ]);

        } catch (\Throwable $e) {
            Log::warning('فشل تحديث أرصدة المشتريات', [
                'transaction_id' => $trx->TransactionID,
                'error' => $e->getMessage()
            ]);
        }
    }

    /**
     * تسجيل سجل التدقيق.
     */
    protected function logAudit(Transaction $trx, int $currencyId, int $userId): void
    {
        AuditLog::create([
            'action'    => 'created',
            'model'     => 'transaction',
            'model_id'  => $trx->TransactionID,
            'user_id'   => $userId,
            'meta'      => json_encode([
                'type'        => $trx->TransactionType,
                'amount'      => $trx->TotalAmount,
                'currency_id' => (string) $currencyId,
            ], JSON_UNESCAPED_UNICODE),
            'created_at' => now(),
        ]);
    }

    /**
     * إضافة دفعة لاحقة لفاتورة شراء.
     *
     * @param int $id معرف المعاملة
     * @param array $data بيانات الدفعة
     * @param int $userId معرف المستخدم
     * @return void
     */
    public function addPayment(int $id, array $data, int $userId): void
    {
        DB::transaction(function () use ($id, $data, $userId) {
            $trx = Transaction::findOrFail($id);
            $amount = (float) $data['amount'];

            if ($amount <= 0) {
                throw new InvalidArgumentException('مبلغ الدفعة يجب أن يكون أكبر من الصفر.');
            }

            $payment = new Payment();
            $payment->PaymentNumber = $this->numberingHelper->generatePaymentNumber();
            $payment->TransactionID = $trx->TransactionID;
            $payment->FromAccountID = (int) $data['from_account_id'];
            $payment->ToAccountID = $trx->AccountID;
            $payment->Amount = $amount;
            $payment->CurrencyID = $trx->CurrencyID;
            $payment->Description = $data['notes'] ?? 'دفعة على فاتورة شراء';
            $payment->UserID = $userId;
            $payment->PaymentDate = now();
            $payment->save();

            // تحديث الأرصدة
            $this->balanceService->adjust($payment->FromAccountID, $trx->CurrencyID, -$amount); // نقص النقدية
            $this->balanceService->adjust($trx->AccountID, $trx->CurrencyID, -$amount); // نقص دين المورد

            // قيد اليومية
            $this->glService->postAdditionalPaymentGL($trx, $payment, $userId);

            AuditLog::create([
                'action' => 'payment_added',
                'model' => 'transaction',
                'model_id' => $trx->TransactionID,
                'user_id' => $userId,
                'meta' => json_encode(['payment_id' => $payment->PaymentID, 'amount' => $payment->Amount], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * حذف فاتورة شراء.
     *
     * @param int $id معرف المعاملة
     * @param int $userId معرف المستخدم
     * @return void
     * @throws \Throwable
     */
    public function deleteInvoice(int $id, int $userId): void
    {
        DB::transaction(function () use ($id, $userId) {
            $trx = Transaction::with(['details', 'details.inventoryItem'])->findOrFail($id);
            $trxType = $trx->TransactionType;

            // 1) جلب الدفعات قبل الحذف
            $payments = Payment::where('TransactionID', $id)->get();
            $paymentIds = $payments->pluck('PaymentID')->toArray();
            $totalPaid = $payments->sum('Amount');

            // 2) حذف الدفعات وتفاصيل المعاملة
            Payment::where('TransactionID', $id)->delete();
            TransactionDetail::where('TransactionID', $id)->delete();

            // 3) حذف أو وضع علامة "محذوف" على بنود المخزون
            foreach ($trx->details as $detail) {
                $item = $detail->inventoryItem;
                if ($item) {
                    if (Schema::hasColumn('inventory_items', 'Status')) {
                        $item->update(['Status' => 'Deleted']);
                    } else {
                        $item->delete();
                    }
                }
            }

            // 4) عكس قيود اليومية
            $this->glService->postReversalGLForPurchase($trx, $userId);
            $this->glService->deleteRelatedGlEntries($id, $paymentIds);

            // 5) عكس تحديث أرصدة الحسابات
            $this->reverseAccountBalances($trx, $payments, $totalPaid);

            // 6) حذف المعاملة نفسها
            $trx->delete();

            // 7) سجل تدقيق
            AuditLog::create([
                'action' => 'deleted',
                'model' => 'transaction',
                'model_id' => $id,
                'user_id' => $userId,
                'meta' => json_encode([
                    'type' => $trxType,
                    'amount' => $trx->TotalAmount,
                    'transaction_number' => $trx->TransactionNumber,
                ], JSON_UNESCAPED_UNICODE),
                'created_at' => now(),
            ]);
        });
    }

    /**
     * عكس تحديث أرصدة الحسابات عند حذف الفاتورة.
     */
    protected function reverseAccountBalances(Transaction $trx, $payments, float $totalPaid): void
    {
        try {
            $currencyId = $trx->CurrencyID;
            $trxType = $trx->TransactionType;

            // 1. تقليل رصيد المخزون (عكس الزيادة)
            $inventoryAccountId = (int) ($trxType === 'Purchase'
                ? config('gold_accounts.inventory_new_gold')
                : config('gold_accounts.inventory_scrap_gold'));
            $this->balanceService->adjust($inventoryAccountId, $currencyId, -$trx->TotalAmount);

            // 2. عكس معالجة الدفعات النقدية (زيادة رصيد النقدية)
            foreach ($payments as $payment) {
                $cashAccountId = (int) $payment->FromAccountID;
                $paymentAmount = (float) $payment->Amount;
                $this->balanceService->adjust($cashAccountId, $currencyId, $paymentAmount);
            }

            // 3. تقليل دين المورد بالمبلغ المتبقي (عكس الزيادة)
            $remaining = $trx->TotalAmount - $totalPaid;
            if ($remaining > 0) {
                $this->balanceService->adjust($trx->AccountID, $currencyId, -$remaining);
            }

            Log::info("تم عكس أرصدة المشتريات المحذوفة", [
                'transaction_id' => $trx->TransactionID,
                'inventory_decrease' => $trx->TotalAmount,
                'cash_increase' => $totalPaid,
                'supplier_payable_decrease' => $remaining
            ]);

        } catch (\Throwable $e) {
            Log::warning('فشل عكس أرصدة المشتريات المحذوفة', [
                'transaction_id' => $trx->TransactionID,
                'error' => $e->getMessage()
            ]);
        }
    }

    // =========================================================================
    // الدوال المساعدة المتبقية (Lookups, Status, etc.)
    // =========================================================================

    public function ensureEditable(int $transactionId): void
    {
        $hasPayments = Payment::where('TransactionID', $transactionId)->exists();
        abort_if($hasPayments, 422, 'لا يمكن تعديل فاتورة عليها دفعات؛ ألغِ الدفعات أولاً.');
    }

    public function ensureDeletable(int $transactionId): void
    {
        Transaction::findOrFail($transactionId);
    }

    public function updateInvoice(int $id, array $data, int $userId): void
    {
        // Placeholder: implement like create but with diffing lines and adjusting inventory
        abort(501, 'تعديل فاتورة الشراء سيتم إضافته لاحقاً.');
    }

    public function getCreateViewModel(): array
    {
        return [
            'suppliers' => $this->accountHelper->lookupAccounts(null, 'supplier'),
            'warehouses' => $this->inventoryHelper->lookupWarehouses(),
            'currencies' => $this->inventoryHelper->lookupCurrencies(),
            'products' => $this->inventoryHelper->lookupProducts(null)->toArray(),
            'purities' => $this->inventoryHelper->lookupPurities(),
            'scrapProductTypes' => $this->inventoryHelper->lookupScrapProductTypes(),
            'cashAccounts' => $this->accountHelper->getCashAccounts(),
            'nextInvoiceNumber' => $this->numberingHelper->generateTransactionNumber(),
        ];
    }

    public function lookupGoldPrice($purityId, $categoryId = null, $type = 'purchase')
    {
        return $this->inventoryHelper->lookupGoldPrice($purityId, $categoryId, $type);
    }

    public function getBuyPriceForPurity(int $purityId): float
    {
        return $this->inventoryHelper->getBuyPriceForPurity($purityId);
    }

    public function lookupPurities()
    {
        return $this->inventoryHelper->lookupPurities();
    }

    public function lookupWarehouses()
    {
        return $this->inventoryHelper->lookupWarehouses();
    }

    public function lookupCurrencies()
    {
        return $this->inventoryHelper->lookupCurrencies();
    }

    public function lookupCashOrBankAccounts()
    {
        return $this->accountHelper->lookupCashOrBankAccounts();
    }

    public function lookupAccounts(?string $q, ?string $type)
    {
        return $this->accountHelper->lookupAccounts($q, $type);
    }

    public function lookupProducts(?string $q)
    {
        return $this->inventoryHelper->lookupProducts($q);
    }

    public function search(array $filters)
    {
        $q = Transaction::query()
            ->with(['user', 'account', 'details.inventoryItem.product'])
            ->whereIn('TransactionType', ['Purchase', 'ScrapPurchase']);

        // تطبيق الفلاتر
        $q = $this->applySearchFilters($q, $filters);

        // النتيجة مع ترقيم الصفحات
        $transactions = $q->orderByDesc('TransactionID')->paginate(20);

        // === تجميع المدفوعات لكل فاتورة بضربة واحدة ===
        $txIds = $transactions->getCollection()->pluck('TransactionID');
        $paidByTx = $this->getPaidAmountsForTransactions($txIds);

        // دمج المبالغ المحسوبة داخل العناصر الراجعة
        $transactions->getCollection()->transform(function ($t) use ($paidByTx) {
            return $this->transformTransactionForSearch($t, $paidByTx);
        });

        // حساب الإحصائيات
        $stats = $this->calculatePurchaseStats($filters);

        return [
            'data' => $transactions->items(),
            'pagination' => [
                'current_page' => $transactions->currentPage(),
                'last_page' => $transactions->lastPage(),
                'per_page' => $transactions->perPage(),
                'total' => $transactions->total(),
            ],
            'stats' => $stats
        ];
    }

    /**
     * تطبيق فلاتر البحث على استعلام المعاملات.
     */
    protected function applySearchFilters($query, array $filters)
    {
        if (!empty($filters['term'])) {
            $term = $filters['term'];
            $query->where(function ($s) use ($term) {
                $s->where('TransactionNumber', 'like', "%{$term}%")
                    ->orWhere('Notes', 'like', "%{$term}%")
                    ->orWhereHas('account', function ($a) use ($term) {
                        $a->where('AccountName', 'like', "%{$term}%");
                    });
            });
        }

        if (!empty($filters['from']))
            $query->whereDate('TransactionDate', '>=', $filters['from']);
        if (!empty($filters['to']))
            $query->whereDate('TransactionDate', '<=', $filters['to']);
        if (!empty($filters['type']))
            $query->where('TransactionType', $filters['type']);
        if (!empty($filters['user_id']))
            $query->where('UserID', $filters['user_id']);

        return $query;
    }

    /**
     * جلب إجمالي المدفوعات لمجموعة من المعاملات.
     */
    protected function getPaidAmountsForTransactions($txIds)
    {
        return DB::table('payments')
            ->select('TransactionID', DB::raw('SUM(Amount) AS paid_amount'))
            ->whereIn('TransactionID', $txIds)
            ->groupBy('TransactionID')
            ->pluck('paid_amount', 'TransactionID');
    }

    /**
     * تحويل بيانات المعاملة لعرضها في نتائج البحث.
     */
    protected function transformTransactionForSearch($t, $paidByTx)
    {
        $total = (float) ($t->TotalAmount ?? 0);
        $paid = (float) ($paidByTx[$t->TransactionID] ?? 0);
        $remain = max(0, $total - $paid);

        $t->paid_amount = $paid;
        $t->remaining_amount = $remain;
        $t->payment_status = $this->getPaymentStatus($total, $paid);

        $productNames = [];
        $totalWeight = 0;

        if ($t->details && $t->details->count() > 0) {
            foreach ($t->details as $detail) {
                if ($detail->inventoryItem && $detail->inventoryItem->product) {
                    $productNames[] = $detail->inventoryItem->product->ProductName;
                }
                $totalWeight += (float) ($detail->Weight ?? 0);
            }
        }

        $t->CategoryName = !empty($productNames) ? implode(', ', array_unique($productNames)) : 'غير محدد';
        $t->TotalWeight = $totalWeight;

        return $t;
    }

    /**
     * حساب إحصائيات المشتريات.
     */
    private function calculatePurchaseStats(array $filters): array
    {
        $q = Transaction::query()
            ->whereIn('TransactionType', ['Purchase', 'ScrapPurchase']);

        // تطبيق نفس الفلاتر
        $q = $this->applySearchFilters($q, $filters);

        // جلب جميع الفواتير مع المدفوعات
        $transactions = $q->get(['TransactionID', 'TotalAmount']);
        $txIds = $transactions->pluck('TransactionID');

        // حساب المدفوعات
        $paidByTx = $this->getPaidAmountsForTransactions($txIds);

        // تصنيف الفواتير حسب حالة الدفع
        $total = 0;
        $paid = 0;
        $partial = 0;
        $due = 0;

        foreach ($transactions as $t) {
            $totalAmount = (float) ($t->TotalAmount ?? 0);
            $paidAmount = (float) ($paidByTx[$t->TransactionID] ?? 0);
            $status = $this->getPaymentStatus($totalAmount, $paidAmount);

            $total++;

            switch ($status) {
                case 'مدفوعة':
                    $paid++;
                    break;
                case 'جزئية':
                    $partial++;
                    break;
                case 'آجلة':
                    $due++;
                    break;
            }
        }

        return [
            'total' => $total,
            'paid' => $paid,
            'partial' => $partial,
            'due' => $due
        ];
    }

    /**
     * تحديد حالة الدفع.
     */
    private function getPaymentStatus(float $totalAmount, float $paidAmount): string
    {
        if ($paidAmount == 0) {
            return 'آجلة';
        } elseif ($paidAmount >= $totalAmount) {
            return 'مدفوعة';
        } else {
            return 'جزئية';
        }
    }
}

