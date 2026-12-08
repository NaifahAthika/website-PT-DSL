<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\FeedbackRequest;
use App\Models\ActivityLog;
use App\Models\Feedback;
use App\Models\KnowledgeArticle;
use Illuminate\Http\RedirectResponse;
use Illuminate\Support\Facades\DB;

/**
 * Umpan balik artikel (F-11, UC-06): satu penilaian per pengguna per artikel Terbit;
 * mengirim ulang memperbarui penilaian sebelumnya. Pengguna selalu diambil dari login.
 */
class UmpanBalikController extends Controller
{
    public function store(FeedbackRequest $request, KnowledgeArticle $article): RedirectResponse
    {
        $user = $request->user();

        $updated = DB::transaction(function () use ($request, $article, $user) {
            $feedback = Feedback::updateOrCreate(
                ['article_id' => $article->id, 'user_id' => $user->id],
                ['rating' => (int) $request->validated('rating'), 'comment' => $request->validated('comment')],
            );

            $updated = ! $feedback->wasRecentlyCreated;
            ActivityLog::record($user, $updated ? 'feedback.updated' : 'feedback.created', $article,
                ($updated ? 'Memperbarui' : 'Memberi')." umpan balik ({$feedback->rating}/5) pada \"{$article->title}\"");

            return $updated;
        });

        return back()->with('status', $updated ? 'Umpan balik Anda diperbarui.' : 'Terima kasih atas umpan balik Anda.');
    }
}
