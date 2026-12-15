<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class StockAdjustmentRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    public function rules(): array
    {
        return [
            'variant_id' => ['required', 'integer', Rule::exists('product_variants', 'id')],
            'counted_quantity' => ['required', 'integer', 'min:0', 'max:1000000'],
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'variant_id.required' => 'Pilih barangnya dulu.',
            'variant_id.exists' => 'Barang tidak ditemukan.',
            'counted_quantity.required' => 'Isi jumlah hasil hitung, 0 atau lebih.',
            'counted_quantity.integer' => 'Isi jumlah hasil hitung, 0 atau lebih.',
            'counted_quantity.min' => 'Isi jumlah hasil hitung, 0 atau lebih.',
            'reason.required' => 'Tulis alasan koreksinya.',
        ];
    }
}
