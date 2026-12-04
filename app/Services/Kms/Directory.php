<?php

namespace App\Services\Kms;

use App\Auth\DemoUser;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Hash;

/**
 * Data master: pengguna (Data Pegawai, F-02), kategori, dan daftar SOP
 * (placeholder dari modul Kodifikasi).
 */
class Directory
{
    public function __construct(private readonly DemoStore $store) {}

    /* ------------------------------------------------------------ pengguna */

    /** @return Collection<int, DemoUser> */
    public function users(): Collection
    {
        return $this->store->table('users')->map(fn ($row) => new DemoUser($row))->values();
    }

    public function user(?int $id): ?DemoUser
    {
        $row = $this->store->find('users', $id);

        return $row ? new DemoUser($row) : null;
    }

    /** Pegawai aktif yang dapat diberi tugas (F-04) */
    public function assignablePegawai(): Collection
    {
        return $this->users()->filter(fn (DemoUser $u) => $u->isPegawai() && $u->is_active)->sortBy('name')->values();
    }

    public function supervisors(): Collection
    {
        return $this->users()->filter(fn (DemoUser $u) => $u->isSupervisor() && $u->is_active)->values();
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        $email = mb_strtolower(trim($email));

        return $this->store->table('users')->contains(fn ($u) => mb_strtolower($u['email']) === $email && (int) $u['id'] !== $exceptId);
    }

    public function createUser(array $data): DemoUser
    {
        $row = $this->store->insert('users', [
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'password' => Hash::make($data['password']),
            'role' => $data['role'],
            'position' => $data['position'],
            'is_active' => true,
            'remember_token' => null,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);

        return new DemoUser($row);
    }

    public function updateUser(int $id, array $data): void
    {
        $changes = [
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'role' => $data['role'],
            'position' => $data['position'],
        ];

        if (! empty($data['password'])) {
            $changes['password'] = Hash::make($data['password']);
            $changes['remember_token'] = null;
        }

        $this->store->update('users', $id, $changes);
    }

    public function setActive(int $id, bool $active): void
    {
        // Menonaktifkan juga mencabut token "ingat saya" agar sesi lama tidak bisa dipakai lagi
        $this->store->update('users', $id, ['is_active' => $active] + ($active ? [] : ['remember_token' => null]));
    }

    /* ------------------------------------------------------ kategori & SOP */

    public function categories(): Collection
    {
        return $this->store->table('categories')->sortBy('name')->values();
    }

    public function category(?int $id): ?array
    {
        return $this->store->find('categories', $id);
    }

    /** Daftar artikel/SOP dari repositori Kodifikasi (sementara: contoh di config/kms.php) */
    public function sopArticles(): Collection
    {
        return $this->store->table('sop_articles')->sortBy('code')->values();
    }
}
