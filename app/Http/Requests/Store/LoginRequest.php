<?php

namespace App\Http\Requests\Store;

use App\Models\User;
use App\Services\AuthService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Facades\RateLimiter;
use Illuminate\Validation\ValidationException;

class LoginRequest extends FormRequest
{
    private const MAX_ATTEMPTS = 10;

    public function authorize(): bool
    {
        return true;
    }

    public function rules(): array
    {
        return [
            'email' => ['required', 'string', 'email', 'max:150'],
            'password' => ['required', 'string', 'max:100'],
            'remember' => ['nullable', 'boolean'],
        ];
    }

    public function messages(): array
    {
        return [
            'email.required' => 'Masukkan email Anda.',
            'email.email' => 'Format email belum benar.',
            'password.required' => 'Masukkan kata sandi Anda.',
        ];
    }

    public function authenticate(AuthService $authService): User
    {
        $this->ensureIsNotRateLimited();

        $user = $authService->attemptLogin(
            (string) $this->validated('email'),
            (string) $this->validated('password'),
            $this->boolean('remember'),
        );

        if ($user === null) {
            RateLimiter::hit($this->throttleKey(), 60);

            throw ValidationException::withMessages(['email' => 'Email atau kata sandi tidak cocok.']);
        }

        RateLimiter::clear($this->throttleKey());

        return $user;
    }

    private function ensureIsNotRateLimited(): void
    {
        if (! RateLimiter::tooManyAttempts($this->throttleKey(), self::MAX_ATTEMPTS)) {
            return;
        }

        throw ValidationException::withMessages([
            'email' => 'Terlalu banyak percobaan masuk. Coba lagi dalam '.RateLimiter::availableIn($this->throttleKey()).' detik.',
        ]);
    }

    private function throttleKey(): string
    {
        return 'login:'.$this->ip();
    }
}
