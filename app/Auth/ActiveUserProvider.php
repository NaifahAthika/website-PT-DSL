<?php

namespace App\Auth;

use Illuminate\Auth\EloquentUserProvider;
use Illuminate\Contracts\Auth\Authenticatable;

/**
 * Provider login dari tabel `users` (Eloquent) yang hanya menerima akun aktif.
 * Akun yang dinonaktifkan (users.is_active = false) tidak dapat masuk, dan sesi
 * yang sedang berjalan langsung berakhir pada request berikutnya (F-02, NF-01).
 */
class ActiveUserProvider extends EloquentUserProvider
{
    public function retrieveById($identifier): ?Authenticatable
    {
        $user = parent::retrieveById($identifier);

        return $user?->is_active ? $user : null;
    }

    public function retrieveByToken($identifier, $token): ?Authenticatable
    {
        $user = parent::retrieveByToken($identifier, $token);

        return $user?->is_active ? $user : null;
    }

    public function validateCredentials(Authenticatable $user, array $credentials): bool
    {
        return $user->is_active && parent::validateCredentials($user, $credentials);
    }
}
