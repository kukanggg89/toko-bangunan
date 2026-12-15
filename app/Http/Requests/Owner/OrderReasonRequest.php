<?php

namespace App\Http\Requests\Owner;

class OrderReasonRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('reason'))) {
            $this->merge(['reason' => trim($this->input('reason'))]);
        }
    }

    public function rules(): array
    {
        return [
            'reason' => ['required', 'string', 'min:3', 'max:255'],
        ];
    }

    public function messages(): array
    {
        return [
            'reason.required' => 'Tulis alasannya dulu.',
            'reason.min' => 'Alasan terlalu singkat.',
            'reason.max' => 'Alasan maksimal 255 karakter.',
        ];
    }
}
