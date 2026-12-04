<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Exports\TaskRecapExport;
use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use App\Services\Kms\TaskStatus;
use Barryvdh\DomPDF\Facade\Pdf;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;
use Illuminate\Http\Response;
use Maatwebsite\Excel\Facades\Excel;
use Symfony\Component\HttpFoundation\BinaryFileResponse;

/** Laporan rekapitulasi tugas per periode (berdasarkan tenggat) — Excel & PDF (F-16) */
class LaporanController extends Controller
{
    public function __construct(private readonly TaskService $tasks) {}

    public function index(Request $request): View
    {
        return view('kms.personalisasi.laporan.index', $this->report($request));
    }

    public function excel(Request $request): BinaryFileResponse
    {
        $report = $this->report($request);

        return Excel::download(new TaskRecapExport($report), $this->fileName($report).'.xlsx');
    }

    public function pdf(Request $request): Response
    {
        $report = $this->report($request);

        return Pdf::loadView('kms.personalisasi.laporan.pdf', $report)
            ->setPaper('a4', 'landscape')
            ->download($this->fileName($report).'.pdf');
    }

    private function report(Request $request): array
    {
        $request->validate([
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ], ['sampai.after_or_equal' => 'Tanggal akhir harus sama atau setelah tanggal awal.'], ['dari' => 'dari tanggal', 'sampai' => 'sampai tanggal']);

        $from = Carbon::parse($request->query('dari', today()->startOfMonth()->toDateString()));
        $to = Carbon::parse($request->query('sampai', today()->endOfMonth()->toDateString()));

        $tasks = $this->tasks->filter($this->tasks->all(), ['from' => $from->toDateString(), 'to' => $to->toDateString()]);

        return [
            'from' => $from,
            'to' => $to,
            'tasks' => $tasks,
            'counts' => $this->tasks->countByStatus($tasks),
            'overdue' => $tasks->where('is_overdue', true)->count(),
            'completionRate' => $tasks->count() ? round($tasks->filter(fn ($t) => $t['status'] === TaskStatus::Completed)->count() / $tasks->count() * 100) : 0,
            'query' => ['dari' => $from->toDateString(), 'sampai' => $to->toDateString()],
        ];
    }

    private function fileName(array $report): string
    {
        return 'rekap-tugas_'.$report['from']->format('Ymd').'-'.$report['to']->format('Ymd');
    }
}
