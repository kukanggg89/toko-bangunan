<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class StockInRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'quantity' => ['required', 'integer', 'min:1', 'max:1000000'],
            'note' => ['nullable', 'string', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'variant_id.required' => 'Pilih barangnya dulu.',
            'variant_id.exists' => 'Barang tidak ditemukan.',
            'quantity.required' => 'Isi jumlah 1 atau lebih.',
            'quantity.integer' => 'Isi jumlah 1 atau lebih.',
            'quantity.min' => 'Isi jumlah 1 atau lebih.',
        ];
    }
}
