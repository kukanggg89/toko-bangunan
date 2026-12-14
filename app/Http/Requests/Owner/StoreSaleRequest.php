<?php

namespace App\Http\Requests\Owner;

use App\Rules\PhoneNumber;
use Illuminate\Contracts\Validation\Validator;
use Illuminate\Validation\Rule;

class StoreSaleRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['customer_name', 'customer_phone', 'note'] as $field) {
            if (is_string($this->input($field))) {
                $value = trim($this->input($field));
                $merge[$field] = $value === '' ? null : $value;
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'items' => ['required', 'array', 'min:1', 'max:100'],
            'items.*.variant_id' => ['required', 'integer', 'distinct', Rule::exists('product_variants', 'id')],
            'items.*.quantity' => ['required', 'integer', 'min:1', 'max:9999'],
            'payment_method' => ['required', Rule::in(['cash', 'transfer'])],
            'customer_name' => ['nullable', 'string', 'max:100'],
            'customer_phone' => ['nullable', 'string', 'max:20', new PhoneNumber],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $phone = $this->input('customer_phone');
            if (is_string($phone) && $phone !== '' && preg_match('/^0\d{8,13}$/', preg_replace('/[\s-]/', '', $phone)) !== 1) {
                $validator->errors()->add('customer_phone', 'Nomor HP diawali 0, 9 sampai 14 angka.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'items.required' => 'Tambahkan minimal satu barang.',
            'items.*.variant_id.exists' => 'Ada barang yang tidak ditemukan.',
            'items.*.variant_id.distinct' => 'Ada barang yang sama dua kali.',
            'items.*.quantity.integer' => 'Jumlah barang belum benar.',
            'items.*.quantity.min' => 'Jumlah barang minimal 1.',
            'payment_method.required' => 'Pilih metode bayar.',
            'payment_method.in' => 'Metode bayar belum benar.',
        ];
    }
}
