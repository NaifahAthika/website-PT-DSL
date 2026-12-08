<?php

namespace App\Policies;

use App\Models\Document;
use App\Models\User;

/**
 * Arsip & versi dokumen (F-04, F-05, UC-03, UC-10, UC-11).
 * Semua pengguna aktif boleh melihat/mengunduh (NF-02 sudah dijaga middleware login);
 * unggah, ubah, versi baru, dan hapus khusus Administrator/Knowledge Manager.
 */
class DocumentPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function view(User $user, Document $document): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    /** Termasuk mengunggah versi baru */
    public function update(User $user, Document $document): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Document $document): bool
    {
        return $user->isAdmin();
    }
}
