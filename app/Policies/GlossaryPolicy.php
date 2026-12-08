<?php

namespace App\Policies;

use App\Models\Glossary;
use App\Models\User;

/** Glosarium (F-10, UC-04, UC-14): semua pengguna membaca; kelola khusus Administrator/Knowledge Manager. */
class GlossaryPolicy
{
    public function viewAny(User $user): bool
    {
        return true;
    }

    public function create(User $user): bool
    {
        return $user->isAdmin();
    }

    public function update(User $user, Glossary $glossary): bool
    {
        return $user->isAdmin();
    }

    public function delete(User $user, Glossary $glossary): bool
    {
        return $user->isAdmin();
    }
}
