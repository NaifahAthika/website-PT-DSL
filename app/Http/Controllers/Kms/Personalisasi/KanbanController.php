<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\Directory;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskStatus;
use App\Services\Kms\TaskTransitionException;
use Illuminate\Contracts\View\View;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Validation\Rule;

/** Kanban Progres: papan tugas per status + perubahan status (drag & drop / tombol). */
class KanbanController extends Controller
{
    public function __construct(
        private readonly TaskService $tasks,
        private readonly Directory $directory,
    ) {}

    public function index(Request $request): View
    {
        $user = $request->user();
        $filters = array_filter($request->only(['q', 'priority', 'category', 'assignee']), fn ($v) => is_string($v) && $v !== '');
        $tasks = $this->tasks->filter($this->tasks->visibleTo($user), $filters);

        return view('kms.personalisasi.papan', [
            'columns' => collect(TaskStatus::cases())->mapWithKeys(fn (TaskStatus $s) => [
                $s->value => ['status' => $s, 'tasks' => $tasks->filter(fn ($t) => $t['status'] === $s)->values()],
            ]),
            'filters' => $filters,
            'categories' => $this->directory->categories(),
            'pegawai' => $this->directory->assignablePegawai(),
            // daftar status tujuan yang boleh untuk tiap kartu → dipakai JS untuk menandai kolom tujuan
            'allowed' => $tasks->mapWithKeys(fn ($t) => [$t['id'] => array_map(fn ($s) => $s->value, $this->tasks->allowedTransitions($user, $t))]),
        ]);
    }

    /**
     * Ubah status tugas (F-08, F-11). Dipanggil dari papan (JSON) maupun form di halaman detail.
     * Aturan per peran ada di TaskService::allowedTransitions(); pelanggaran → 403.
     */
    public function updateStatus(Request $request, int $task): JsonResponse|RedirectResponse
    {
        $data = $request->validate([
            'status' => ['required', Rule::enum(TaskStatus::class)],
            'note' => ['nullable', 'string', 'max:1000'],
        ], [], ['status' => 'status', 'note' => 'catatan revisi']);

        $current = $this->tasks->findForUser($request->user(), $task);

        try {
            $updated = $this->tasks->changeStatus($request->user(), $current['id'], TaskStatus::from($data['status']), $data['note'] ?? null);
        } catch (TaskTransitionException $e) {
            $code = $e->field === 'note' ? 422 : 403;

            return $request->expectsJson()
                ? response()->json(['message' => $e->getMessage(), 'errors' => [$e->field => [$e->getMessage()]]], $code)
                : back()->withErrors([$e->field => $e->getMessage()])->withInput();
        }

        $message = "Status diubah ke {$updated['status']->label()}.";

        return $request->expectsJson()
            ? response()->json([
                'message' => $message,
                'status' => $updated['status']->value,
                'label' => $updated['status']->label(),
                'allowed' => array_map(fn ($s) => $s->value, $this->tasks->allowedTransitions($request->user(), $updated)),
            ])
            : back()->with('status', $message);
    }
}
