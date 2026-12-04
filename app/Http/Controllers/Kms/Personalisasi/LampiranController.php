<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskTransitionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Storage;
use Symfony\Component\HttpFoundation\StreamedResponse;

/** Berkas acuan (Supervisor) & bukti pengerjaan (Pegawai) — F-05, F-10, NF-04 */
class LampiranController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function store(Request $request, int $task): RedirectResponse
    {
        $uploads = config('kms.uploads');
        $data = $request->validate([
            'kind' => ['required', 'in:reference,proof'],
            'files' => ['required', 'array', 'max:5'],
            'files.*' => ['file', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
        ], [
            'files.required' => 'Pilih berkas yang akan diunggah.',
        ], ['files' => 'berkas', 'files.*' => 'berkas']);

        $current = $this->tasks->findForUser($request->user(), $task);

        try {
            foreach ($request->file('files') as $file) {
                $this->tasks->storeAttachment($request->user(), $current, $file, $data['kind']);
            }
        } catch (TaskTransitionException $e) {
            return back()->withErrors(['files' => $e->getMessage()]);
        }

        return back()->with('status', $data['kind'] === 'proof' ? 'Bukti pengerjaan berhasil diunggah.' : 'Berkas acuan ditambahkan.');
    }

    public function download(Request $request, int $attachment): StreamedResponse
    {
        $file = $this->tasks->attachment($attachment) ?? abort(404);
        $this->tasks->findForUser($request->user(), (int) $file['task_id']); // cek hak akses

        $disk = Storage::disk(config('kms.uploads.disk'));
        abort_unless($disk->exists($file['file_path']), 404, 'Berkas tidak ditemukan.');

        return $disk->download($file['file_path'], $file['file_name']);
    }

    public function destroy(Request $request, int $attachment): RedirectResponse
    {
        $file = $this->tasks->attachment($attachment) ?? abort(404);
        $task = $this->tasks->findForUser($request->user(), (int) $file['task_id']);

        abort_unless($this->tasks->canDeleteAttachment($request->user(), $file, $task), 403, 'Anda tidak dapat menghapus berkas ini.');

        $this->tasks->deleteAttachment($file);

        return back()->with('status', "Berkas {$file['file_name']} dihapus.");
    }
}
