<?php

namespace App\Http\Requests\Owner;

class PaymentSettingsRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['bank_name', 'bank_account_number', 'bank_account_holder'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'bank_name' => ['required', 'string', 'max:40'],
            'bank_account_number' => ['required', 'string', 'max:24', 'regex:/^[\d\s-]{6,24}$/'],
            'bank_account_holder' => ['required', 'string', 'max:80'],
            'payment_deadline_hours' => ['required', 'integer', 'min:1', 'max:72'],
        ];
    }

    public function messages(): array
    {
        return [
            'bank_name.required' => 'Nama bank wajib diisi.',
            'bank_account_number.required' => 'Isi nomor rekening, hanya angka.',
            'bank_account_number.regex' => 'Isi nomor rekening, hanya angka.',
            'bank_account_holder.required' => 'Nama pemilik rekening wajib diisi.',
            'payment_deadline_hours.required' => 'Isi 1 sampai 72 jam.',
            'payment_deadline_hours.integer' => 'Isi 1 sampai 72 jam.',
            'payment_deadline_hours.min' => 'Isi 1 sampai 72 jam.',
            'payment_deadline_hours.max' => 'Isi 1 sampai 72 jam.',
        ];
    }
}
