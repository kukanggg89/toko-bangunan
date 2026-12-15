<?php

namespace App\Http\Requests\Owner;

use Illuminate\Validation\Rule;

class CategoryRequest extends OwnerRequest
{
    protected function prepareForValidation(): void
    {
        if (is_string($this->input('name'))) {
            $this->merge(['name' => preg_replace('/\s+/', ' ', trim($this->input('name')))]);
        }
    }

    public function rules(): array
    {
        $id = $this->route('id');

        return [
            'name' => ['required', 'string', 'max:100', Rule::unique('categories', 'name')->ignore(is_numeric($id) ? (int) $id : null)],
        ];
    }

    public function messages(): array
    {
        return [
            'name.required' => 'Nama kategori wajib diisi.',
            'name.unique' => 'Nama ini sudah dipakai kategori lain.',
        ];
    }
}
