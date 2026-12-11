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

    private const USER_TABS = ['terbit', 'saya'];

    private const ADMIN_TABS = ['terbit', 'verifikasi', 'semua', 'saya'];

    /**
     * Satu halaman artikel dengan tab:
     *  - terbit      : artikel Terbit (semua pengguna)
     *  - saya        : artikel milik pengguna, semua status + catatan revisi (Kontribusi Saya, F-07)
     *  - verifikasi  : Menunggu Verifikasi (Admin, F-08)
     *  - semua       : seluruh artikel + filter status (Admin, Kelola Artikel)
     * Filter jelajah: kategori & jenis; kata kunci/tag tetap diterima (dari tautan Pencarian, F-09).
     */
    public function index(Request $request): View
    {
        $user = $request->user();
        $tabs = $user->isAdmin() ? self::ADMIN_TABS : self::USER_TABS;
        $filters = $this->validFilters($request, KnowledgeArticle::filterRules());
        $tab = $request->query('tab');
        $tab = in_array($tab, $tabs, true) ? $tab : (isset($filters['status']) && $user->isAdmin() ? 'semua' : 'terbit');

        // status hanya berlaku pada tab yang menampilkan banyak status
        if (! in_array($tab, ['saya', 'semua'], true)) {
            unset($filters['status']);
        }

        $base = fn () => match ($tab) {
            'saya' => KnowledgeArticle::where('author_id', $user->id),
            'verifikasi' => KnowledgeArticle::where('status', KnowledgeArticle::STATUS_MENUNGGU),
            'semua' => KnowledgeArticle::query(),
            default => KnowledgeArticle::published(),
        };

        $articles = $base()->with(['category', 'author'])
            ->filter($filters)
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kms.kodifikasi.artikel.index', [
            'articles' => $articles,
            'filters' => $filters,
            'tab' => $tab,
            'tabs' => $tabs,
            'status' => $filters['status'] ?? null,
            'tabCounts' => [
                'saya' => KnowledgeArticle::where('author_id', $user->id)->count(),
                'verifikasi' => $user->isAdmin() ? KnowledgeArticle::where('status', KnowledgeArticle::STATUS_MENUNGGU)->count() : 0,
            ],
            'statusCounts' => in_array($tab, ['saya', 'semua'], true)
                ? $base()->toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status')
                : collect(),
            'categories' => $this->categories(),
            'types' => config('kodifikasi.article_types'),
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

        $mine = $article->author_id === $request->user()->id;

        return to_route('kms.kodifikasi.artikel.index', $mine ? ['tab' => 'saya'] : [])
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
}
