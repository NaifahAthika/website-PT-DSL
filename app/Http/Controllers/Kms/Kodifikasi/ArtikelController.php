<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\ArticleRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\KnowledgeArticle;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\DB;

/**
 * Artikel Pengetahuan (F-06, UC-12): daftar, tulis, detail, ubah, hapus — beserta tag dan
 * dokumen terkait. Perubahan status ada di StatusArtikelController.
 * Penulis selalu pengguna yang login; status awal selalu Draf.
 */
class ArtikelController extends Controller
{
    use ValidatesFilters;

    private const TEMPLATE_FIELDS = ['category_id', 'title', 'type', 'summary', 'content', 'problem_solution'];

    /**
     * Admin: semua artikel + filter status (Kelola Artikel). Pengguna lain: hanya artikel Terbit.
     * Kata kunci, kategori, jenis, dan tag (F-09) berlaku untuk keduanya.
     */
    public function index(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();
        $rules = KnowledgeArticle::filterRules();
        if (! $isAdmin) {
            unset($rules['status']); // status internal hanya untuk Admin
        }
        $filters = $this->validFilters($request, $rules);

        $articles = KnowledgeArticle::with(['category', 'author'])
            ->when(! $isAdmin, fn ($q) => $q->published())
            ->filter($filters)
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kms.kodifikasi.artikel.index', [
            'articles' => $articles,
            'filters' => $filters,
            'status' => $filters['status'] ?? null,
            'counts' => $isAdmin ? KnowledgeArticle::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status') : null,
            'categories' => $this->categories(),
            'types' => config('kodifikasi.article_types'),
            'tags' => $this->tagOptions($isAdmin),
        ]);
    }

    public function create(): View
    {
        return view('kms.kodifikasi.artikel.form', ['article' => null, ...$this->options()]);
    }

    public function store(ArticleRequest $request): RedirectResponse
    {
        $data = $request->validated();

        $article = DB::transaction(function () use ($request, $data) {
            $article = KnowledgeArticle::create([
                ...Arr::only($data, self::TEMPLATE_FIELDS),
                'author_id' => $request->user()->id,
                'status' => KnowledgeArticle::STATUS_DRAF,
            ]);
            $this->syncRelations($article, $data);
            ActivityLog::record($request->user(), 'article.created', $article, "Menulis artikel \"{$article->title}\" (Draf)");

            return $article;
        });

        return to_route('kms.kodifikasi.artikel.show', $article)->with('status', 'Artikel disimpan sebagai Draf.');
    }

    public function show(Request $request, KnowledgeArticle $article): View
    {
        // Jumlah akses (F-13): +1 setiap detail artikel Terbit berhasil dibuka (rute sudah lolos policy 'view').
        // UPDATE ... SET view_count = view_count + 1 bersifat atomik; lewat toBase() agar updated_at tidak berubah.
        if ($article->status === KnowledgeArticle::STATUS_TERBIT) {
            KnowledgeArticle::whereKey($article->id)->toBase()->increment('view_count');
            $article->view_count = (int) KnowledgeArticle::whereKey($article->id)->value('view_count');
            $article->syncOriginalAttribute('view_count');
        }

        $article->load([
            'category.parent', 'author', 'verifier',
            'tags' => fn ($q) => $q->orderBy('name'),
            'documents' => fn ($q) => $q->with('category')->orderBy('title'),
        ])->loadCount('feedbacks')->loadAvg('feedbacks', 'rating');

        return view('kms.kodifikasi.artikel.show', [
            'article' => $article,
            'myFeedback' => $article->feedbacks()->where('user_id', $request->user()->id)->first(),
            'feedbacks' => $article->feedbacks()->with('user')->latest('updated_at')->limit(20)->get(),
        ]);
    }

    public function edit(KnowledgeArticle $article): View
    {
        $article->load(['tags', 'documents']);

        return view('kms.kodifikasi.artikel.form', ['article' => $article, ...$this->options()]);
    }

    public function update(ArticleRequest $request, KnowledgeArticle $article): RedirectResponse
    {
        $data = $request->validated();

        DB::transaction(function () use ($request, $article, $data) {
            $article->update(Arr::only($data, self::TEMPLATE_FIELDS));
            $relationsChanged = $this->syncRelations($article, $data);
            ActivityLog::record($request->user(), 'article.updated', $article,
                "Mengubah artikel \"{$article->title}\"".($relationsChanged ? ' (tag/dokumen terkait diperbarui)' : ''));
        });

        return to_route('kms.kodifikasi.artikel.show', $article)->with('status', 'Perubahan artikel disimpan.');
    }

    /** Tag, dokumen terkait, dan umpan balik ikut terhapus (cascade); tag dan dokumennya tetap ada */
    public function destroy(Request $request, KnowledgeArticle $article): RedirectResponse
    {
        DB::transaction(function () use ($request, $article) {
            ActivityLog::record($request->user(), 'article.deleted', $article, "Menghapus artikel \"{$article->title}\" ({$article->statusLabel()})");
            $article->delete();
        });

        return to_route($request->user()->isAdmin() ? 'kms.kodifikasi.artikel.index' : 'kms.kodifikasi.kontribusi.index')
            ->with('status', "Artikel \"{$article->title}\" dihapus.");
    }

    /**
     * Sinkronkan tag (dibuat bila belum ada, dicocokkan tanpa membedakan huruf besar/kecil)
     * dan dokumen terkait. sync() mencegah relasi ganda. Mengembalikan true bila ada perubahan.
     */
    private function syncRelations(KnowledgeArticle $article, array $data): bool
    {
        $tagIds = collect($data['tags'] ?? [])->map(fn (string $name) => (
            Tag::whereRaw('lower(name) = ?', [mb_strtolower($name)])->first() ?? Tag::create(['name' => $name])
        )->id);

        $tagChanges = $article->tags()->sync($tagIds);
        $documentChanges = $article->documents()->sync($data['document_ids'] ?? []);

        return collect([...array_values($tagChanges), ...array_values($documentChanges)])->flatten()->isNotEmpty();
    }

    private function options(): array
    {
        return [
            'categories' => $this->categories(),
            'types' => config('kodifikasi.article_types'),
            'documents' => Document::orderBy('title')->get(['id', 'title', 'doc_type']),
        ];
    }

    private function categories()
    {
        return Category::whereNull('parent_id')->with(['children' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get();
    }

    /** Pilihan filter tag: Admin semua tag; pengguna lain hanya tag yang dipakai artikel Terbit */
    private function tagOptions(bool $all)
    {
        return Tag::when(! $all, fn ($q) => $q->whereHas('articles', fn ($a) => $a->published()))->orderBy('name')->pluck('name');
    }
}
