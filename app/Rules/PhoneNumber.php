<?php

namespace App\Rules;

use Closure;
use Illuminate\Contracts\Validation\ValidationRule;

class PhoneNumber implements ValidationRule
{
    public function validate(string $attribute, mixed $value, Closure $fail): void
    {
        if (! is_string($value) || preg_match('/^[0-9+\-\s]{8,20}$/', $value) !== 1) {
            $fail('Nomor HP belum benar. Contoh: 0812 3456 7890.');
        }
    }
}
