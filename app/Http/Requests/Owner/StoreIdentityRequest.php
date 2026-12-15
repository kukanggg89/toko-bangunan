<?php

namespace App\Http\Requests\Owner;

use App\Rules\PhoneNumber;
use Illuminate\Contracts\Validation\Validator;

class StoreIdentityRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        $merge = [];
        foreach (['store_name', 'store_phone', 'store_address', 'opening_hours'] as $field) {
            if (is_string($this->input($field))) {
                $merge[$field] = trim($this->input($field));
            }
        }
        $this->merge($merge);
    }

    public function rules(): array
    {
        return [
            'store_name' => ['required', 'string', 'max:80'],
            'store_phone' => ['required', 'string', 'max:20', new PhoneNumber],
            'store_address' => ['required', 'string', 'max:255'],
            'opening_hours' => ['nullable', 'string', 'max:80'],
        ];
    }

    public function withValidator(Validator $validator): void
    {
        $validator->after(function (Validator $validator): void {
            $phone = $this->input('store_phone');
            if (is_string($phone) && preg_match('/^0\d{8,13}$/', preg_replace('/[\s-]/', '', $phone)) !== 1) {
                $validator->errors()->add('store_phone', 'Nomor diawali 0, 9 sampai 14 angka.');
            }
        });
    }

    public function messages(): array
    {
        return [
            'store_name.required' => 'Nama toko wajib diisi.',
            'store_phone.required' => 'Nomor telepon wajib diisi.',
            'store_address.required' => 'Alamat toko wajib diisi.',
        ];
    }
}
