<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\Validator;

class ShippingRatesRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'rates' => ['nullable', 'array', 'max:20'],
            'rates.*.max_km' => ['required', 'numeric', 'gt:0', 'max:999.99'],
            'rates.*.fee' => ['required', 'integer', 'min:0', 'max:2000000000'],
            'rates.*.days' => ['required', 'integer', 'min:1', 'max:30'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $rates = $this->input('rates', []) ?: [];
            if (! is_array($rates)) {
                return;
            }

            $distances = [];
            foreach ($rates as $rate) {
                if (is_array($rate) && isset($rate['max_km']) && is_numeric($rate['max_km'])) {
                    $distances[] = number_format((float) $rate['max_km'], 2, '.', '');
                }
            }
            if (count($distances) !== count(array_unique($distances))) {
                $validator->errors()->add('rates', 'Ada batas jarak yang sama.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'rates.*.max_km.required' => 'Lebih dari 0.',
            'rates.*.max_km.numeric' => 'Lebih dari 0.',
            'rates.*.max_km.gt' => 'Lebih dari 0.',
            'rates.*.fee.required' => 'Isi 0 atau lebih.',
            'rates.*.fee.integer' => 'Isi 0 atau lebih.',
            'rates.*.fee.min' => 'Isi 0 atau lebih.',
            'rates.*.days.required' => 'Minimal 1.',
            'rates.*.days.integer' => 'Minimal 1.',
            'rates.*.days.min' => 'Minimal 1.',
        ];
    }
}
