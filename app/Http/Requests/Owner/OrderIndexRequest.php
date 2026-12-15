<?php

namespace App\Http\Requests\Owner;

use App\Enums\FulfillmentMethod;
use App\Enums\OrderStatus;
use Illuminate\Validation\Rule;

class OrderIndexRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'status' => ['nullable', Rule::enum(OrderStatus::class)],
            'method' => ['nullable', Rule::enum(FulfillmentMethod::class)],
            'from' => ['nullable', 'date_format:Y-m-d'],
            'to' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:from'],
            'sort' => ['nullable', Rule::in(['created_at', 'total'])],
            'dir' => ['nullable', Rule::in(['asc', 'desc'])],
            'page' => ['nullable', 'integer', 'min:1', 'max:100000'],
        ];
    }
}
