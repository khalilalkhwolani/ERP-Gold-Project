<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class StorePurchaseRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Create_Purchase_Invoice') ?? false;
    }
    protected function prepareForValidation(): void
{
    // دالة لتطبيع الأرقام (تدعم الفواصل العربية)
    $norm = function($v) {
        if (is_string($v)) {
            $v = trim($v);
            $v = str_replace([' ', ',', '٬'], '', $v); // إزالة فواصل الآلاف
            $v = str_replace('٫', '.', $v);            // الفاصل العشري العربي → نقطة
            $v = preg_replace('/[^0-9.\-]/u', '', $v);
            if (substr_count($v, '.') > 1) {
                $parts = explode('.', $v);
                $dec   = array_pop($parts);
                $v     = implode('', $parts) . '.' . $dec;
            }
        }
        return is_numeric($v) ? (float)$v : 0.0;
    };

    if ($this->has('customer_name')) {
        $this->merge([
            'customer_name' => trim((string) $this->input('customer_name')),
        ]);
    }

    $type  = (string) $this->input('type');
    $items = $this->input('items', []);

    if (is_array($items)) {
        $items = array_map(function($it) use ($norm) {
            if (!is_array($it)) return $it;

            // 👈 aliases من أسماء الواجهة إلى أسماء الباك-إند
            if (array_key_exists('item_code', $it))               $it['ItemCode']          = (string) $it['item_code'];
            if (array_key_exists('product_id', $it))              $it['ProductID']         = $it['product_id'];
            if (array_key_exists('total_weight', $it))            $it['GoldWeight']        = $norm($it['total_weight']);
            if (array_key_exists('purchase_price_per_gram', $it)) $it['GoldPricePerGram']  = $norm($it['purchase_price_per_gram']);
            if (array_key_exists('stone_weight', $it))            $it['StoneWeight']       = $norm($it['stone_weight']);
            if (array_key_exists('labor_cost', $it))              $it['LaborCost']         = $norm($it['labor_cost']);
            if (array_key_exists('stone_price', $it))             $it['StonePrice']        = $norm($it['stone_price']);

            // طبّع الحقول الرقمية القياسية أيضًا (لو أتت مباشرة بهذه الأسماء)
            foreach (['GoldWeight','GoldPricePerGram','LaborCost','StonePrice'] as $k) {
                if (array_key_exists($k, $it)) $it[$k] = $norm($it[$k]);
            }

            // وفّر قيمًا افتراضية للحقول الاختيارية
            $it['StoneWeight'] = isset($it['StoneWeight']) ? $norm($it['StoneWeight']) : 0.0;
            $it['LaborCost']   = isset($it['LaborCost'])   ? $norm($it['LaborCost'])   : 0.0;
            $it['StonePrice']  = isset($it['StonePrice'])  ? $norm($it['StonePrice'])  : 0.0;

            return $it;
        }, $items);

        // صفّي الفراغات وأعد الفهرسة 0..n-1 حسب نوع الفاتورة
        $items = array_values(array_filter($items, function($it) use ($type) {
            if (!is_array($it)) return false;

            if ($type === 'Purchase') {
                // شراء منتجات جديدة: يتطلب كود القطعة، المنتج، الوزن، وسعر الجرام
                $hasCode   = !empty($it['ItemCode']);
                $hasProd   = !empty($it['ProductID']);
                $w         = (float)($it['GoldWeight'] ?? 0);
                $ppg       = (float)($it['GoldPricePerGram'] ?? 0);
                return $hasCode && $hasProd && $w > 0 && $ppg > 0;
            } elseif ($type === 'ScrapPurchase') {
                // شراء كسر: يتطلب العيار والوزن فقط (السعر اختياري)
                $hasPurity = !empty($it['purity_id']);
                $w         = (float)($it['weight'] ?? 0);
                return $hasPurity && $w > 0;
            }

            // أنواع أخرى: اسمح بصفوف ليست فارغة تمامًا
            return !empty(array_filter($it));
        }));

        // احسب UnitPrice تلقائيًا للشراء (إن لم يُرسل)
        if ($type === 'Purchase') {
            $items = array_map(function($it) {
                if (!is_array($it)) return $it;
                $w    = (float)($it['GoldWeight']       ?? 0);
                $ppg  = (float)($it['GoldPricePerGram'] ?? 0);
                $lab  = (float)($it['LaborCost']        ?? 0);
                $stone= (float)($it['StonePrice']       ?? 0);

                if (!isset($it['UnitPrice']) || (float)$it['UnitPrice'] <= 0) {
                    $it['UnitPrice'] = round(($w * $ppg) + $lab + $stone, 2);
                }
                return $it;
            }, $items);
        }

        $this->merge(['items' => $items]);
    }

    // تهيئة حقول رأس الفاتورة (اختيارية/افتراضية)
    $this->merge([
        'other_expenses' => isset($this->other_expenses) ? $norm($this->other_expenses) : 0.0,
    ]);
}
    public function rules(): array
{
    return [
        // رأس الفاتورة (إلزامي)
        'type'         => 'required|in:Purchase,ScrapPurchase',
        'account_id'   => 'nullable|integer|exists:accounts,AccountID|required_without:customer_name',
        'warehouse_id' => 'required|integer|exists:warehouses,WarehouseID',

        // رأس الفاتورة (اختياري)
        'currency_id'    => 'nullable|integer|exists:currencies,CurrencyID',
        'notes'          => 'nullable|string|max:500',
        'other_expenses' => 'nullable|numeric|min:0',

        // معلومات الزبون غير المسجل
        'customer_name'  => 'nullable|string|max:255|required_without:account_id',
        'customer_phone' => 'nullable|string|max:20',

        // الأصناف
        'items'   => 'required|array|min:1',
        'items.*' => 'array',

        // ===== Purchase (بضاعة جديدة) =====
        'items.*.item_code'               => 'required_if:type,Purchase|string|max:100',
        'items.*.product_id'              => 'required_if:type,Purchase|integer|exists:products,ProductID',
        'items.*.total_weight'            => 'required_if:type,Purchase|numeric|gt:0',
        'items.*.stone_weight'            => 'nullable|numeric|min:0',
        'items.*.purchase_price_per_gram' => 'required_if:type,Purchase|numeric|gt:0',
        'items.*.labor_cost'              => 'nullable|numeric|min:0',
        'items.*.stone_price'             => 'nullable|numeric|min:0',
        'items.*.cost_price'              => 'nullable|numeric|min:0', // يُعاد حسابها سيرفريًا إذا غابت

        // ===== ScrapPurchase (ذهب كسر) =====
        'items.*.purity_id'          => 'required_if:type,ScrapPurchase|integer|exists:categories,CategoryID',
        'items.*.weight'             => 'required_if:type,ScrapPurchase|numeric|gt:0',
        // نسمح بتركها فارغة لأن الخدمة تجلب السعر تلقائيًا عند عدم الإرسال
        'items.*.buy_price_per_gram' => 'nullable|numeric|min:0',
        'items.*.product_type_id'   => 'nullable|integer|exists:categories,CategoryID',
        'items.*.product_name'      => 'nullable|string|max:255',

        // دفعة مبدئية (اختياري) - الطريقة الجديدة
        'paid_amount'           => 'nullable|numeric|min:0.01',
        'mark_paid_full'        => 'nullable|boolean',
        'payment_account_id'    => 'required_with:paid_amount,mark_paid_full|integer|exists:accounts,AccountID',
        'payment_notes'         => 'nullable|string|max:500',

        // دفعة مبدئية (اختياري) - الطريقة القديمة للتوافق
        'payment'               => 'nullable|array',
        'payment.method'        => 'nullable|in:cash,network,bank_transfer',
        // لو فيه مبلغ، لازم نحدد حساب الدفع
        'payment.from_account_id' => 'required_with:payment.amount|integer|exists:accounts,AccountID',
        'payment.amount'        => 'nullable|numeric|min:0.01',
    ];
}

    public function messages(): array
{
    return [
        'type.required' => 'نوع الفاتورة إلزامي.',
        'type.in'       => 'نوع الفاتورة غير مدعوم.',

        'account_id.required_without'   => 'المورد إلزامي عند عدم إدخال اسم الزبون.',
        'warehouse_id.required' => 'المخزن إلزامي.',
        'customer_name.required_without' => 'اسم الزبون إلزامي عند عدم اختيار مورد مسجل.',

        'items.required' => 'يجب إضافة صنف واحد على الأقل.',
        'items.array'    => 'تنسيق الأصناف غير صحيح.',
        'items.min'      => 'يجب إضافة صنف واحد على الأقل.',

        // Purchase
        'items.*.item_code.required_if'               => 'كود القطعة (الباركود) إلزامي.',
        'items.*.product_id.required_if'              => 'المنتج (الموديل) إلزامي.',
        'items.*.product_id.exists'                   => 'المنتج المحدد غير موجود.',
        'items.*.total_weight.required_if'            => 'الوزن الإجمالي إلزامي.',
        'items.*.total_weight.gt'                     => 'الوزن يجب أن يكون أكبر من صفر.',
        'items.*.purchase_price_per_gram.required_if' => 'سعر شراء الجرام إلزامي.',
        'items.*.purchase_price_per_gram.gt'          => 'سعر الجرام يجب أن يكون أكبر من صفر.',

        // ScrapPurchase
        'items.*.purity_id.required_if'          => 'النقاوة/العيار إلزامي.',
        'items.*.purity_id.exists'               => 'النقاوة المحددة غير موجودة.',
        'items.*.weight.required_if'             => 'الوزن إلزامي.',
        'items.*.weight.gt'                      => 'الوزن يجب أن يكون أكبر من صفر.',
        'items.*.buy_price_per_gram.required_if' => 'سعر شراء الجرام إلزامي.',
        'items.*.buy_price_per_gram.gt'          => 'سعر الجرام يجب أن يكون أكبر من صفر.',

        // Payment messages
        'paid_amount.min'                        => 'يجب أن تكون قيمة المبلغ المدفوع على الأقل 0.01.',
        'payment_account_id.required_with'       => 'حساب الدفع مطلوب عندما يكون المبلغ المدفوع موجوداً.',
        'payment_account_id.integer'             => 'يجب أن يكون حساب الدفع رقماً صحيحاً.',
        'payment_account_id.exists'              => 'حساب الدفع المحدد غير موجود.',
    ];
}

public function attributes(): array
{
    return [
        'type'                       => 'نوع الفاتورة',
        'account_id'                 => 'المورد',
        'warehouse_id'               => 'المخزن',
        'currency_id'                => 'العملة',
        'other_expenses'             => 'مصاريف أخرى',
        'notes'                      => 'ملاحظات',

        // Purchase
        'items.*.item_code'               => 'كود القطعة (الباركود)',
        'items.*.product_id'              => 'المنتج (الموديل)',
        'items.*.total_weight'            => 'الوزن الإجمالي',
        'items.*.purchase_price_per_gram' => 'سعر شراء الجرام',
        'items.*.stone_weight'            => 'وزن الأحجار',
        'items.*.labor_cost'              => 'تكلفة العمالة',
        'items.*.stone_price'             => 'سعر الأحجار',
        'items.*.cost_price'              => 'تكلفة الشراء',

        // ScrapPurchase
        'items.*.purity_id'          => 'النقاوة/العيار',
        'items.*.weight'             => 'الوزن',
        'items.*.buy_price_per_gram' => 'سعر شراء الجرام',
    ];
}

}