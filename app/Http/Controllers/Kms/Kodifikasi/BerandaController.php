<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use App\Models\ActivityLog;
use App\Models\Document;
use App\Models\KnowledgeArticle;
use App\Models\User;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/**
 * Beranda / Dashboard repositori (F-13, UC-15, Gbr 3.14).
 * - Admin/Knowledge Manager: jumlah dokumen, artikel Terbit, kontribusi Menunggu Verifikasi,
 *   pengguna aktif, artikel per status, artikel paling sering diakses, aktivitas terbaru.
 * - Pegawai & Supervisor: artikel terbaru dan artikel paling sering diakses (hanya Terbit),
 *   tanpa statistik administrasi.
 */
class BerandaController extends Controller
{
    private const LIST_LIMIT = 5;

    public function __invoke(Request $request): View
    {
        $isAdmin = $request->user()->isAdmin();

        // Paling sering diakses: view_count terbesar; seri diurutkan tanggal terbit terbaru, lalu id
        $popular = KnowledgeArticle::published()->with('category')
            ->where('view_count', '>', 0)
            ->orderByDesc('view_count')->orderByDesc('published_at')->orderByDesc('id')
            ->limit(self::LIST_LIMIT)->get();

        if (! $isAdmin) {
            return view('kms.kodifikasi.beranda', [
                'isAdmin' => false,
                'popular' => $popular,
                'latest' => KnowledgeArticle::published()->with(['category', 'author'])
                    ->orderByDesc('published_at')->orderByDesc('id')->limit(self::LIST_LIMIT)->get(),
            ]);
        }

        $byStatus = KnowledgeArticle::toBase()->selectRaw('status, count(*) as total')->groupBy('status')->pluck('total', 'status');

        return view('kms.kodifikasi.beranda', [
            'isAdmin' => true,
            'popular' => $popular,
            'stats' => [
                'documents' => Document::count(),
                'published' => (int) ($byStatus[KnowledgeArticle::STATUS_TERBIT] ?? 0),
                'waiting' => (int) ($byStatus[KnowledgeArticle::STATUS_MENUNGGU] ?? 0),
                'activeUsers' => User::where('is_active', true)->count(),
            ],
            'byStatus' => $byStatus,
            'activities' => ActivityLog::with('user:id,name')->latest('id')->limit(8)->get(),
        ]);
    }
}
