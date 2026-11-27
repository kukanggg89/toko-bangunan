<?php

namespace App\Services;

use App\Data\DemoStore;
use Carbon\Carbon;
use Illuminate\Support\Facades\Session;

class AuthService
{
    public function __construct(private DemoStore $store) {}

    public function currentUser(): ?array
    {
        $userId = Session::get('demo_user_id');
        if (! $userId) {
            return null;
        }

        $data = $this->store->read();
        foreach ($data['users'] as $user) {
            if ((int) $user['id'] === (int) $userId && ! empty($user['is_active'])) {
                return $user;
            }
        }

        Session::forget('demo_user_id');

        return null;
    }

    public function currentUserId(): int
    {
        return (int) ($this->currentUser()['id'] ?? 0);
    }

    public function attemptLogin(string $identifier, string $password): ?array
    {
        $needle = mb_strtolower(trim($identifier));
        $data = $this->store->read();

        foreach ($data['users'] as $user) {
            if (empty($user['is_active'])) {
                continue;
            }

            $matchesUsername = isset($user['username']) && mb_strtolower((string) $user['username']) === $needle;
            $matchesEmail = mb_strtolower((string) $user['email']) === $needle;

            if (($matchesUsername || $matchesEmail) && hash_equals((string) $user['password'], $password)) {
                Session::regenerate();
                Session::put('demo_user_id', (int) $user['id']);

                return $user;
            }
        }

        return null;
    }

    public function registerBuyer(array $input): array
    {
        $email = mb_strtolower(trim($input['email']));

        $created = $this->store->transaction(function (array &$data) use ($input, $email): array {
            foreach ($data['users'] as $existing) {
                if (mb_strtolower((string) $existing['email']) === $email) {
                    return ['error' => 'Email sudah terdaftar. Silakan masuk dengan akun tersebut.'];
                }
            }

            $user = [
                'id' => $this->store->nextId($data['users']),
                'username' => explode('@', $email)[0],
                'name' => trim($input['name']),
                'email' => $email,
                'phone' => trim($input['phone']),
                'password' => $input['password'],
                'role' => 'buyer',
                'is_active' => true,
                'created_at' => Carbon::now('Asia/Jakarta')->toIso8601String(),
            ];

            $data['users'][] = $user;

            return ['user' => $user];
        });

        if (isset($created['user'])) {
            Session::regenerate();
            Session::put('demo_user_id', (int) $created['user']['id']);
        }

        return $created;
    }

    public function logout(): void
    {
        Session::forget('demo_user_id');
        Session::invalidate();
        Session::regenerateToken();
    }

    public function isOwner(?array $user = null): bool
    {
        $target = $user ?? $this->currentUser();

        return $target !== null && ($target['role'] ?? null) === 'owner';
    }
}
