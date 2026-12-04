<?php

namespace App\Auth;

use Illuminate\Auth\GenericUser;

/**
 * Pengguna dari database placeholder (config/kms.php → storage JSON).
 * Kolom mengikuti ERD: id, name, email, password, role, position, is_active.
 *
 * @property-read int $id
 * @property-read string $name
 * @property-read string $email
 * @property-read string $role
 * @property-read string $position
 * @property-read bool $is_active
 */
class DemoUser extends GenericUser
{
    public const SUPERVISOR = 'supervisor';

    public const PEGAWAI = 'pegawai';

    public function isSupervisor(): bool
    {
        return $this->role === self::SUPERVISOR;
    }

    public function isPegawai(): bool
    {
        return $this->role === self::PEGAWAI;
    }

    public function roleLabel(): string
    {
        return $this->isSupervisor() ? 'Supervisor' : 'Pegawai';
    }

    public function firstName(): string
    {
        return strtok($this->name, ' ');
    }

    public function initials(): string
    {
        return collect(explode(' ', $this->name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
    }

    public function toArray(): array
    {
        return $this->attributes;
    }
}
