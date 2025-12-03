<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class JournalEntryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return auth()->check();
    }

    public function rules(): array
    {
        return [
            'entry_date' => ['required','date'],
            'currency_id' => ['required','integer','exists:currencies,CurrencyID'],
            'description' => ['nullable','string','max:255'],
            'lines' => ['required','array','min:2'],
            'lines.*.account_id' => ['required','integer','exists:chart_accounts,id'],
            'lines.*.debit' => ['nullable','numeric','min:0'],
            'lines.*.credit' => ['nullable','numeric','min:0'],
            'lines.*.memo' => ['nullable','string','max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'lines.required' => 'يجب إدخال سطرين على الأقل (مدين ودائن) لقيود اليومية.',
        ];
    }
}