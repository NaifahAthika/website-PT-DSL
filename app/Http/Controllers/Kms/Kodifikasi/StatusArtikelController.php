<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\ArticleVerificationRequest;
use App\Models\ActivityLog;
use App\Models\KnowledgeArticle as Article;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\DB;

/**
 * Alur status artikel (F-07, F-08, Gbr 3.9):
 *   Draf/Revisi --ajukan--> Menunggu Verifikasi --verifikasi--> Terbit | Revisi (+catatan) | Ditolak (+catatan, final)
 *   Draf/Revisi --terbitkan langsung (Admin)--> Terbit
 * Siapa boleh melakukan apa dan dari status mana diatur KnowledgeArticlePolicy.
 * Verifikator selalu pengguna yang login, tidak pernah diambil dari request.
 */
class StatusArtikelController extends Controller
{
    private const INCOMPLETE = 'Lengkapi Ringkasan dan Isi/Langkah Kerja sebelum artikel diajukan atau diterbitkan.';

    public function submit(Request $request, Article $article): RedirectResponse
    {
        if (! $article->isComplete()) {
            return back()->withErrors(['status' => self::INCOMPLETE]);
        }

        DB::transaction(function () use ($request, $article) {
            $article->update(['status' => Article::STATUS_MENUNGGU]);
            ActivityLog::record($request->user(), 'article.submitted', $article, "Mengajukan artikel \"{$article->title}\" untuk diverifikasi");
        });

        return back()->with('status', 'Artikel diajukan dan menunggu verifikasi.');
    }

    /** Knowledge Manager menambahkan pengetahuan secara langsung (draft §3.4.2, tahap Akuisisi) */
    public function publish(Request $request, Article $article): RedirectResponse
    {
        if (! $article->isComplete()) {
            return back()->withErrors(['status' => self::INCOMPLETE]);
        }

        DB::transaction(function () use ($request, $article) {
            $article->update([
                'status' => Article::STATUS_TERBIT,
                'verified_by' => $request->user()->id,
                'review_note' => null,
                'published_at' => now(),
            ]);
            ActivityLog::record($request->user(), 'article.published', $article, "Menerbitkan langsung artikel \"{$article->title}\"");
        });

        return back()->with('status', 'Artikel diterbitkan.');
    }

    public function verify(ArticleVerificationRequest $request, Article $article): RedirectResponse
    {
        $decision = $request->validated('decision');

        if ($decision === Article::STATUS_TERBIT && ! $article->isComplete()) {
            return back()->withErrors(['status' => self::INCOMPLETE]);
        }

        [$action, $verb, $message] = match ($decision) {
            Article::STATUS_TERBIT => ['article.published', 'Menerbitkan', 'Artikel diterbitkan dan dapat dibaca seluruh pegawai.'],
            Article::STATUS_REVISI => ['article.revision_requested', 'Meminta revisi', 'Artikel dikembalikan untuk direvisi.'],
            Article::STATUS_DITOLAK => ['article.rejected', 'Menolak', 'Artikel ditolak.'],
        };

        DB::transaction(function () use ($request, $article, $decision, $action, $verb) {
            $article->update([
                'status' => $decision,
                'verified_by' => $request->user()->id,
                'review_note' => $request->validated('review_note'),
                'published_at' => $decision === Article::STATUS_TERBIT ? now() : null,
            ]);
            ActivityLog::record($request->user(), $action, $article, "{$verb} artikel \"{$article->title}\"");
        });

        return back()->with('status', $message);
    }
}
