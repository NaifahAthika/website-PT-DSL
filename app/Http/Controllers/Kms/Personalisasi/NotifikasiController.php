<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\NotificationService;
use App\Services\Kms\TaskService;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Notifikasi dalam aplikasi — F-13 */
class NotifikasiController extends Controller
{
    public function __construct(private readonly NotificationService $notifications) {}

    public function index(Request $request): View
    {
        return view('kms.personalisasi.notifikasi', [
            'notifications' => $this->notifications->forUser($request->user()),
        ]);
    }

    /** Tandai dibaca lalu buka tugas terkait */
    public function open(Request $request, TaskService $tasks, int $notification): RedirectResponse
    {
        $row = $this->notifications->find($request->user(), $notification) ?? abort(404);
        $this->notifications->markRead($row['id']);

        $task = $tasks->find((int) ($row['data']['task_id'] ?? 0));

        return $task && $tasks->canView($request->user(), $task)
            ? to_route('kms.personalisasi.tugas.show', $task['id'])
            : to_route('kms.personalisasi.notifikasi.index')->with('status', 'Tugas terkait sudah tidak tersedia.');
    }

    public function readAll(Request $request): RedirectResponse
    {
        $this->notifications->markAllRead($request->user());

        return back()->with('status', 'Semua notifikasi ditandai sudah dibaca.');
    }
}
