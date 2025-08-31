<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class TransactionStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Controller group is auth-protected; allow here
        return true;
    }

    public function rules(): array
    {
        return [
            'type'           => 'required|in:Sale,Purchase',
            'AccountID'      => 'required|integer',
            'CurrencyID'     => 'required|integer',
            'TransactionDate'=> 'required|date',
            'Notes'          => 'nullable|string|max:255',

            // Items structure
            'items'                  => 'required|array|min:1',
            'items.*.ProductID'      => 'required|integer',
            'items.*.Quantity'       => 'required|numeric|min:0.0001',
            'items.*.UnitPrice'      => 'required|numeric|min:0',
            'items.*.GoldWeight'     => 'nullable|numeric|min:0',

            // Upfront payment
            'upfront.amount'         => 'nullable|numeric|min:0',
            'upfront.cash_account_id'=> 'nullable|integer',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'نوع العملية',
            'AccountID' => 'الحساب',
            'CurrencyID' => 'العملة',
            'TransactionDate' => 'تاريخ الفاتورة',
            'Notes' => 'ملاحظات',
            'items' => 'الأصناف',
            'items.*.ProductID' => 'المنتج',
            'items.*.Quantity' => 'الكمية',
            'items.*.UnitPrice' => 'سعر الوحدة',
            'items.*.GoldWeight' => 'وزن الذهب',
            'upfront.amount' => 'الدفعة المقدّمة',
            'upfront.cash_account_id' => 'حساب الصندوق/البنك للدفعة المقدّمة',
        ];
    }
}