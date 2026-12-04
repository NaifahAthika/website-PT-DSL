<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\TaskRequest;
use App\Services\Kms\Directory;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskStatus;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/**
 * Penugasan Kerja: Tugas Saya (tampilan daftar), CRUD tugas oleh Supervisor,
 * dan halaman detail/review tugas.
 */
class TugasController extends Controller
{
    public function __construct(
        private readonly TaskService $tasks,
        private readonly Directory $directory,
    ) {}

    /** Tugas Saya — tampilan daftar dengan pencarian & filter (F-06, F-07, F-15) */
    public function index(Request $request): View
    {
        $filters = $this->filters($request);
        $user = $request->user();
        $scope = $user->isSupervisor() && $request->query('lingkup') === 'semua' ? 'semua' : 'saya';
        $base = $scope === 'semua' ? $this->tasks->visibleTo($user) : $this->tasks->mine($user);

        return view('kms.personalisasi.tugas.index', [
            'tasks' => $this->tasks->filter($base, $filters),
            'total' => $base->count(),
            'filters' => $filters,
            'scope' => $scope,
            ...$this->options(),
        ]);
    }

    public function create(): View
    {
        return view('kms.personalisasi.tugas.form', ['task' => null, ...$this->options()]);
    }

    public function store(TaskRequest $request): RedirectResponse
    {
        $task = $this->tasks->create($request->user(), $request->validated());

        foreach ($request->file('files', []) as $file) {
            $this->tasks->storeAttachment($request->user(), $task, $file, 'reference');
        }

        return to_route('kms.personalisasi.tugas.show', $task['id'])->with('status', 'Tugas berhasil dibuat dan dikirim ke penerima.');
    }

    public function show(Request $request, int $task): View
    {
        $user = $request->user();
        $task = $this->tasks->findForUser($user, $task);
        $attachments = $this->tasks->attachments($task['id']);

        return view('kms.personalisasi.tugas.show', [
            'task' => $task,
            'transitions' => $this->tasks->allowedTransitions($user, $task),
            'canEditBlocks' => $this->tasks->canEditBlocks($user, $task),
            'editorData' => $this->tasks->blocksForEditor($task['id']),
            'hasBlocks' => $this->tasks->blocks($task['id'])->isNotEmpty(),
            'references' => $attachments->where('kind', 'reference')->values(),
            'proofs' => $attachments->where('kind', 'proof')->values(),
            'comments' => $this->tasks->comments($task['id']),
            'activities' => $this->tasks->activities($task['id']),
            'sops' => $this->tasks->knowledgeLinks($task),
            'participants' => $this->tasks->participants($task)->reject(fn ($u) => (int) $u->id === (int) $user->id)->values(),
            'canUploadProof' => $this->tasks->isAssignee($user, $task) && $task['status'] !== TaskStatus::Completed,
        ]);
    }

    public function edit(int $task): View
    {
        $task = $this->tasks->find($task) ?? abort(404);

        return view('kms.personalisasi.tugas.form', [
            'task' => $task,
            'references' => $this->tasks->attachments($task['id'])->where('kind', 'reference')->values(),
            ...$this->options(),
        ]);
    }

    public function update(TaskRequest $request, int $task): RedirectResponse
    {
        $current = $this->tasks->find($task) ?? abort(404);
        $this->tasks->update($request->user(), $current['id'], $request->validated());

        foreach ($request->file('files', []) as $file) {
            $this->tasks->storeAttachment($request->user(), $this->tasks->find($current['id']), $file, 'reference');
        }

        return to_route('kms.personalisasi.tugas.show', $current['id'])->with('status', 'Perubahan tugas disimpan.');
    }

    public function destroy(int $task): RedirectResponse
    {
        $current = $this->tasks->find($task) ?? abort(404);
        $this->tasks->delete($current['id']);

        return to_route('kms.personalisasi.tugas.index')->with('status', "Tugas \"{$current['title']}\" dihapus.");
    }

    /* ------------------------------------------------------------------ */

    private function filters(Request $request): array
    {
        return array_filter($request->only(['q', 'status', 'priority', 'category', 'assignee', 'deadline']), fn ($v) => is_string($v) && $v !== '');
    }

    private function options(): array
    {
        return [
            'categories' => $this->directory->categories(),
            'pegawai' => $this->directory->assignablePegawai(),
            'sopArticles' => $this->directory->sopArticles(),
        ];
    }
}
