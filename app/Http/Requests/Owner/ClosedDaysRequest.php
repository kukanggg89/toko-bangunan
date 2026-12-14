<?php

namespace App\Http\Requests\Owner;

use Illuminate\Contracts\Validation\Validator;

class ClosedDaysRequest extends OwnerRequest
{
    public function rules(): array
    {
        return [
            'closed_days' => ['nullable', 'array', 'max:6'],
            'closed_days.*' => ['integer', 'min:0', 'max:6', 'distinct'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            if (count($this->input('closed_days', []) ?: []) >= 7) {
                $validator->errors()->add('closed_days', 'Sisakan minimal satu hari buka.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'closed_days.max' => 'Sisakan minimal satu hari buka.',
        ];
    }
}
