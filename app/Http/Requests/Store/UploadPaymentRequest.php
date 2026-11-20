<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class UploadPaymentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'sender_name' => ['required', 'string', 'min:2', 'max:100'],
            'proof' => ['required', 'file', 'mimes:jpg,jpeg,png,webp', 'max:2048'],
        ];
    }

    public function messages(): array
    {
        return [
            'sender_name.required' => 'Masukkan nama pengirim sesuai rekening transfer.',
            'proof.required' => 'Pilih foto atau tangkapan layar bukti transfer.',
            'proof.mimes' => 'Format bukti harus JPG, PNG, atau WebP.',
            'proof.max' => 'Ukuran file bukti maksimal 2 MB.',
        ];
    }
}
