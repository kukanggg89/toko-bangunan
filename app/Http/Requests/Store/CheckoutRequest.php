<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'recipient_name' => ['required', 'string', 'min:2', 'max:100'],
            'recipient_phone' => ['required', 'string', 'min:8', 'max:20'],
            'shipping_zone_id' => ['required', 'integer', 'min:1'],
            'street' => ['required', 'string', 'min:8', 'max:400'],
            'address_notes' => ['nullable', 'string', 'max:255'],
            'note' => ['nullable', 'string', 'max:255'],
            'save_address' => ['nullable', 'boolean'],
            'address_label' => ['nullable', 'string', 'max:50'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'langsung' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_phone.required' => 'Nomor telepon penerima wajib diisi.',
            'shipping_zone_id.required' => 'Pilih wilayah pengiriman.',
            'street.required' => 'Alamat lengkap pengiriman wajib diisi.',
            'street.min' => 'Tuliskan alamat pengiriman secara lebih jelas.',
        ];
    }
}
