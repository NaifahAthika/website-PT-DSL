<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Beranda workspace: ringkasan jumlah tugas per status & tenggat terdekat (per peran). */
class BerandaController extends Controller
{
    public function __invoke(Request $request, TaskService $tasks): View
    {
        $user = $request->user();
        $visible = $tasks->visibleTo($user);

        return view('kms.personalisasi.beranda', [
            'counts' => $tasks->countByStatus($visible),
            'upcoming' => $visible->filter(fn ($t) => $t['status'] !== TaskStatus::Completed)->take(6)->values(),
            'toReview' => $user->isSupervisor() ? $visible->filter(fn ($t) => $t['status'] === TaskStatus::UnderReview)->values() : collect(),
            'overdue' => $visible->where('is_overdue', true)->count(),
        ]);
    }
}
