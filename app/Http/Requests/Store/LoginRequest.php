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
            'identifier' => ['required', 'string', 'max:150'],
            'password' => ['required', 'string', 'max:100'],
        ];
    }

    public function messages(): array
    {
        return [
            'identifier.required' => 'Masukkan email atau username Anda.',
            'password.required' => 'Masukkan kata sandi Anda.',
        ];
    }
}
