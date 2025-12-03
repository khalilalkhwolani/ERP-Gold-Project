<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class InventoryItemStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Inventory_Create') ?? false;
    }

    public function rules(): array
    {
        $rules = [
            'ProductID'    => ['required','integer','exists:products,ProductID'],
            'WarehouseID'  => ['required','integer','exists:warehouses,WarehouseID'],
            'TotalWeight'  => ['required','numeric','min:0.001'],
            'PiecesCount'  => ['required','integer','min:1'],
            'StoneWeight'  => ['nullable','numeric','min:0','lte:TotalWeight'],
            'LaborCost'    => ['nullable','numeric','min:0'],
            'PaymentAccountID' => ['required','integer','exists:accounts,AccountID'],
            'PricePerGram' => ['nullable','numeric','min:0'],
            'StonePrice'   => ['nullable','numeric','min:0'],
        ];
        
        if ($this->isMethod('post')) {
            $rules['ItemCode'] = ['required','string','max:100', Rule::unique('inventory_items','ItemCode')];
        }
        
        return $rules;
    }

    public function attributes(): array
    {
        return [
            'ItemCode'    => 'كود القطعة',
            'ProductID'   => 'قالب المنتج',
            'WarehouseID' => 'المستودع',
            'TotalWeight' => 'الوزن الإجمالي',
            'PiecesCount' => 'عدد القطع',
            'StoneWeight' => 'وزن الحجر',
            'LaborCost'   => 'تكلفة المصنعية',
            'StonePrice'  => 'سعر الحجر',
            'PricePerGram' => 'سعر شراء الجرام',
        ];
    }
}
