<?php

namespace App\Http\Requests\Owner;

class StorePointRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'store_latitude' => ['nullable', 'numeric', 'between:-90,90', 'required_with:store_longitude'],
            'store_longitude' => ['nullable', 'numeric', 'between:-180,180', 'required_with:store_latitude'],
        ];
    }

    public function messages(): array
    {
        return [
            'store_latitude.required_with' => 'Klik peta untuk menaruh titik toko.',
            'store_longitude.required_with' => 'Klik peta untuk menaruh titik toko.',
            'store_latitude.between' => 'Titik toko belum benar.',
            'store_longitude.between' => 'Titik toko belum benar.',
        ];
    }
}
