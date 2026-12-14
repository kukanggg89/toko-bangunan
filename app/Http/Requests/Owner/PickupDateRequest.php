<?php

namespace App\Http\Requests\Owner;

class PickupDateRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'pickup_date' => ['required', 'date_format:Y-m-d', 'after_or_equal:today', 'before_or_equal:+30 days'],
        ];
    }

    public function messages(): array
    {
        return [
            'pickup_date.required' => 'Pilih tanggal ambil.',
            'pickup_date.after_or_equal' => 'Tanggal ambil tidak bisa sebelum hari ini.',
            'pickup_date.before_or_equal' => 'Tanggal ambil maksimal 30 hari dari sekarang.',
        ];
    }
}
