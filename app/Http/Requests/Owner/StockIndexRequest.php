<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class StockIndexRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'filter' => ['nullable', Rule::in(['low', 'out'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
