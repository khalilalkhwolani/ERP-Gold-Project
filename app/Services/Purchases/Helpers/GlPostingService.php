<?php

namespace App\Services\Accounting;

use App\Models\GlEntry;
use App\Models\GlEntryLine;
use App\Models\Transaction;
use App\Models\Payment;
use Schema;
use App\Services\Purchases\Helpers\NumberingHelper;
use Illuminate\Support\Facades\DB;

class GlPostingService
{
    protected NumberingHelper $numberingHelper;

    public function __construct(NumberingHelper $numberingHelper)
    {
        $this->numberingHelper = $numberingHelper;
    }

    public function postPurchaseGl(Transaction $trx, float $paid, string $type, ?int $fromAccountId, int $userId): void
    {
        $entry = new GlEntry();
        $entry->entry_no = $this->numberingHelper->generateGLNumber();
        $entry->entry_date = now()->toDateString();
        $entry->description = $type === 'Purchase' ? 'شراء ذهب جديد' : 'شراء ذهب كسر';
        $entry->currency_id = $trx->CurrencyID;
        $entry->status = 'posted';
        $entry->posted_at = now();
        $entry->created_by = $userId;
        $entry->source_type = 'purchase';
        $entry->source_id = $trx->TransactionID;
        $entry->total_debit = $trx->TotalAmount;
        $entry->total_credit = $trx->TotalAmount;
        $entry->save();

        $lineNo = 1;

        $inventoryAccount = $type === 'Purchase'
            ? (int) config('gold_accounts.inventory_new_gold')
            : (int) config('gold_accounts.inventory_scrap_gold');

        // Dr Inventory total
        GlEntryLine::create([
            'entry_id' => $entry->id,
            'account_id' => $inventoryAccount,
            'line_no' => $lineNo++,
            'debit' => $trx->TotalAmount,
            'credit' => 0,
            'memo' => 'قيد شراء',
        ]);

        // Cr Cash (paid portion)
        if ($paid > 0) {
            $cashAccount = (int) ($fromAccountId ?? config('gold_accounts.default_cashbox_yer'));
            GlEntryLine::create([
                'entry_id' => $entry->id,
                'account_id' => $cashAccount,
                'line_no' => $lineNo++,
                'debit' => 0,
                'credit' => $paid,
                'memo' => 'دفعة نقدية',
            ]);
        }

        // Cr Payable/Receivable (remaining)
        $remaining = max(0, (float) $trx->TotalAmount - (float) $paid);
        if ($remaining > 0) {
            GlEntryLine::create([
                'entry_id' => $entry->id,
                'account_id' => (int) $trx->AccountID,
                'line_no' => $lineNo++,
                'debit' => 0,
                'credit' => $remaining,
                'memo' => $type === 'Purchase' ? 'ذمم موردين' : 'ذمم عملاء (كسر)',
            ]);
        }
    }

    public function postAdditionalPaymentGL(Transaction $trx, Payment $payment, int $userId): void
    {
        $entry = new GlEntry();
        $entry->entry_no = $this->numberingHelper->generateGLNumber();
        $entry->entry_date = now()->toDateString();
        $entry->description = 'دفعة على فاتورة شراء';
        $entry->currency_id = $trx->CurrencyID;
        $entry->status = 'posted';
        $entry->posted_at = now();
        $entry->created_by = $userId;
        $entry->source_type = 'purchase_payment';
        $entry->source_id = $payment->PaymentID;
        $entry->total_debit = $payment->Amount;
        $entry->total_credit = $payment->Amount;
        $entry->save();

        $lineNo = 1;

        // Dr Supplier (reduces payable)
        GlEntryLine::create([
            'entry_id' => $entry->id,
            'account_id' => (int) $trx->AccountID,
            'line_no' => $lineNo++,
            'debit' => (float) $payment->Amount,
            'credit' => 0,
            'memo' => 'تسوية ذمم موردين',
        ]);

        // Cr Cash/Bank
        GlEntryLine::create([
            'entry_id' => $entry->id,
            'account_id' => (int) $payment->FromAccountID,
            'line_no' => $lineNo++,
            'debit' => 0,
            'credit' => (float) $payment->Amount,
            'memo' => 'صرف نقدي/بنكي',
        ]);
    }

    public function postReversalGLForPurchase(Transaction $trx, int $userId): void
    {
        $entry = new GlEntry();
        $entry->entry_no = $this->numberingHelper->generateGLNumber();
        $entry->entry_date = now()->toDateString();
        $entry->description = 'عكس قيد ' . ($trx->TransactionType === 'Purchase' ? 'شراء ذهب جديد' : 'شراء ذهب كسر');
        $entry->currency_id = $trx->CurrencyID;
        $entry->status = 'posted';
        $entry->posted_at = now();
        $entry->created_by = $userId;
        $entry->source_type = 'purchase_reversal';
        $entry->source_id = $trx->TransactionID;
        $entry->total_debit = $trx->TotalAmount;
        $entry->total_credit = $trx->TotalAmount;
        $entry->save();

        $lineNo = 1;

        $inventoryAccount = $trx->TransactionType === 'Purchase'
            ? (int) config('gold_accounts.inventory_new_gold')
            : (int) config('gold_accounts.inventory_scrap_gold');

        // Cr Inventory (reverse the original debit)
        GlEntryLine::create([
            'entry_id' => $entry->id,
            'account_id' => $inventoryAccount,
            'line_no' => $lineNo++,
            'debit' => 0,
            'credit' => $trx->TotalAmount,
            'memo' => 'عكس قيد شراء',
        ]);

        // Dr Payable/Receivable (reverse the original credit)
        GlEntryLine::create([
            'entry_id' => $entry->id,
            'account_id' => (int) $trx->AccountID,
            'line_no' => $lineNo++,
            'debit' => $trx->TotalAmount,
            'credit' => 0,
            'memo' => 'عكس ذمم موردين',
        ]);
    }

    public function deleteRelatedGlEntries(int $transactionId, array $paymentIds): void
    {
        $sourceIds = [$transactionId];
        $sourceTypes = ['purchase', 'purchase_reversal'];

        if (!empty($paymentIds)) {
            $sourceIds = array_merge($sourceIds, $paymentIds);
            $sourceTypes[] = 'purchase_payment';
        }

        if (Schema::hasTable('gl_entries') && Schema::hasTable('gl_entry_lines')) {
            $entryIds = DB::table('gl_entries')
                ->whereIn('source_type', $sourceTypes)
                ->whereIn('source_id', $sourceIds)
                ->pluck('id');

            if ($entryIds->isNotEmpty()) {
                DB::table('gl_entry_lines')->whereIn('entry_id', $entryIds)->delete();
                DB::table('gl_entries')->whereIn('id', $entryIds)->delete();
            }
        }
    }
}