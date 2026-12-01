<?php

namespace App\Http\Requests\Store;

use App\Rules\PhoneNumber;
use App\Services\FulfillmentService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

class CheckoutRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(FulfillmentService $fulfillment): array
    {
        $isDelivery = $this->input('fulfillment_method') === 'delivery';
        $isPickup = $this->input('fulfillment_method') === 'pickup';
        $isNewAddress = $isDelivery && $this->input('saved_address_id') === 'new';

        return [
            'fulfillment_method' => ['required', Rule::in(['delivery', 'pickup'])],
            'saved_address_id' => [Rule::requiredIf($isDelivery), 'nullable', 'string', 'max:20', 'regex:/^(new|[1-9][0-9]*)$/'],
            'recipient_name' => [Rule::requiredIf($isNewAddress), 'nullable', 'string', 'min:2', 'max:100'],
            'recipient_phone' => [Rule::requiredIf($isNewAddress), 'nullable', 'string', new PhoneNumber],
            'street' => [Rule::requiredIf($isNewAddress), 'nullable', 'string', 'min:8', 'max:400'],
            // Titik dari client hanya petunjuk: CheckoutService memverifikasi
            // ulang alamat jalan di server sebelum menghitung ongkir.
            'latitude' => [Rule::requiredIf($isNewAddress), 'nullable', 'numeric', 'between:-90,90'],
            'longitude' => [Rule::requiredIf($isNewAddress), 'nullable', 'numeric', 'between:-180,180'],
            'address_note' => ['nullable', 'string', 'max:255'],
            'address_label' => ['nullable', 'string', 'max:50'],
            'pickup_name' => [Rule::requiredIf($isPickup), 'nullable', 'string', 'min:2', 'max:100'],
            'pickup_phone' => [Rule::requiredIf($isPickup), 'nullable', 'string', new PhoneNumber],
            'pickup_date' => [Rule::requiredIf($isPickup), 'nullable', Rule::in(array_keys($fulfillment->pickupDates()))],
            'note' => ['nullable', 'string', 'max:255'],
            'idempotency_key' => ['required', 'string', 'max:80'],
            'langsung' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'fulfillment_method.required' => 'Pilih cara terima barang.',
            'saved_address_id.required' => 'Pilih alamat pengiriman.',
            'saved_address_id.regex' => 'Alamat tidak ditemukan. Pilih alamat lain.',
            'recipient_name.required' => 'Nama penerima wajib diisi.',
            'recipient_name.min' => 'Nama penerima minimal 2 huruf.',
            'recipient_phone.required' => 'Nomor HP penerima wajib diisi.',
            'street.required' => 'Alamat lengkap wajib diisi.',
            'street.min' => 'Tulis alamat lebih lengkap, minimal 8 huruf.',
            'latitude.required' => 'Tandai titik alamat di peta.',
            'longitude.required' => 'Tandai titik alamat di peta.',
            'pickup_name.required' => 'Nama pengambil wajib diisi.',
            'pickup_name.min' => 'Nama pengambil minimal 2 huruf.',
            'pickup_phone.required' => 'Nomor HP pengambil wajib diisi.',
            'pickup_date.required' => 'Pilih tanggal ambil.',
            'pickup_date.in' => 'Tanggal ambil tidak tersedia. Pilih tanggal lain.',
            '*.max' => 'Isian terlalu panjang.',
        ];
    }
}
