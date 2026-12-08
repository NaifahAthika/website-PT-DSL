<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Exports\Kodifikasi\AktivitasPengetahuanExport;
use App\Exports\Kodifikasi\RekapPengetahuanExport;
use App\Http\Controllers\Controller;
use App\Http\Requests\Kms\Kodifikasi\ReportRequest;
use App\Models\ActivityLog;
use App\Models\Category;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\CarbonImmutable;
use Illuminate\Contracts\View\View;
use Illuminate\Database\Query\Builder;
use Illuminate\Http\Response;
use Illuminate\Support\Facades\DB;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/**
 * Laporan rekapitulasi repositori (F-14, UC-16, Gbr 3.26) — khusus Admin (ActivityLogPolicy):
 *  - rekap: per kategori induk dalam periode → Dokumen Baru, Revisi Dokumen, Artikel Terbit, Kontribusi Pegawai;
 *  - aktivitas: log aktivitas pengelolaan pengetahuan (NF-06) dalam periode.
 * Pratinjau, Excel, dan PDF memakai query yang sama sehingga isinya konsisten.
 */
class LaporanController extends Controller
{
    /** Batas baris aktivitas di pratinjau & PDF; Excel memuat seluruh baris (dibaca bertahap) */
    public const ROW_LIMIT = 500;

    private const ROOT = 'COALESCE(categories.parent_id, categories.id)';

    public function index(ReportRequest $request): View
    {
        return view('kms.kodifikasi.laporan.index', $this->report($request->period()));
    }

    public function excel(ReportRequest $request): BinaryFileResponse
    {
        $period = $request->period();
        $export = $period['type'] === 'rekap'
            ? new RekapPengetahuanExport($this->recap($period['from'], $period['to']), $period)
            : new AktivitasPengetahuanExport($this->activityQuery($period['from'], $period['to']), $period);

        return Excel::download($export, $this->fileName($period).'.xlsx');
    }

    public function pdf(ReportRequest $request): Response
    {
        $period = $request->period();

        return Pdf::loadView('kms.kodifikasi.laporan.pdf', [...$this->report($period), 'generatedBy' => $request->user()->name])
            ->setPaper('a4', $period['type'] === 'rekap' ? 'portrait' : 'landscape')
            ->download($this->fileName($period).'.pdf');
    }

    private function report(array $period): array
    {
        $data = [...$period, 'typeLabel' => ReportRequest::TYPES[$period['type']], 'types' => ReportRequest::TYPES, 'rowLimit' => self::ROW_LIMIT];

        if ($period['type'] === 'rekap') {
            return [...$data, 'recap' => $this->recap($period['from'], $period['to'])];
        }

        $base = ActivityLog::whereBetween('created_at', [$period['from'], $period['to']]);

        return [
            ...$data,
            'activityTotal' => (clone $base)->count(),
            'activitySummary' => (clone $base)->toBase()->selectRaw('action, count(*) as total')->groupBy('action')->orderBy('action')->pluck('total', 'action'),
            'activities' => $this->activityQuery($period['from'], $period['to'])->limit(self::ROW_LIMIT)->get(),
        ];
    }

    /**
     * Rekap per kategori induk (sub-kategori digabung ke induknya), semua dalam periode:
     *  - Dokumen Baru: dokumen dibuat;   - Revisi Dokumen: versi ke-2 dst. diunggah;
     *  - Artikel Terbit: artikel berstatus Terbit dengan tanggal terbit dalam periode;
     *  - Kontribusi Pegawai: artikel ditulis Pegawai/Supervisor (bukan Admin), status apa pun.
     */
    private function recap(CarbonImmutable $from, CarbonImmutable $to): array
    {
        $range = [$from, $to];
        $columns = [
            'dokumen_baru' => $this->perRootCategory(DB::table('documents')
                ->join('categories', 'categories.id', '=', 'documents.category_id')
                ->whereBetween('documents.created_at', $range)),
            'revisi_dokumen' => $this->perRootCategory(DB::table('document_versions')
                ->join('documents', 'documents.id', '=', 'document_versions.document_id')
                ->join('categories', 'categories.id', '=', 'documents.category_id')
                ->where('document_versions.version_number', '>', 1)
                ->whereBetween('document_versions.created_at', $range)),
            'artikel_terbit' => $this->perRootCategory(DB::table('knowledge_articles')
                ->join('categories', 'categories.id', '=', 'knowledge_articles.category_id')
                ->where('knowledge_articles.status', 'terbit')
                ->whereBetween('knowledge_articles.published_at', $range)),
            'kontribusi_pegawai' => $this->perRootCategory(DB::table('knowledge_articles')
                ->join('categories', 'categories.id', '=', 'knowledge_articles.category_id')
                ->join('users', 'users.id', '=', 'knowledge_articles.author_id')
                ->where('users.role', '!=', 'admin')
                ->whereBetween('knowledge_articles.created_at', $range)),
        ];

        $rows = Category::whereNull('parent_id')->orderBy('name')->get(['id', 'name'])
            ->map(fn (Category $c) => ['category' => $c->name, ...array_map(fn ($col) => (int) ($col[$c->id] ?? 0), $columns)])
            ->all();

        return ['rows' => $rows, 'totals' => array_map(fn ($col) => (int) $col->sum(), $columns)];
    }

    /** Hitung per kategori induk; ekspresi SELECT = GROUP BY (aman untuk ONLY_FULL_GROUP_BY MySQL) */
    private function perRootCategory(Builder $query)
    {
        return $query->selectRaw(self::ROOT.' as root_id, count(*) as total')->groupByRaw(self::ROOT)->pluck('total', 'root_id');
    }

    private function activityQuery(CarbonImmutable $from, CarbonImmutable $to)
    {
        return ActivityLog::with('user:id,name,role')->whereBetween('created_at', [$from, $to])->orderBy('id');
    }

    private function fileName(array $period): string
    {
        return 'laporan-'.($period['type'] === 'rekap' ? 'rekap-pengetahuan' : 'aktivitas-pengetahuan')
            .'_'.$period['from']->format('Ymd').'-'.$period['to']->format('Ymd');
    }
}
