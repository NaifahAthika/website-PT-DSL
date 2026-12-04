<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskTransitionException;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/** Catatan kerja berbasis blok (Editor.js) + blok "Kendala" — F-09 */
class CatatanController extends Controller
{
    public function update(Request $request, TaskService $tasks, int $task): JsonResponse
    {
        $data = $request->validate([
            'blocks' => ['present', 'array', 'max:200'],
            'blocks.*.type' => ['required', 'string'],
            'blocks.*.data' => ['nullable', 'array'],
        ]);

        $current = $tasks->findForUser($request->user(), $task);

        try {
            $tasks->saveBlocks($request->user(), $current, $data['blocks']);
        } catch (TaskTransitionException $e) {
            return response()->json(['message' => $e->getMessage()], 403);
        }

        return response()->json(['message' => 'Catatan tersimpan.', 'saved_at' => now()->format('H:i')]);
    }
}
