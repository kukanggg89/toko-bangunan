<?php

namespace App\Http\Requests\Store;

use App\Rules\PhoneNumber;
use Illuminate\Foundation\Http\FormRequest;

class StoreAddressRequest extends FormRequest
{
    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'min:2', 'max:100'],
            'recipient_phone' => ['required', 'string', new PhoneNumber],
            'street' => ['required', 'string', 'min:8', 'max:400'],
            'latitude' => ['required', 'numeric', 'between:-90,90'],
            'longitude' => ['required', 'numeric', 'between:-180,180'],
            'address_note' => ['nullable', 'string', 'max:255'],
            'address_label' => ['nullable', 'string', 'max:50'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_name.min' => 'Nama penerima minimal 2 huruf.',
            'recipient_phone.required' => 'Nomor HP penerima wajib diisi.',
            'street.required' => 'Alamat lengkap wajib diisi.',
            'street.min' => 'Tulis alamat lebih lengkap, minimal 8 huruf.',
            'latitude.required' => 'Tandai titik alamat di peta.',
            'longitude.required' => 'Tandai titik alamat di peta.',
            '*.max' => 'Isian terlalu panjang.',
        ];
    }
}
