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

    // Remove empty item rows before validation (placeholders)
    protected function prepareForValidation(): void
    {
        $norm = function($v) {
            if (is_string($v)) {
                $v = trim($v);
                // إزالة فواصل الآلاف والمسافات ورموز غير رقمية
                $v = str_replace([' ', ',', '٬'], '', $v); // ٬ = Arabic thousands separator
                // استبدال الفاصل العشري العربي بالنقطة
                $v = str_replace('٫', '.', $v);
                // إبقاء الأرقام والنقطة والسالب فقط
                $v = preg_replace('/[^0-9.\-]/u', '', $v);
                // إن وُجدت أكثر من نقطة، اجعل الأخيرة للفاصل العشري وأزل الباقي
                if (substr_count($v, '.') > 1) {
                    $parts = explode('.', $v);
                    $dec   = array_pop($parts);
                    $v     = implode('', $parts) . '.' . $dec;
                }
            }
            return is_numeric($v) ? (float)$v : 0.0;
        };

        $items = $this->input('items', []);
        $type  = (string) $this->input('type');
        if (is_array($items)) {
            // طبّع الحقول الرقمية قبل أي حساب
            $items = array_map(function($it) use ($norm){
                if (!is_array($it)) return $it;
                foreach (['Quantity','UnitPrice','GoldWeight','GoldPricePerGram','LaborCost','StonePrice'] as $k) {
                    if (array_key_exists($k, $it)) {
                        $it[$k] = $norm($it[$k]);
                    }
                }
                return $it;
            }, $items);

            $filtered = array_values(array_filter($items, function ($it) use ($type) {
                if (!is_array($it)) return false;
                $qty   = isset($it['Quantity']) ? (float)$it['Quantity'] : 0;
                $price = isset($it['UnitPrice']) ? (float)$it['UnitPrice'] : 0;
                $w     = isset($it['GoldWeight']) ? (float)$it['GoldWeight'] : 0;
                $ppg   = isset($it['GoldPricePerGram']) ? (float)$it['GoldPricePerGram'] : 0;
                $labor = isset($it['LaborCost']) ? (float)$it['LaborCost'] : 0;
                $stone = isset($it['StonePrice']) ? (float)$it['StonePrice'] : 0;
                $item  = $it['ItemID'] ?? null;
                $prod  = $it['ProductID'] ?? null;
                $karat = trim((string)($it['Karat'] ?? ''));

                if ($type === 'Sale') {
                    return !empty($item);
                }
                if ($type === 'Purchase') {
                    return !empty($prod) && ($price > 0 || ($qty > 0 || $w > 0));
                }
                if ($type === 'ScrapPurchase') {
                    return $karat !== '' && $w > 0 && ($price > 0 || ($ppg > 0 || $labor > 0 || $stone > 0));
                }
                return (!empty($item) || !empty($prod)) && ($price > 0 || ($ppg > 0 || $labor > 0 || $stone > 0));
            }));

            // Compute UnitPrice if missing/zero for Sale
            if ($type === 'Sale') {
                $filtered = array_map(function($it) use ($norm){
                    if (is_array($it)) {
                        $price = isset($it['UnitPrice']) ? (float)$it['UnitPrice'] : 0;
                        $w     = isset($it['GoldWeight']) ? (float)$it['GoldWeight'] : 0;
                        $ppg   = isset($it['GoldPricePerGram']) ? (float)$it['GoldPricePerGram'] : 0;
                        $labor = isset($it['LaborCost']) ? (float)$it['LaborCost'] : 0;
                        $stone = isset($it['StonePrice']) ? (float)$it['StonePrice'] : 0;
                        if ($price <= 0) {
                            $calc = ($w * $ppg) + $labor + $stone;
                            $it['UnitPrice'] = round(max(0, $calc), 2);
                        }
                    }
                    return $it;
                }, $filtered);
            }

            $this->merge(['items' => $filtered]);
        }
    }

    public function rules(): array
    {
        return [
            'type'              => 'required|in:Sale,Purchase,ScrapPurchase',
            // AccountID مطلوب في Sale/Purchase ومسموح تركه في ScrapPurchase
            'AccountID'         => 'nullable|integer|exists:accounts,AccountID|required_if:type,Sale,Purchase',
            'CurrencyID'        => 'required|integer|exists:currencies,CurrencyID',
            'TransactionDate'   => 'required|date',
            'Notes'             => 'nullable|string|max:255',
            'OtherCosts'        => 'nullable|numeric|min:0',

            // حقول الدفع الإضافية
            'PaymentMethod'     => 'nullable|in:Cash,Bank,Credit',
            'PaymentTerms'      => 'nullable|in:DueOnReceipt,Net7,Net15,Net30',
            'ReferenceNumber'   => 'nullable|string|max:50',
            'TaxPercent'        => 'nullable|numeric|min:0|max:100',
            'DiscountPercent'   => 'nullable|numeric|min:0|max:100',

            // Items structure
            'items'                  => 'required|array|min:1',
            // في فواتير البيع نعتمد ItemID لتتبع القطعة المحددة
            'items.*.ItemID'         => 'required_if:type,Sale|integer|exists:inventory_items,ItemID',
            // إبقاء ProductID متاحًا مؤقتًا للمشتريات لحين اكتمال تدفّق إنشاء الأصناف
            'items.*.ProductID'      => 'nullable|integer|exists:products,ProductID',
            'items.*.Quantity'       => 'nullable|numeric|min:0',
            // سعر البيع يمكن إدخاله أو احتسابه من الحقول الأخرى
            'items.*.UnitPrice'      => 'numeric|min:0.01',
            'items.*.GoldWeight'     => 'nullable|numeric|min:0',
            'items.*.LaborCost'      => 'nullable|numeric|min:0',
            'items.*.Karat'          => 'nullable|string|max:10',
            'WarehouseID'            => 'nullable|integer|exists:warehouses,WarehouseID',

            // Upfront payment
            'upfront.amount'         => 'nullable|numeric|min:0',
            'upfront.cash_account_id'=> 'nullable|integer|exists:accounts,AccountID', // will be required if amount > 0 via withValidator
        ];
    }

    public function withValidator($validator)
    {
        $validator->after(function ($v) {
            $type   = (string) $this->input('type');
            $amount = (float) ($this->input('upfront.amount') ?? 0);
            $cashId = $this->input('upfront.cash_account_id');
            $method = (string) $this->input('PaymentMethod');

            // إذا وُجدت دفعة مقدّمة يجب تحديد حساب الصندوق/البنك
            if ($amount > 0 && empty($cashId)) {
                $v->errors()->add('upfront.cash_account_id', 'عند إدخال دفعة مقدّمة يجب اختيار الصندوق/البنك.');
            }

            // لا تسمح باختيار طريقة دفع "آجل" مع إدخال دفعة مقدّمة
            if ($method === 'Credit' && $amount > 0) {
                $v->errors()->add('PaymentMethod', 'لا يمكن اختيار طريقة دفع آجل مع إدخال دفعة مقدّمة.');
            }

            // في شراء الكسر: AccountID يمكن أن يكون فارغاً فقط في هذا النوع
            if ($type !== 'ScrapPurchase' && empty($this->input('AccountID'))) {
                $v->errors()->add('AccountID', 'يجب اختيار الحساب.');
            }

            // تحقق إضافي للقيَم المنطقية للخصم/الضريبة
            $tax  = (float) ($this->input('TaxPercent') ?? 0);
            $disc = (float) ($this->input('DiscountPercent') ?? 0);
            if ($tax < 0 || $tax > 100) {
                $v->errors()->add('TaxPercent', 'نسبة الضريبة يجب أن تكون بين 0 و 100.');
            }
            if ($disc < 0 || $disc > 100) {
                $v->errors()->add('DiscountPercent', 'نسبة الخصم يجب أن تكون بين 0 و 100.');
            }
        });
    }

    public function attributes(): array
    {
        return [
            'type' => 'نوع العملية',
            'AccountID' => 'الحساب',
            'CurrencyID' => 'العملة',
            'TransactionDate' => 'تاريخ الفاتورة',
            'Notes' => 'ملاحظات',

            'PaymentMethod' => 'طريقة الدفع',
            'PaymentTerms' => 'شروط الدفع',
            'ReferenceNumber' => 'المرجع',
            'TaxPercent' => 'نسبة الضريبة',
            'DiscountPercent' => 'نسبة الخصم',

            'items' => 'الأصناف',
            'items.*.ItemID' => 'القطعة (Item)',
            'items.*.ProductID' => 'المنتج',
            'items.*.Quantity' => 'الكمية',
            'items.*.UnitPrice' => 'سعر الوحدة',
            'items.*.GoldWeight' => 'وزن الذهب',
            'items.*.Karat' => 'العيار',
            'WarehouseID' => 'المخزن',

            'upfront.amount' => 'الدفعة المقدّمة',
            'upfront.cash_account_id' => 'حساب الصندوق/البنك للدفعة المقدّمة',
        ];
    }

    public function messages(): array
    {
        return [
            'items.min' => 'يجب إدخال صنف واحد على الأقل.',
            'items.required' => 'الأصناف مطلوبة.',
            'items.*.ItemID.required_if' => 'القطعة (Item) مطلوبة عند اختيار نوع العملية بيع.',
            
            'items.*.UnitPrice.min' => 'سعر البيع يجب أن يكون أكبر من 0.',
        ];
    }
}