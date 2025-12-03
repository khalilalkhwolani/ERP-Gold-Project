<?php

namespace App\Services\Accounting;

use App\Models\GLEntry;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Config;

class GLEntryService
{
    public function createInventoryOpeningEntry(
        int $itemId,
        float $netWeight,
        int $creditAccountId,
        float $costPrice
    ): ?GLEntry {
        $inventoryAccount = (int) config('gold_accounts.inventory_new_gold');

        if ($inventoryAccount <= 0) {
            return null;
        }

        if ($creditAccountId <= 0) {
            $creditAccountId = (int) config('gold_accounts.default_cashbox_yer');
        }

        if ($creditAccountId <= 0) {
            return null;
        }

        $amount = round($costPrice, 2);
        if ($amount <= 0) {
            return null;
        }

        $entry = GLEntry::create([
            'entry_no' => GLEntry::generateEntryNumber('inventory'),
            'entry_date' => now(),
            'description' => 'إضافة قطعة مخزون',
            'currency_id' => (int) config('gold_accounts.default_currency_id', 1),
            'created_by' => Auth::id() ?? 1,
            'source_type' => 'inventory_manual_add',
            'source_id' => $itemId,
        ]);

        $entry->addLine(
            accountId: $inventoryAccount,
            debit: $amount,
            credit: 0,
            memo: 'مخزون الذهب الجديد'
        );

        $entry->addLine(
            accountId: $creditAccountId,
            debit: 0,
            credit: $amount,
            memo: 'الحساب الممول'
        );

        $entry->post();

        return $entry;
    }

    public function removeInventoryOpeningEntry(int $itemId): bool
    {
        $entry = GLEntry::where('source_type', 'inventory_manual_add')
            ->where('source_id', $itemId)
            ->lockForUpdate()
            ->first();

        if (!$entry) {
            return false;
        }

        if ($entry->status === 'posted') {
            $entry->unpost();
        }

        $entry->lines()->delete();
        $entry->delete();

        return true;
    }
}
