<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class UpdatePasswordRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:100', 'current_password'],
            'password' => [
                'required', 'string', 'min:8', 'max:100', 'confirmed', 'different:current_password',
                'regex:/[a-z]/', 'regex:/[A-Z]/', 'regex:/[^A-Za-z0-9]/',
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Isi kata sandi sekarang.',
            'current_password.current_password' => 'Kata sandi sekarang belum cocok.',
            'password.required' => 'Isi kata sandi baru.',
            'password.min' => 'Kata sandi minimal 8 karakter.',
            'password.regex' => 'Kata sandi harus ada huruf besar, huruf kecil, dan simbol.',
            'password.confirmed' => 'Ulangi kata sandi belum sama.',
            'password.different' => 'Pakai kata sandi yang beda dari sekarang.',
        ];
    }
}
