<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Models\KnowledgeArticle;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Kontribusi Saya (F-07, UC-05, Gbr 3.21): artikel yang ditulis pengguna yang login,
 * semua status, beserta catatan revisi/penolakan. Penulisan & pengajuan memakai ArtikelController
 * dan StatusArtikelController; aturan hak ada di KnowledgeArticlePolicy.
 */
class KontribusiController extends Controller
{
    use ValidatesFilters;

    public function index(Request $request): View
    {
        $filters = $this->validFilters($request, Arr::only(KnowledgeArticle::filterRules(), ['q', 'status']));

        $articles = KnowledgeArticle::with('category')
            ->where('author_id', $request->user()->id)
            ->filter($filters)
            ->latest('updated_at')
            ->paginate(15)
            ->withQueryString();

        return view('kms.kodifikasi.kontribusi.index', ['articles' => $articles, 'filters' => $filters]);
    }
}
