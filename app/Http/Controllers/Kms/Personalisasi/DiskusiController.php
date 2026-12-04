<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskTransitionException;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;

/** Diskusi Tugas: komentar & @mention — F-12 */
class DiskusiController extends Controller
{
    public function store(Request $request, TaskService $tasks, int $task): RedirectResponse
    {
        $data = $request->validate(
            ['body' => ['required', 'string', 'max:2000']],
            ['body.required' => 'Komentar tidak boleh kosong.'],
            ['body' => 'komentar'],
        );

        $current = $tasks->findForUser($request->user(), $task);

        try {
            $tasks->addComment($request->user(), $current, trim($data['body']));
        } catch (TaskTransitionException $e) {
            return back()->withErrors(['body' => $e->getMessage()]);
        }

        return redirect()->to(route('kms.personalisasi.tugas.show', $current['id']).'#diskusi')->with('status', 'Komentar terkirim.');
    }
}
