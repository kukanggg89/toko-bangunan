<?php

namespace App\Http\Requests\Owner;

class BuyerStatusRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
