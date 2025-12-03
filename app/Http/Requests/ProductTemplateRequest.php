<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class ProductTemplateRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->can('Manage_Settings') ?? false;
    }

    public function rules(): array
    {
        return [
            'ProductName'        => ['required','string','max:255'],
            'ProductTypeID'      => ['required','integer', Rule::exists('categories','CategoryID')->where('CategoryType','ProductType')],
            'PurityID'           => ['required','integer', Rule::exists('categories','CategoryID')->where('CategoryType','Purity')],
            'DefaultLaborCost'   => ['required','numeric','min:0'],
            // 'DefaultStonePrice'  => ['required','numeric','min:0'],  // تم تعليق الحقول المتعلقة بالأحجار
        ];
    }

    public function attributes(): array
    {
        return [
            'ProductName'       => 'اسم المنتج',
            'ProductTypeID'     => 'نوع المنتج',
            'PurityID'          => 'العيار',
            'DefaultLaborCost'  => 'المصنعية الافتراضية',
            // 'DefaultStonePrice' => 'سعر الحجر الافتراضي',  // تم تعليق الحقول المتعلقة بالأحجار
        ];
    }
}