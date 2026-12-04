<?php

namespace App\Services\Kms;

use App\Auth\DemoUser;
use Carbon\Carbon;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Logika inti Penugasan Kerja (KMS Strategi Personalisasi):
 * CRUD tugas, aturan alur status per peran, catatan blok, komentar & mention,
 * lampiran, riwayat aktivitas, serta pemicu notifikasi.
 */
class TaskService
{
    /** Tipe blok Editor.js yang diizinkan (F-09) */
    public const BLOCK_TYPES = ['paragraph', 'header', 'list', 'checklist', 'warning', 'delimiter'];

    public function __construct(
        private readonly DemoStore $store,
        private readonly Directory $directory,
        private readonly NotificationService $notifications,
    ) {}

    /* =====================================================================
     | Membaca tugas
     * ===================================================================== */

    /** Semua tugas, sudah dilengkapi relasi (kategori, penerima, pembuat, dsb.) */
    public function all(): Collection
    {
        $assignees = $this->store->table('task_assignees')->groupBy('task_id');
        $links = $this->store->table('task_knowledge_links')->groupBy('task_id');
        $users = $this->directory->users()->keyBy('id');
        $categories = $this->store->table('categories')->keyBy('id');

        return $this->store->table('tasks')
            ->map(fn ($row) => $this->present($row, $assignees, $links, $users, $categories))
            ->sortBy(fn ($t) => [$t['due_date'] ?? '9999-12-31', $t['priority']->rank(), $t['id']])
            ->values();
    }

    /** Tugas yang boleh dilihat: Supervisor → semua; Pegawai → tugas yang ditugaskan kepadanya */
    public function visibleTo(DemoUser $user): Collection
    {
        return $user->isSupervisor() ? $this->all() : $this->assignedTo($user);
    }

    public function assignedTo(DemoUser $user): Collection
    {
        return $this->all()->filter(fn ($t) => in_array((int) $user->id, $t['assignee_ids'], true))->values();
    }

    /** Halaman "Tugas Saya" (F-07): Supervisor → tugas yang ia buat; Pegawai → tugas yang ia terima */
    public function mine(DemoUser $user): Collection
    {
        return $user->isSupervisor()
            ? $this->all()->where('created_by', $user->id)->values()
            : $this->assignedTo($user);
    }

    public function find(int $id): ?array
    {
        return $this->all()->firstWhere('id', $id);
    }

    /** Ambil tugas untuk $user; 404 bila tidak ada, 403 bila bukan haknya */
    public function findForUser(DemoUser $user, int $id): array
    {
        $task = $this->find($id) ?? abort(404, 'Tugas tidak ditemukan.');

        abort_unless($this->canView($user, $task), 403, 'Anda tidak memiliki akses ke tugas ini.');

        return $task;
    }

    public function canView(DemoUser $user, array $task): bool
    {
        return $user->isSupervisor() || $this->isAssignee($user, $task);
    }

    public function isAssignee(DemoUser $user, array $task): bool
    {
        return in_array((int) $user->id, $task['assignee_ids'], true);
    }

    /**
     * Pencarian & filter (F-15): q, status, priority, category, assignee, deadline,
     * serta rentang tenggat from/to (dipakai laporan).
     */
    public function filter(Collection $tasks, array $f): Collection
    {
        $today = today();

        return $tasks
            ->when($f['q'] ?? null, fn ($c, $q) => $c->filter(
                fn ($t) => Str::contains(mb_strtolower($t['title'].' '.$t['instruction']), mb_strtolower(trim($q))),
            ))
            ->when($f['status'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => $t['status']->value === $v))
            ->when($f['priority'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => $t['priority']->value === $v))
            ->when($f['category'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => (int) $t['category_id'] === (int) $v))
            ->when($f['assignee'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => in_array((int) $v, $t['assignee_ids'], true)))
            ->when($f['deadline'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => match ($v) {
                'lewat' => $t['is_overdue'],
                'hari_ini' => $t['due']?->isSameDay($today),
                'minggu_ini' => $t['due']?->between($today->copy()->startOfWeek(), $today->copy()->endOfWeek()),
                'bulan_ini' => $t['due']?->isSameMonth($today),
                default => true,
            }))
            ->when($f['from'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => $t['due_date'] >= $v))
            ->when($f['to'] ?? null, fn ($c, $v) => $c->filter(fn ($t) => $t['due_date'] <= $v))
            ->values();
    }

    /** Jumlah tugas per status (kartu Beranda) */
    public function countByStatus(Collection $tasks): array
    {
        return collect(TaskStatus::cases())
            ->mapWithKeys(fn (TaskStatus $s) => [$s->value => $tasks->filter(fn ($t) => $t['status'] === $s)->count()])
            ->all();
    }

    /* =====================================================================
     | Membuat, mengubah, menghapus (F-03, F-04, F-05) — khusus Supervisor
     * ===================================================================== */

    public function create(DemoUser $by, array $data): array
    {
        $task = $this->store->transaction(function () use ($by, $data) {
            $now = now()->format('Y-m-d H:i:s');
            $task = $this->store->insert('tasks', [
                'title' => $data['title'],
                'instruction' => $data['instruction'] ?? '',
                'category_id' => (int) $data['category_id'],
                'priority' => $data['priority'],
                'status' => TaskStatus::Todo->value,
                'due_date' => $data['due_date'],
                'created_by' => (int) $by->id,
                'created_at' => $now,
                'updated_at' => $now,
            ]);

            $this->syncPivot('task_assignees', 'user_id', $task['id'], $data['assignees'] ?? []);
            $this->syncPivot('task_knowledge_links', 'article_id', $task['id'], $data['sop_ids'] ?? []);
            $this->log($by, $task['id'], null, TaskStatus::Todo->value, 'membuat tugas');

            $this->notifications->notifyMany(
                $data['assignees'] ?? [], 'task_assigned', $task['id'], (int) $by->id,
                "{$by->firstName()} memberikan tugas baru: {$task['title']}",
            );

            return $task;
        });

        return $this->find($task['id']);
    }

    public function update(DemoUser $by, int $id, array $data): void
    {
        $this->store->transaction(function () use ($by, $id, $data) {
            $before = $this->find($id);

            $this->store->update('tasks', $id, [
                'title' => $data['title'],
                'instruction' => $data['instruction'] ?? '',
                'category_id' => (int) $data['category_id'],
                'priority' => $data['priority'],
                'due_date' => $data['due_date'],
                'updated_at' => now()->format('Y-m-d H:i:s'),
            ]);

            $newAssignees = array_diff(array_map('intval', $data['assignees'] ?? []), $before['assignee_ids']);
            $this->syncPivot('task_assignees', 'user_id', $id, $data['assignees'] ?? []);
            $this->syncPivot('task_knowledge_links', 'article_id', $id, $data['sop_ids'] ?? []);
            $this->log($by, $id, null, null, 'memperbarui detail tugas');

            $this->notifications->notifyMany(
                $newAssignees, 'task_assigned', $id, (int) $by->id,
                "{$by->firstName()} memberikan tugas baru: {$data['title']}",
            );
        });
    }

    public function delete(int $id): void
    {
        $this->store->transaction(function () use ($id) {
            $disk = Storage::disk(config('kms.uploads.disk'));
            $disk->deleteDirectory(config('kms.uploads.directory').'/'.$id);

            $this->store->delete('tasks', $id);

            foreach (['task_assignees', 'task_knowledge_links', 'task_blocks', 'task_attachments', 'task_comments', 'task_activities'] as $table) {
                $this->store->deleteWhere($table, fn ($row) => (int) $row['task_id'] === $id);
            }

            $this->store->deleteWhere('notifications', fn ($n) => (int) ($n['data']['task_id'] ?? 0) === $id);
        });
    }

    /* =====================================================================
     | Alur status (F-08, F-11, NF-05)
     * ===================================================================== */

    /**
     * Status tujuan yang boleh dipilih $user untuk $task.
     *  - Pegawai (penerima): To-Do ⇄ In Progress, In Progress → Under Review. Tidak pernah → Completed.
     *  - Supervisor: Under Review → Completed (setujui) / In Progress (kembalikan, wajib catatan).
     *
     * @return TaskStatus[]
     */
    public function allowedTransitions(DemoUser $user, array $task): array
    {
        $from = $task['status'];

        if ($user->isSupervisor()) {
            return $from === TaskStatus::UnderReview ? [TaskStatus::Completed, TaskStatus::InProgress] : [];
        }

        if (! $this->isAssignee($user, $task)) {
            return [];
        }

        return match ($from) {
            TaskStatus::Todo => [TaskStatus::InProgress],
            TaskStatus::InProgress => [TaskStatus::Todo, TaskStatus::UnderReview],
            default => [],
        };
    }

    public function changeStatus(DemoUser $user, int $id, TaskStatus $to, ?string $note = null): array
    {
        return $this->store->transaction(function () use ($user, $id, $to, $note) {
            $task = $this->find($id) ?? throw new TaskTransitionException('Tugas tidak ditemukan.');
            $from = $task['status'];
            $note = trim((string) $note) ?: null;

            if ($from === $to) {
                return $task;
            }

            if (! in_array($to, $this->allowedTransitions($user, $task), true)) {
                throw new TaskTransitionException($this->denialMessage($user, $task, $to));
            }

            if ($user->isSupervisor() && $to === TaskStatus::InProgress && ! $note) {
                throw new TaskTransitionException('Catatan revisi wajib diisi jika tugas dikembalikan.', 'note');
            }

            $this->store->update('tasks', $id, ['status' => $to->value, 'updated_at' => now()->format('Y-m-d H:i:s')]);
            $this->log($user, $id, $from->value, $to->value, $note);

            $name = $user->firstName();
            [$recipients, $message] = match (true) {
                $to === TaskStatus::Completed => [$task['assignee_ids'], "Tugas {$task['title']} disetujui (Completed)"],
                $user->isSupervisor() => [$task['assignee_ids'], "Tugas {$task['title']} dikembalikan ke In Progress: {$note}"],
                $to === TaskStatus::UnderReview => [[$task['created_by'], ...$task['assignee_ids']], "{$name} mengajukan review: {$task['title']}"],
                $to === TaskStatus::InProgress => [[$task['created_by'], ...$task['assignee_ids']], "{$name} mulai mengerjakan: {$task['title']}"],
                default => [[$task['created_by'], ...$task['assignee_ids']], "{$name} memindahkan {$task['title']} ke {$to->label()}"],
            };
            $this->notifications->notifyMany($recipients, 'status_changed', $id, (int) $user->id, $message);

            return $this->find($id);
        });
    }

    private function denialMessage(DemoUser $user, array $task, TaskStatus $to): string
    {
        return match (true) {
            ! $user->isSupervisor() && $to === TaskStatus::Completed => 'Hanya Supervisor yang dapat menyetujui tugas menjadi Completed.',
            ! $user->isSupervisor() && ! $this->isAssignee($user, $task) => 'Anda bukan penerima tugas ini.',
            ! $user->isSupervisor() && $task['status'] === TaskStatus::UnderReview => 'Tugas sedang ditinjau Supervisor dan tidak dapat dipindahkan.',
            ! $user->isSupervisor() && $task['status'] === TaskStatus::Completed => 'Tugas yang sudah Completed tidak dapat diubah.',
            $user->isSupervisor() => 'Supervisor hanya dapat menyetujui atau mengembalikan tugas berstatus Under Review.',
            default => "Status tidak dapat diubah dari {$task['status']->label()} ke {$to->label()}.",
        };
    }

    /* =====================================================================
     | Catatan berbasis blok (F-09)
     * ===================================================================== */

    public function blocks(int $taskId): Collection
    {
        return $this->store->table('task_blocks')->where('task_id', $taskId)->sortBy('position')->values();
    }

    /** Format data Editor.js ({blocks: [{type, data}]}) */
    public function blocksForEditor(int $taskId): array
    {
        return ['blocks' => $this->blocks($taskId)->map(fn ($b) => ['type' => $b['type'], 'data' => $b['content']])->all()];
    }

    public function canEditBlocks(DemoUser $user, array $task): bool
    {
        return $user->isPegawai() && $this->isAssignee($user, $task) && $task['status'] !== TaskStatus::Completed;
    }

    public function saveBlocks(DemoUser $user, array $task, array $blocks): void
    {
        if (! $this->canEditBlocks($user, $task)) {
            throw new TaskTransitionException('Catatan hanya dapat diubah oleh penerima tugas selama tugas belum Completed.', 'blocks');
        }

        $clean = collect($blocks)
            ->filter(fn ($b) => is_array($b) && in_array($b['type'] ?? null, self::BLOCK_TYPES, true))
            ->take(200)
            ->map(fn ($b) => ['type' => $b['type'], 'content' => $this->sanitizeBlock($b['type'], (array) ($b['data'] ?? []))])
            ->values();

        $this->store->transaction(function () use ($user, $task, $clean) {
            $this->store->deleteWhere('task_blocks', fn ($b) => (int) $b['task_id'] === $task['id']);

            foreach ($clean as $position => $block) {
                $this->store->insert('task_blocks', [
                    'task_id' => $task['id'], 'user_id' => (int) $user->id, ...$block, 'position' => $position,
                ]);
            }
        });
    }

    private function sanitizeBlock(string $type, array $data): array
    {
        $text = fn ($v) => $this->cleanInline($v);

        return match ($type) {
            'paragraph' => ['text' => $text($data['text'] ?? '')],
            'header' => ['text' => $text($data['text'] ?? ''), 'level' => min(4, max(2, (int) ($data['level'] ?? 3)))],
            'list' => [
                'style' => ($data['style'] ?? '') === 'ordered' ? 'ordered' : 'unordered',
                'meta' => [],
                'items' => $this->sanitizeListItems($data['items'] ?? []),
            ],
            'checklist' => ['items' => collect($data['items'] ?? [])->take(100)->map(fn ($i) => [
                'text' => $text(is_array($i) ? ($i['text'] ?? '') : $i),
                'checked' => (bool) (is_array($i) ? ($i['checked'] ?? false) : false),
            ])->values()->all()],
            'warning' => ['title' => $text($data['title'] ?? ''), 'message' => $text($data['message'] ?? '')],
            default => [],
        };
    }

    private function sanitizeListItems(mixed $items, int $depth = 0): array
    {
        if (! is_array($items) || $depth > 4) {
            return [];
        }

        return collect($items)->take(100)->map(fn ($item) => [
            'content' => $this->cleanInline(is_array($item) ? ($item['content'] ?? '') : $item),
            'meta' => [],
            'items' => is_array($item) ? $this->sanitizeListItems($item['items'] ?? [], $depth + 1) : [],
        ])->values()->all();
    }

    /** Hanya izinkan format sebaris <b>, <i>, <br> tanpa atribut — mencegah XSS */
    private function cleanInline(mixed $value): string
    {
        $html = strip_tags(Str::limit((string) (is_scalar($value) ? $value : ''), 5000, ''), '<b><i><br>');

        return preg_replace('/<(\/?)(b|i|br)\b[^>]*>/i', '<$1$2>', $html);
    }

    /* =====================================================================
     | Komentar & mention (F-12)
     * ===================================================================== */

    /** Pengguna yang terlibat dalam tugas: pembuat, penerima, dan supervisor aktif */
    public function participants(array $task): Collection
    {
        return $this->directory->users()
            ->filter(fn (DemoUser $u) => $u->is_active && ($u->isSupervisor() || in_array((int) $u->id, $task['assignee_ids'], true) || (int) $u->id === (int) $task['created_by']))
            ->values();
    }

    public function comments(int $taskId): Collection
    {
        $users = $this->directory->users()->keyBy('id');

        return $this->store->table('task_comments')->where('task_id', $taskId)->sortBy('id')
            ->map(fn ($c) => $c + ['user' => $users[$c['user_id']] ?? null, 'time' => Carbon::parse($c['created_at'])])
            ->values();
    }

    public function addComment(DemoUser $user, array $task, string $body): array
    {
        if (! $this->canView($user, $task)) {
            throw new TaskTransitionException('Anda tidak dapat berdiskusi pada tugas ini.', 'body');
        }

        return $this->store->transaction(function () use ($user, $task, $body) {
            $comment = $this->store->insert('task_comments', [
                'task_id' => $task['id'], 'user_id' => (int) $user->id, 'body' => $body,
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);

            $mentioned = $this->mentionedUsers($body, $task)->pluck('id')->map(fn ($id) => (int) $id);
            $name = $user->firstName();

            $this->notifications->notifyMany($mentioned, 'mentioned', $task['id'], (int) $user->id, "{$name} menyebut Anda pada tugas {$task['title']}");

            $others = collect([$task['created_by'], ...$task['assignee_ids']])->map(fn ($id) => (int) $id)->diff($mentioned);
            $this->notifications->notifyMany($others, 'commented', $task['id'], (int) $user->id, "{$name} mengomentari tugas {$task['title']}");

            return $comment;
        });
    }

    /** @Nama (nama depan, tanpa memperhatikan huruf besar/kecil) → peserta tugas */
    public function mentionedUsers(string $body, array $task): Collection
    {
        preg_match_all('/@([\p{L}][\p{L}\-]*)/u', $body, $m);
        $names = collect($m[1])->map(fn ($n) => mb_strtolower($n))->unique();

        return $this->participants($task)->filter(fn (DemoUser $u) => $names->contains(mb_strtolower($u->firstName())))->values();
    }

    /** Escape isi komentar lalu sorot @mention yang valid */
    public function renderComment(string $body, array $task): string
    {
        $valid = $this->participants($task)->map(fn (DemoUser $u) => mb_strtolower($u->firstName()))->all();

        return nl2br(preg_replace_callback('/@([\p{L}][\p{L}\-]*)/u', fn ($m) => in_array(mb_strtolower($m[1]), $valid, true)
            ? '<span class="rounded bg-blue-50 px-1 font-semibold text-blue-700">'.$m[0].'</span>'
            : $m[0], e($body)));
    }

    /* =====================================================================
     | Lampiran: berkas acuan (Supervisor) & bukti pengerjaan (Pegawai) — F-05, F-10, NF-04
     * ===================================================================== */

    public function attachments(int $taskId): Collection
    {
        $users = $this->directory->users()->keyBy('id');

        return $this->store->table('task_attachments')->where('task_id', $taskId)->sortBy('id')
            ->map(fn ($a) => $a + ['uploader' => $users[$a['uploaded_by']] ?? null, 'time' => Carbon::parse($a['created_at'])])
            ->values();
    }

    public function attachment(int $id): ?array
    {
        return $this->store->find('task_attachments', $id);
    }

    public function storeAttachment(DemoUser $user, array $task, UploadedFile $file, string $kind): array
    {
        if ($kind === 'reference' && ! $user->isSupervisor()) {
            throw new TaskTransitionException('Berkas acuan hanya dapat diunggah oleh Supervisor.', 'file');
        }

        if ($kind === 'proof' && ! $this->isAssignee($user, $task)) {
            throw new TaskTransitionException('Bukti pengerjaan hanya dapat diunggah oleh penerima tugas.', 'file');
        }

        if ($kind === 'proof' && $task['status'] === TaskStatus::Completed) {
            throw new TaskTransitionException('Tugas sudah Completed; bukti tidak dapat ditambahkan lagi.', 'file');
        }

        $disk = config('kms.uploads.disk');
        $path = $file->store(config('kms.uploads.directory').'/'.$task['id'], $disk);
        $name = Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 150, '');

        return $this->store->transaction(function () use ($user, $task, $path, $name, $kind, $file) {
            $row = $this->store->insert('task_attachments', [
                'task_id' => $task['id'], 'uploaded_by' => (int) $user->id, 'file_name' => $name,
                'file_path' => $path, 'kind' => $kind, 'size' => $file->getSize(),
                'created_at' => now()->format('Y-m-d H:i:s'),
            ]);

            $this->log($user, $task['id'], null, null, ($kind === 'proof' ? 'mengunggah bukti pengerjaan: ' : 'menambahkan berkas acuan: ').$name);

            return $row;
        });
    }

    public function canDeleteAttachment(DemoUser $user, array $attachment, array $task): bool
    {
        if ($task['status'] === TaskStatus::Completed) {
            return false;
        }

        return $user->isSupervisor() || (int) $attachment['uploaded_by'] === (int) $user->id;
    }

    public function deleteAttachment(array $attachment): void
    {
        Storage::disk(config('kms.uploads.disk'))->delete($attachment['file_path']);
        $this->store->delete('task_attachments', (int) $attachment['id']);
    }

    /* =====================================================================
     | Riwayat aktivitas (F-14, NF-05)
     * ===================================================================== */

    public function activities(int $taskId): Collection
    {
        $users = $this->directory->users()->keyBy('id');

        return $this->store->table('task_activities')->where('task_id', $taskId)
            ->sortByDesc(fn ($a) => [$a['created_at'], $a['id']])
            ->map(fn ($a) => $a + [
                'user' => $users[$a['user_id']] ?? null,
                'time' => Carbon::parse($a['created_at']),
                'from' => TaskStatus::tryFrom((string) $a['from_status']),
                'to' => TaskStatus::tryFrom((string) $a['to_status']),
            ])
            ->values();
    }

    public function knowledgeLinks(array $task): Collection
    {
        return $this->store->table('sop_articles')->whereIn('id', $task['sop_ids'])->values();
    }

    /* ----------------------------------------------------------- internal */

    private function log(DemoUser $user, int $taskId, ?string $from, ?string $to, ?string $note): void
    {
        $this->store->insert('task_activities', [
            'task_id' => $taskId, 'user_id' => (int) $user->id, 'from_status' => $from, 'to_status' => $to,
            'note' => $note, 'created_at' => now()->format('Y-m-d H:i:s'),
        ]);
    }

    private function syncPivot(string $table, string $column, int $taskId, array $ids): void
    {
        $this->store->deleteWhere($table, fn ($row) => (int) $row['task_id'] === $taskId);

        foreach (array_unique(array_map('intval', $ids)) as $id) {
            $this->store->insert($table, ['task_id' => $taskId, $column => $id]);
        }
    }

    private function present(array $row, Collection $assignees, Collection $links, Collection $users, Collection $categories): array
    {
        $ids = collect($assignees[$row['id']] ?? [])->pluck('user_id')->map(fn ($id) => (int) $id)->all();
        $status = TaskStatus::from($row['status']);
        $due = $row['due_date'] ? Carbon::parse($row['due_date']) : null;

        return array_merge($row, [
            'status' => $status,
            'priority' => TaskPriority::from($row['priority']),
            'due' => $due,
            'is_overdue' => $due && $status !== TaskStatus::Completed && $due->lt(today()),
            'category' => $categories[$row['category_id']]['name'] ?? '-',
            'creator' => $users[$row['created_by']] ?? null,
            'assignee_ids' => $ids,
            'assignees' => collect($ids)->map(fn ($id) => $users[$id] ?? null)->filter()->values(),
            'sop_ids' => collect($links[$row['id']] ?? [])->pluck('article_id')->map(fn ($id) => (int) $id)->all(),
        ]);
    }
}
