<?php

namespace App\Services;

use App\Models\User;
use Illuminate\Support\Facades\Auth;
use Illuminate\Support\Facades\Session;

class AuthService
{
    public function currentUser(): ?User
    {
        $user = Auth::user();

        if ($user !== null && ! $user->is_active) {
            $this->logout();

            return null;
        }

        return $user;
    }

    public function currentUserId(): int
    {
        return (int) $this->currentUser()?->id;
    }

    public function attemptLogin(string $email, string $password, bool $remember): ?User
    {
        $credentials = [
            'email' => mb_strtolower(trim($email)),
            'password' => $password,
            'is_active' => true,
        ];

        if (! Auth::attempt($credentials, $remember)) {
            return null;
        }

        Session::regenerate();

        return Auth::user();
    }

    public function registerBuyer(array $input): User
    {
        $user = User::create([
            'name' => trim($input['name']),
            'email' => mb_strtolower(trim($input['email'])),
            'phone' => trim($input['phone']),
            'password' => $input['password'],
        ]);

        Auth::login($user);
        Session::regenerate();

        return $user;
    }

    public function logout(): void
    {
        Auth::logout();
        Session::invalidate();
        Session::regenerateToken();
    }

    public function isOwner(?User $user = null): bool
    {
        return ($user ?? $this->currentUser())?->role === 'owner';
    }
}
