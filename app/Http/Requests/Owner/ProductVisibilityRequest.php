<?php

namespace App\Http\Requests\Owner;

class ProductVisibilityRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'is_active' => ['required', 'boolean'],
        ];
    }
}
