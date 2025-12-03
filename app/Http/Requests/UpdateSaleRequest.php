<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class UpdateSaleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'customer_id' => 'required|integer|exists:accounts,AccountID',
            'currency_id' => 'required|integer|exists:currencies,CurrencyID',
            'warehouse_id' => 'required|integer|exists:warehouses,id',
            'transaction_date' => 'required|date',
            'notes' => 'nullable|string',
            'discount_percent' => 'nullable|numeric|min:0|max:100',
            'paid_amount' => 'nullable|numeric|min:0',
            'payment_account_id' => 'nullable|integer|exists:accounts,AccountID',
            'total_amount' => 'required|numeric|min:0',
            
            // البنود
            'items' => 'required|array|min:1',
            'items.*.item_id' => 'required|integer|exists:inventory_items,ItemID',
            'items.*.quantity' => 'required|numeric|min:1',
            'items.*.weight' => 'required|numeric|min:0',
            'items.*.gold_price_per_gram' => 'required|numeric|min:0',
            'items.*.labor_cost' => 'required|numeric|min:0',
            'items.*.stone_price' => 'required|numeric|min:0',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'العميل مطلوب',
            'customer_id.exists' => 'العميل المختار غير موجود',
            'currency_id.required' => 'العملة مطلوبة',
            'currency_id.exists' => 'العملة المختارة غير موجودة',
            'warehouse_id.required' => 'المستودع مطلوب',
            'warehouse_id.exists' => 'المستودع المختار غير موجود',
            'transaction_date.required' => 'التاريخ مطلوب',
            'transaction_date.date' => 'التاريخ غير صحيح',
            'total_amount.required' => 'الإجمالي مطلوب',
            'total_amount.numeric' => 'الإجمالي يجب أن يكون رقماً',
            'items.required' => 'يجب إضافة بند واحد على الأقل',
            'items.*.item_id.required' => 'الصنف مطلوب',
            'items.*.item_id.exists' => 'الصنف غير موجود',
            'items.*.weight.required' => 'الوزن مطلوب',
            'items.*.gold_price_per_gram.required' => 'سعر الجرام مطلوب',
            'items.*.labor_cost.required' => 'تكلفة المصنعية مطلوبة',
            'items.*.stone_price.required' => 'سعر الأحجار مطلوب',
        ];
    }
}