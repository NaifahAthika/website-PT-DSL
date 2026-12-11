<?php

namespace App\Services\Kms;

use App\Models\Category;
use App\Models\KnowledgeArticle;
use App\Models\User;
use Illuminate\Support\Collection;

/**
 * Data master: pengguna (Data Pegawai, F-02), kategori tugas, dan daftar
 * artikel panduan (SOP) dari repositori Kodifikasi.
 */
class Directory
{
    /* ------------------------------------------------------------ pengguna */

    /** @return Collection<int, User> */
    public function users(): Collection
    {
        return User::orderBy('id')->get()->toBase();
    }

    public function user(?int $id): ?User
    {
        return $id ? User::find($id) : null;
    }

    /** Pegawai aktif yang dapat diberi tugas (F-04) */
    public function assignablePegawai(): Collection
    {
        return $this->users()->filter(fn (User $u) => $u->isPegawai() && $u->is_active)->sortBy('name')->values();
    }

    public function supervisors(): Collection
    {
        return $this->users()->filter(fn (User $u) => $u->isSupervisor() && $u->is_active)->values();
    }

    public function emailTaken(string $email, ?int $exceptId = null): bool
    {
        return User::where('email', mb_strtolower(trim($email)))
            ->when($exceptId, fn ($q) => $q->whereKeyNot($exceptId))
            ->exists();
    }

    public function createUser(array $data): User
    {
        return User::create([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'password' => $data['password'], // di-hash oleh cast 'hashed'
            'role' => $data['role'],
            'position' => $data['position'],
            'is_active' => true,
        ]);
    }

    public function updateUser(int $id, array $data): void
    {
        $user = User::findOrFail($id);
        $user->fill([
            'name' => $data['name'],
            'email' => mb_strtolower(trim($data['email'])),
            'role' => $data['role'],
            'position' => $data['position'],
        ]);

        if (! empty($data['password'])) {
            $user->password = $data['password'];
            $user->remember_token = null;
        }

        $user->save();
    }

    public function setActive(int $id, bool $active): void
    {
        $user = User::findOrFail($id);
        $user->is_active = $active;

        // Menonaktifkan juga mencabut token "ingat saya" agar sesi lama tidak bisa dipakai lagi
        if (! $active) {
            $user->remember_token = null;
        }

        $user->save();
    }

    /* ------------------------------------------------------ kategori & SOP */

    /** Kategori tugas = kategori tingkat atas pada tabel bersama `categories` */
    public function categories(): Collection
    {
        return Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name'])
            ->map(fn (Category $c) => ['id' => $c->id, 'name' => $c->name]);
    }

    public function category(?int $id): ?array
    {
        $category = $id ? Category::find($id, ['id', 'name']) : null;

        return $category ? ['id' => $category->id, 'name' => $category->name] : null;
    }

    /**
     * Artikel Terbit dari repositori Kodifikasi yang dapat dipilih sebagai panduan kerja.
     * 'code' = jenis · kategori (tampil di form & detail tugas).
     */
    public function sopArticles(): Collection
    {
        return $this->articleRows(KnowledgeArticle::published());
    }

    /** Artikel tertaut pada tugas (tetap tampil walau statusnya sudah tidak Terbit) */
    public function articles(array $ids): Collection
    {
        return $this->articleRows(KnowledgeArticle::whereKey($ids));
    }

    private function articleRows($query): Collection
    {
        return $query->with('category:id,name')->orderBy('title')->get()
            ->map(fn (KnowledgeArticle $a) => [
                'id' => $a->id,
                'title' => $a->title,
                'code' => $a->type.' · '.$a->category?->name,
            ]);
    }
}
