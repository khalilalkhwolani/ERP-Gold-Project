<?php

namespace App\Services\Purchases\Helpers;

use App\Models\InventoryItem;

class NumberingHelper
{
    public function generateTransactionNumber(): string
    {
        return 'TRX-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function generateGLNumber(): string
    {
        return 'GL-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function generatePaymentNumber(): string
    {
        return 'PMT-' . now()->format('Ymd') . '-' . str_pad((string) random_int(1, 999999), 6, '0', STR_PAD_LEFT);
    }

    public function generateItemCode(): string
    {
        // افتراض أن InventoryItem لديه دالة nextItemCode()
        return InventoryItem::nextItemCode();
    }
}