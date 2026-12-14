<?php

namespace App\Http\Requests\Owner;

class ShipOrderRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'estimated_arrival' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:+30 days'],
        ];
    }

    public function messages(): array
    {
        return [
            'estimated_arrival.required' => 'Pilih perkiraan tanggal tiba.',
            'estimated_arrival.after_or_equal' => 'Estimasi tiba tidak bisa sebelum hari ini.',
            'estimated_arrival.before_or_equal' => 'Estimasi tiba maksimal 30 hari dari sekarang.',
        ];
    }
}
