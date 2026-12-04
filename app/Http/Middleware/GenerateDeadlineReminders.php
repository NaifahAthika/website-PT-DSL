<?php

namespace App\Http\Middleware;

use App\Auth\DemoUser;
use App\Services\Kms\NotificationService;
use App\Services\Kms\TaskService;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Membuat notifikasi "tenggat mendekat" (F-13) saat pegawai membuka modul.
 * Dilakukan saat request (bukan scheduler) karena belum ada database/queue.
 */
class GenerateDeadlineReminders
{
    public function __construct(
        private readonly NotificationService $notifications,
        private readonly TaskService $tasks,
    ) {}

    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user instanceof DemoUser && $user->isPegawai() && $request->isMethod('GET')) {
            $this->notifications->generateDeadlineReminders($user, $this->tasks);
        }

        return $next($request);
    }
}
