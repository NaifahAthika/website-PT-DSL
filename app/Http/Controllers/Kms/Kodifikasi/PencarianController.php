<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Models\Category;
use App\Models\Document;
use App\Models\Glossary;
use App\Models\KnowledgeArticle;
use App\Models\Tag;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Pencarian Pengetahuan (F-09, UC-02, Gbr 3.11 & 3.15): satu kata kunci + filter (kategori, jenis,
 * tag, tanggal) pada artikel Terbit, dokumen, dan glosarium, dengan tab per jenis hasil.
 * Filter yang tidak berlaku untuk suatu jenis hasil membuat jenis itu dikosongkan
 * (mis. filter tag → dokumen & glosarium tidak ditampilkan, karena tidak memiliki tag).
 */
class PencarianController extends Controller
{
    use ValidatesFilters;

    private const TABS = ['semua', 'artikel', 'dokumen', 'glosarium'];

    public function __invoke(Request $request): View
    {
        $types = array_values(array_unique([...config('kodifikasi.article_types'), ...config('kodifikasi.doc_types')]));
        $filters = $this->validFilters($request, [
            ...Arr::except(KnowledgeArticle::filterRules(), ['status', 'jenis']),
            'jenis' => ['nullable', 'in:'.implode(',', $types)],
        ]);
        $tab = in_array($request->query('tab'), self::TABS, true) ? $request->query('tab') : 'semua';

        $view = [
            'filters' => $filters, 'tab' => $tab, 'searched' => $filters !== [],
            'categories' => Category::whereNull('parent_id')->with(['children' => fn ($q) => $q->orderBy('name')])->orderBy('name')->get(),
            'types' => $types,
            'tags' => Tag::whereHas('articles', fn ($a) => $a->published())->orderBy('name')->pluck('name'),
            // saran kata kunci bila hasil kosong (Gbr 3.11): tag yang paling banyak dipakai artikel Terbit
            'suggestions' => Tag::whereHas('articles', fn ($a) => $a->published())
                ->withCount(['articles' => fn ($a) => $a->published()])
                ->orderByDesc('articles_count')->orderBy('name')->limit(8)->pluck('name'),
        ];

        if ($filters === []) {
            return view('kms.kodifikasi.pencarian', $view);
        }

        // Query tanpa urutan dulu agar COUNT(*) tidak membawa ORDER BY (aman untuk ONLY_FULL_GROUP_BY MySQL)
        $queries = [
            'artikel' => KnowledgeArticle::published()->filter($filters),
            'dokumen' => $this->documentsApply($filters) ? Document::filter($filters) : null,
            'glosarium' => array_keys($filters) === ['q'] ? Glossary::search($filters['q']) : null,
        ];
        $counts = array_map(fn ($query) => $query ? $query->count() : 0, $queries);

        $queries['artikel']->with('category', 'author')->latest('updated_at');
        $queries['dokumen']?->with('category')->latest('updated_at');
        $queries['glosarium']?->orderBy('term');

        $results = [];
        foreach ($queries as $key => $query) {
            $results[$key] = match (true) {
                $query === null => collect(),
                $tab === 'semua' => $query->limit(5)->get(),
                $tab === $key => $query->paginate(15)->withQueryString(),
                default => collect(),
            };
        }

        return view('kms.kodifikasi.pencarian', [...$view, 'counts' => $counts, 'results' => $results]);
    }

    /** Dokumen tidak memiliki tag, dan jenisnya memakai daftar jenis dokumen */
    private function documentsApply(array $filters): bool
    {
        return ! isset($filters['tag'])
            && (! isset($filters['jenis']) || in_array($filters['jenis'], config('kodifikasi.doc_types'), true));
    }
}
