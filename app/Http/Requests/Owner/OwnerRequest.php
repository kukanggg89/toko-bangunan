<?php

namespace App\Http\Requests\Owner;

use Illuminate\Foundation\Http\FormRequest;

abstract class OwnerRequest extends FormRequest
{
    public function authorize(): bool
    {
        return $this->user()?->isOwner() === true;
    }
}
