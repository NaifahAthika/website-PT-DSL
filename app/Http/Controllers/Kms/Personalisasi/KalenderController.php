<?php

namespace App\Http\Controllers\Kms\Personalisasi;

use App\Http\Controllers\Controller;
use App\Services\Kms\TaskService;
use Carbon\Carbon;
use Illuminate\Contracts\View\View;
use Illuminate\Http\Request;

/** Kalender tenggat bulanan (F-06) */
class KalenderController extends Controller
{
    public function __invoke(Request $request, TaskService $tasks): View
    {
        $month = preg_match('/^\d{4}-(0[1-9]|1[0-2])$/', (string) $request->query('bulan'))
            ? Carbon::createFromFormat('!Y-m', $request->query('bulan'))
            : today()->startOfMonth();

        $start = $month->copy()->startOfMonth()->startOfWeek(Carbon::MONDAY);
        $end = $month->copy()->endOfMonth()->endOfWeek(Carbon::SUNDAY);

        $byDate = $tasks->visibleTo($request->user())
            ->filter(fn ($t) => $t['due'] && $t['due']->between($start, $end))
            ->groupBy('due_date');

        $days = [];
        for ($d = $start->copy(); $d->lte($end); $d->addDay()) {
            $days[] = ['date' => $d->copy(), 'tasks' => $byDate[$d->toDateString()] ?? collect()];
        }

        return view('kms.personalisasi.kalender', [
            'month' => $month,
            'days' => $days,
            'monthTasks' => $byDate->flatten(1)->filter(fn ($t) => $t['due']->isSameMonth($month))->sortBy('due_date')->values(),
        ]);
    }
}
