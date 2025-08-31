<?php

namespace App\Http\Requests;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // public login
    }

    public function rules(): array
    {
        return [
            'username' => ['required', 'string', 'min:3', 'max:100'],
            'password' => ['required', 'string', 'min:6', 'max:100'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function attributes(): array
    {
        return [
            'username' => 'اسم المستخدم',
            'password' => 'كلمة المرور',
            'remember' => 'تذكرني',
        ];
    }
}