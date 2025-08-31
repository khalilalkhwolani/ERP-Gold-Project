<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class PaymentStoreRequest extends FormRequest
{
    public function authorize(): bool
    {
        // Public route is behind auth middleware; allow here
        return true;
    }

    public function rules(): array
    {
        return [
            'type' => 'required|in:receipt,disbursement,transfer',
            'from_account_id' => 'required|integer',
            'to_account_id' => 'required|integer|different:from_account_id',
            'payment_date' => 'required|date',
            'amount' => 'required|numeric|min:0.01',
            'currency_id' => 'required|integer',
            'description' => 'nullable|string|max:255',
            'transaction_id' => 'nullable|integer',
        ];
    }

    public function attributes(): array
    {
        return [
            'type' => 'نوع العملية',
            'from_account_id' => 'من حساب',
            'to_account_id' => 'إلى حساب',
            'payment_date' => 'تاريخ السند',
            'amount' => 'المبلغ',
            'currency_id' => 'العملة',
            'description' => 'الوصف',
            'transaction_id' => 'رقم/معرّف الفاتورة',
        ];
    }
}