<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseCustomerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Create_Purchase_Invoice') ?? false;
    }

    protected function prepareForValidation(): void
    {
        $norm = function($v) {
            if (is_string($v)) {
                $v = trim($v);
                $v = str_replace([' ', ',', '٬'], '', $v);
                $v = str_replace('٫', '.', $v);
                $v = preg_replace('/[^0-9.\-]/u', '', $v);
                if (substr_count($v, '.') > 1) {
                    $parts = explode('.', $v);
                    $dec   = array_pop($parts);
                    $v     = implode('', $parts) . '.' . $dec;
                }
            }
            return is_numeric($v) ? (float)$v : 0.0;
        };

        $items = $this->input('items', []);

        if (is_array($items)) {
            $items = array_map(function($it) use ($norm) {
                if (!is_array($it)) return $it;

                if (array_key_exists('quantity', $it)) {
                    $it['quantity'] = (int)$it['quantity'] ?: 1;
                }
                if (array_key_exists('weight', $it)) {
                    $it['weight'] = $norm($it['weight']);
                }
                if (array_key_exists('price_per_gram', $it)) {
                    $it['price_per_gram'] = $norm($it['price_per_gram']);
                }

                $it['quantity'] = isset($it['quantity']) ? (int)$it['quantity'] : 1;

                return $it;
            }, $items);

            $items = array_values(array_filter($items, function($it) {
                if (!is_array($it)) return false;

                $w   = (float)($it['weight'] ?? 0);
                $ppg = (float)($it['price_per_gram'] ?? 0);
                return $w > 0 && $ppg > 0;
            }));

            $this->merge(['items' => $items]);
        }

        $this->merge([
            'paid_amount' => isset($this->paid_amount) ? $norm($this->paid_amount) : 0.0,
        ]);
    }

    public function rules(): array
    {
        return [
            'customer_id' => 'required|integer|exists:accounts,AccountID',
            'warehouse_id' => 'required|integer|exists:warehouses,WarehouseID',
            'transaction_date' => 'required|date_format:Y-m-d',
            'payment_type' => 'required|in:cash,offset',
            'cash_account_id' => 'required_if:payment_type,cash|integer|exists:accounts,AccountID',
            'paid_amount' => 'nullable|numeric|min:0',
            'notes' => 'nullable|string|max:500',

            'items' => 'required|array|min:1',
            'items.*' => 'array',
            'items.*.product_id' => 'required|integer|exists:products,ProductID',
            'items.*.quantity' => 'required|integer|min:1',
            'items.*.weight' => 'required|numeric|gt:0',
            'items.*.price_per_gram' => 'required|numeric|gt:0',
        ];
    }

    public function messages(): array
    {
        return [
            'customer_id.required' => 'العميل إلزامي.',
            'customer_id.exists' => 'العميل المحدد غير موجود.',
            'warehouse_id.required' => 'المخزن إلزامي.',
            'warehouse_id.exists' => 'المخزن المحدد غير موجود.',
            'transaction_date.required' => 'التاريخ إلزامي.',
            'transaction_date.date_format' => 'تنسيق التاريخ غير صحيح (استخدم Y-m-d).',
            'payment_type.required' => 'نوع الدفع إلزامي.',
            'payment_type.in' => 'نوع الدفع يجب أن يكون نقد أو حساب مقاص.',
            'cash_account_id.required_if' => 'حساب الدفع إلزامي عند اختيار دفع نقداً.',
            'cash_account_id.exists' => 'حساب الدفع المحدد غير موجود.',

            'items.required' => 'يجب إضافة صنف واحد على الأقل.',
            'items.min' => 'يجب إضافة صنف واحد على الأقل.',
            'items.*.product_id.required' => 'المنتج إلزامي.',
            'items.*.product_id.exists' => 'المنتج المحدد غير موجود.',
            'items.*.quantity.required' => 'الكمية إلزامية.',
            'items.*.quantity.min' => 'الكمية يجب أن تكون على الأقل 1.',
            'items.*.weight.required' => 'الوزن إلزامي.',
            'items.*.weight.gt' => 'الوزن يجب أن يكون أكبر من صفر.',
            'items.*.price_per_gram.required' => 'سعر الجرام إلزامي.',
            'items.*.price_per_gram.gt' => 'سعر الجرام يجب أن يكون أكبر من صفر.',
        ];
    }

    public function attributes(): array
    {
        return [
            'customer_id' => 'العميل',
            'warehouse_id' => 'المخزن',
            'transaction_date' => 'التاريخ',
            'payment_type' => 'نوع الدفع',
            'cash_account_id' => 'حساب الدفع',
            'paid_amount' => 'المبلغ المدفوع',
            'items' => 'الأصناف',
            'items.*.product_id' => 'المنتج',
            'items.*.quantity' => 'الكمية',
            'items.*.weight' => 'الوزن',
            'items.*.price_per_gram' => 'سعر الجرام',
        ];
    }
}
