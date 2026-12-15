<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class ProductIndexRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'category_id' => ['nullable', 'integer', Rule::exists('categories', 'id')],
            'status' => ['nullable', Rule::in(['active', 'inactive'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
