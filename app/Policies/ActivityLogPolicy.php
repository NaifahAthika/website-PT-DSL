<?php

namespace App\Policies;

use App\Models\User;

/**
 * Log aktivitas & laporan rekapitulasi repositori (NF-06, F-14, UC-16):
 * hanya Administrator/Knowledge Manager yang dapat melihat dan mengunduhnya.
 */
class ActivityLogPolicy
{
    public function viewAny(User $user): bool
    {
        return $user->isAdmin();
    }
}
