<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Models\Document;
use App\Models\KnowledgeArticle;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\Request;

/**
 * Sisi Kodifikasi untuk F-12 (UC-07, subbab 3.4.2): penyedia pengetahuan yang boleh ditautkan
 * pada detail penugasan, untuk kolom pemilihan panduan pada formulir tugas di modul penugasan.
 *
 * Hanya artikel berstatus Terbit dan dokumen arsip (dapat dilihat semua pengguna aktif) yang
 * dikembalikan; setiap item membawa URL halaman detail untuk menampilkan isinya saat tautan dibuka.
 * Penyimpanan tautan (task_knowledge_links) belum dibuat karena tabel tasks belum ada di MySQL.
 */
class PanduanController extends Controller
{
    public const LIMIT = 10;

    public function __invoke(Request $request): JsonResponse
    {
        $input = $request->validate([
            'q' => ['nullable', 'string', 'max:100'],
            'jenis' => ['nullable', 'in:artikel,dokumen'],
        ]);
        $filters = array_filter(['q' => trim((string) ($input['q'] ?? ''))], 'strlen');
        $jenis = $input['jenis'] ?? null;

        $articles = $jenis === 'dokumen' ? collect() : KnowledgeArticle::published()->filter($filters)
            ->with('category:id,name')->latest('updated_at')->orderByDesc('id')->limit(self::LIMIT)
            ->get(['id', 'category_id', 'title', 'type', 'summary', 'updated_at'])
            ->map(fn (KnowledgeArticle $article) => [
                'jenis' => 'artikel',
                'id' => $article->id,
                'judul' => $article->title,
                'tipe' => $article->type,
                'kategori' => $article->category?->name,
                'ringkasan' => str($article->summary)->squish()->limit(160)->toString(),
                'url' => route('kms.kodifikasi.artikel.show', $article),
            ]);

        $documents = $jenis === 'artikel' ? collect() : Document::filter($filters)
            ->with('category:id,name')->latest('updated_at')->orderByDesc('id')->limit(self::LIMIT)
            ->get(['id', 'category_id', 'title', 'doc_type', 'current_version', 'updated_at'])
            ->map(fn (Document $document) => [
                'jenis' => 'dokumen',
                'id' => $document->id,
                'judul' => $document->title,
                'tipe' => $document->doc_type,
                'kategori' => $document->category?->name,
                'versi' => $document->current_version,
                'url' => route('kms.kodifikasi.dokumen.show', $document),
            ]);

        return response()->json(['data' => $articles->concat($documents)->values()]);
    }
}
