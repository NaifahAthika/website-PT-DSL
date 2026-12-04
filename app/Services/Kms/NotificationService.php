<?php

namespace App\Services\Kms;

use App\Auth\DemoUser;
use Carbon\Carbon;
use Illuminate\Support\Collection;

/**
 * Notifikasi dalam aplikasi (F-13): tugas baru, komentar, mention,
 * perubahan status, dan tenggat yang mendekat.
 */
class NotificationService
{
    public const TYPES = [
        'task_assigned' => ['icon' => 'clipboard', 'label' => 'Tugas baru'],
        'mentioned' => ['icon' => 'at', 'label' => 'Mention'],
        'commented' => ['icon' => 'chat', 'label' => 'Komentar'],
        'status_changed' => ['icon' => 'arrows', 'label' => 'Status'],
        'deadline' => ['icon' => 'clock', 'label' => 'Tenggat'],
    ];

    public function __construct(private readonly DemoStore $store) {}

    public function notify(int $userId, string $type, int $taskId, ?int $actorId, string $message, array $extra = []): void
    {
        $this->store->insert('notifications', [
            'user_id' => $userId,
            'type' => $type,
            'data' => ['task_id' => $taskId, 'actor_id' => $actorId, 'message' => $message] + $extra,
            'read_at' => null,
            'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    /** Kirim ke banyak penerima sekaligus, kecuali pelaku */
    public function notifyMany(iterable $userIds, string $type, int $taskId, ?int $actorId, string $message): void
    {
        $this->store->transaction(function () use ($userIds, $type, $taskId, $actorId, $message) {
            foreach (collect($userIds)->unique()->reject(fn ($id) => $id === $actorId) as $userId) {
                $this->notify((int) $userId, $type, $taskId, $actorId, $message);
            }
        });
    }

    public function forUser(DemoUser $user): Collection
    {
        return $this->store->table('notifications')
            ->where('user_id', $user->id)
            ->sortByDesc(fn ($n) => [$n['created_at'], $n['id']])
            ->map(fn ($n) => $n + [
                'time' => Carbon::parse($n['created_at']),
                'meta' => self::TYPES[$n['type']] ?? ['icon' => 'bell', 'label' => 'Info'],
            ])
            ->values();
    }

    public function unreadCount(DemoUser $user): int
    {
        return $this->store->table('notifications')->where('user_id', $user->id)->whereNull('read_at')->count();
    }

    public function find(DemoUser $user, int $id): ?array
    {
        $row = $this->store->find('notifications', $id);

        return $row && (int) $row['user_id'] === (int) $user->id ? $row : null;
    }

    public function markRead(int $id): void
    {
        $this->store->update('notifications', $id, ['read_at' => now()->format('Y-m-d H:i:s')]);
    }

    public function markAllRead(DemoUser $user): void
    {
        $this->store->transaction(function () use ($user) {
            foreach ($this->store->table('notifications')->where('user_id', $user->id)->whereNull('read_at') as $n) {
                $this->markRead($n['id']);
            }
        });
    }

    /**
     * Buat pengingat untuk tugas milik $user yang belum selesai dan tenggatnya
     * ≤ N hari lagi (termasuk yang sudah lewat). Satu pengingat per tugas per tanggal tenggat.
     */
    public function generateDeadlineReminders(DemoUser $user, TaskService $tasks): void
    {
        $limit = now()->startOfDay()->addDays(config('kms.deadline_reminder_days', 1));

        $due = $tasks->assignedTo($user)->filter(
            fn ($t) => $t['status'] !== TaskStatus::Completed && $t['due'] && $t['due']->lte($limit),
        );

        if ($due->isEmpty()) {
            return;
        }

        $this->store->transaction(function () use ($due, $user) {
            $existing = $this->store->table('notifications')
                ->where('user_id', $user->id)->where('type', 'deadline')
                ->map(fn ($n) => $n['data']['task_id'].'|'.($n['data']['due_date'] ?? ''))
                ->all();

            foreach ($due as $task) {
                $key = $task['id'].'|'.$task['due_date'];

                if (in_array($key, $existing, true)) {
                    continue;
                }

                $days = (int) now()->startOfDay()->diffInDays($task['due'], false);
                $when = match (true) {
                    $days < 0 => 'sudah lewat '.abs($days).' hari',
                    $days === 0 => 'jatuh tempo hari ini',
                    default => "tinggal {$days} hari",
                };

                $this->notify($user->id, 'deadline', $task['id'], null, "Tenggat tugas {$task['title']} {$when}", ['due_date' => $task['due_date']]);
            }
        });
    }
}
