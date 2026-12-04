<?php

namespace App\Auth;

use App\Services\Kms\DemoStore;
use Illuminate\Contracts\Auth\Authenticatable;
use Illuminate\Contracts\Auth\UserProvider;
use Illuminate\Contracts\Hashing\Hasher;

/**
 * Provider login sementara: akun diambil dari database placeholder (JSON),
 * bukan tabel MySQL. Kata sandi diverifikasi dengan hash (NF-01) dan akun
 * yang dinonaktifkan Supervisor tidak dapat masuk / langsung keluar (F-02).
 *
 * Aktif bila AUTH_USER_DRIVER=kms-demo (default). Setelah database siap,
 * ganti ke AUTH_USER_DRIVER=eloquent.
 */
class DemoUserProvider implements UserProvider
{
    public function __construct(
        private readonly DemoStore $store,
        private readonly Hasher $hasher,
    ) {}

    public function retrieveById($identifier): ?Authenticatable
    {
        $row = $this->store->find('users', $identifier);

        return $row && $row['is_active'] ? new DemoUser($row) : null;
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        $user = $this->retrieveById($identifier);

        return $user && $user->getRememberToken() && hash_equals($user->getRememberToken(), (string) $token) ? $user : null;
    }

    public function updateRememberToken(Authenticatable $user, $token): void
    {
        $this->store->update('users', (int) $user->getAuthIdentifier(), ['remember_token' => $token]);
    }

    public function retrieveByCredentials(array $credentials): ?Authenticatable
    {
        $email = mb_strtolower(trim((string) ($credentials['email'] ?? '')));

        if ($email === '') {
            return null;
        }

        $row = $this->store->table('users')->first(fn ($u) => mb_strtolower($u['email']) === $email);

        return $row ? new DemoUser($row) : null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return $user->is_active
            && $this->hasher->check((string) ($credentials['password'] ?? ''), $user->getAuthPassword());
    }

    public function rehashPasswordIfRequired(Authenticatable $user, array $credentials, bool $force = false): void
    {
        if ($force || $this->hasher->needsRehash($user->getAuthPassword())) {
            $this->store->update('users', (int) $user->getAuthIdentifier(), [
                'password' => $this->hasher->make($credentials['password']),
            ]);
        }
    }
}
