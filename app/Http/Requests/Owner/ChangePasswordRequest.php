<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rules\Password;

class ChangePasswordRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'current_password' => ['required', 'string', 'max:100', 'current_password'],
            'password' => [
                'required',
                'string',
                'max:100',
                'confirmed',
                'different:current_password',
                Password::min(8)->mixedCase()->symbols(),
            ],
        ];
    }

    public function messages(): array
    {
        return [
            'current_password.required' => 'Isi password saat ini.',
            'current_password.current_password' => 'Password saat ini belum cocok.',
            'password.required' => 'Isi password baru.',
            'password.confirmed' => 'Konfirmasi belum sama.',
            'password.different' => 'Pakai password yang berbeda dari sekarang.',
        ];
    }
}
