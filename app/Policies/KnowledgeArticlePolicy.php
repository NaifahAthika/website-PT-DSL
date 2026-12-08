<?php

namespace App\Policies;

use App\Models\KnowledgeArticle as Article;
use App\Models\User;

/**
 * Artikel pengetahuan (F-06, F-07, F-08, F-11; UC-05, UC-06, UC-12, UC-13).
 * - Admin/Knowledge Manager: kelola semua artikel, terbitkan langsung, verifikasi (Terbitkan / Minta Revisi / Tolak).
 * - Pegawai & Supervisor (hak sama, keputusan A-01): baca artikel Terbit, tulis kontribusi,
 *   ubah kontribusinya sendiri saat Draf/Revisi, hapus Draf sendiri, ajukan ke verifikasi, beri umpan balik.
 * - Penulis selalu boleh melihat artikelnya sendiri (Kontribusi Saya); artikel internal orang lain tertutup.
 * - Ditolak bersifat final: tidak dapat diubah atau diajukan ulang (B-11).
 */
class KnowledgeArticlePolicy
{
    public function viewAny(User $user): bool
    {
        return true; // daftar disaring per peran di controller
    }

    public function view(User $user, Article $article): bool
    {
        return $article->status === Article::STATUS_TERBIT
            || $user->isAdmin()
            || $this->isAuthor($user, $article);
    }

    /** Tulis artikel: Admin langsung, pengguna lain sebagai kontribusi (UC-05) */
    public function create(User $user): bool
    {
        return true; // pengguna sudah dipastikan aktif oleh ResolveRepositoryUser
    }

    public function update(User $user, Article $article): bool
    {
        if ($user->isAdmin()) {
            return $article->status !== Article::STATUS_DITOLAK;
        }

        return $this->isAuthor($user, $article)
            && in_array($article->status, [Article::STATUS_DRAF, Article::STATUS_REVISI], true);
    }

    public function delete(User $user, Article $article): bool
    {
        return $user->isAdmin()
            || ($this->isAuthor($user, $article) && $article->status === Article::STATUS_DRAF);
    }

    /** Ajukan ke antrean verifikasi: dari Draf atau Revisi */
    public function submit(User $user, Article $article): bool
    {
        return ($user->isAdmin() || $this->isAuthor($user, $article))
            && in_array($article->status, [Article::STATUS_DRAF, Article::STATUS_REVISI], true);
    }

    /** Terbitkan langsung tanpa antrean (khusus Admin) */
    public function publish(User $user, Article $article): bool
    {
        return $user->isAdmin()
            && in_array($article->status, [Article::STATUS_DRAF, Article::STATUS_REVISI], true);
    }

    /** Keputusan verifikasi atas artikel yang Menunggu Verifikasi (khusus Admin) */
    public function verify(User $user, Article $article): bool
    {
        return $user->isAdmin() && $article->status === Article::STATUS_MENUNGGU;
    }

    /** Umpan balik hanya untuk artikel Terbit (F-11) */
    public function feedback(User $user, Article $article): bool
    {
        return $article->status === Article::STATUS_TERBIT;
    }

    private function isAuthor(User $user, Article $article): bool
    {
        return $article->author_id === $user->id;
    }
}
