<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class BuyerIndexRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
