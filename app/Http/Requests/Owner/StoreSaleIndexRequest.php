<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class StoreSaleIndexRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'method' => ['nullable', Rule::in(['cash', 'transfer'])],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'all' => ['nullable', 'boolean'],
            'sort' => ['nullable', Rule::in(['created_at', 'total'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
