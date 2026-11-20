<?php

namespace App\Http\Requests\Store;

use Illuminate\Foundation\Http\FormRequest;

class AddToCartRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'product_id' => ['required', 'integer', 'min:1'],
            'quantity' => ['required', 'integer', 'min:1', 'max:9999'],
        ];
    }

    public function messages(): array
    {
        return [
            'quantity.required' => 'Jumlah pembelian wajib diisi.',
            'quantity.integer' => 'Jumlah pembelian harus berupa bilangan bulat.',
            'quantity.min' => 'Minimal pembelian 1 satuan.',
        ];
    }
}
