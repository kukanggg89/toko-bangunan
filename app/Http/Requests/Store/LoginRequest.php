<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class LoginRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:100'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Masukkan email Anda.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Masukkan kata sandi Anda.',
        ];
    }
}
