@extends('layouts.workspace')

@section('title', 'Kalender Tenggat')

@section('content')
    @php $weeks = intdiv(count($days), 7); @endphp

    <x-kms.page-header title="Kalender Tenggat" eyebrow="Kalender">
        <x-slot:actions>
            <div class="mr-2 hidden flex-wrap gap-3 text-xs text-slate-600 xl:flex">
                @foreach (App\Services\Kms\TaskStatus::cases() as $s)
                    <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $s->dot() }}"></span>{{ $s->label() }}</span>
                @endforeach
            </div>
            <a href="{{ route('kms.personalisasi.kalender', ['bulan' => $month->copy()->subMonth()->format('Y-m')]) }}" class="ws-btn ws-btn-secondary p-2" aria-label="Bulan sebelumnya"><x-icon name="chevron-left" class="size-4" /></a>
            <span class="min-w-32 text-center font-semibold text-slate-900">{{ $month->translatedFormat('F Y') }}</span>
            <a href="{{ route('kms.personalisasi.kalender', ['bulan' => $month->copy()->addMonth()->format('Y-m')]) }}" class="ws-btn ws-btn-secondary p-2" aria-label="Bulan berikutnya"><x-icon name="chevron-right" class="size-4" /></a>
            @unless ($month->isSameMonth(today()))
                <a href="{{ route('kms.personalisasi.kalender') }}" class="ws-btn ws-btn-ghost">Hari ini</a>
            @endunless
        </x-slot:actions>
    </x-kms.page-header>

    <div class="mb-3 flex flex-wrap gap-3 text-xs text-slate-600 xl:hidden">
        @foreach (App\Services\Kms\TaskStatus::cases() as $s)
            <span class="inline-flex items-center gap-1.5"><span class="size-2.5 rounded-sm {{ $s->dot() }}"></span>{{ $s->label() }}</span>
        @endforeach
    </div>

    {{-- Grid bulan (tablet & desktop) — di layar lebar tingginya pas satu layar, tanpa gulir --}}
    <div class="ws-card hidden overflow-hidden sm:flex sm:flex-col lg:h-[calc(100dvh-9.75rem)] lg:min-h-[26rem] xl:h-[calc(100dvh-8rem)]">
        <div class="grid shrink-0 grid-cols-7 border-b border-slate-200 bg-navy-50/70 text-center text-xs font-semibold text-navy-700">
            @foreach (['Sen', 'Sel', 'Rab', 'Kam', 'Jum', 'Sab', 'Min'] as $d)
                <div class="py-1.5">{{ $d }}</div>
            @endforeach
        </div>
        <div class="grid min-h-0 flex-1 grid-cols-7" style="grid-template-rows: repeat({{ $weeks }}, minmax(0, 1fr))">
            @foreach ($days as $day)
                @php $inMonth = $day['date']->isSameMonth($month); $isToday = $day['date']->isToday(); $shown = 3; @endphp
                <div @class(['min-h-24 overflow-hidden border-b border-r border-slate-100 p-1 lg:min-h-0 [&:nth-child(7n)]:border-r-0', '[&:nth-last-child(-n+7)]:border-b-0', 'bg-slate-50/70' => ! $inMonth])>
                    <span @class([
                        'mb-0.5 inline-flex size-6 items-center justify-center rounded-full text-xs',
                        'bg-navy-900 font-bold text-white' => $isToday,
                        'font-medium text-slate-700' => $inMonth && ! $isToday,
                        'text-slate-400' => ! $inMonth,
                    ])>{{ $day['date']->day }}</span>
                    <ul class="space-y-0.5">
                        @foreach ($day['tasks']->take($shown) as $task)
                            <li>
                                <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" title="{{ $task['title'] }} — {{ $task['status']->label() }}"
                                   class="block truncate rounded border-l-[3px] px-1.5 py-0.5 text-xs font-medium transition hover:brightness-95 {{ $task['status']->chip() }}">
                                    {{ $task['title'] }}
                                </a>
                            </li>
                        @endforeach
                        @if ($day['tasks']->count() > $shown)
                            <li class="px-1.5 text-[11px] font-semibold text-slate-500">+{{ $day['tasks']->count() - $shown }} lagi</li>
                        @endif
                    </ul>
                </div>
            @endforeach
        </div>
    </div>

    {{-- Agenda (HP) --}}
    <div class="sm:hidden">
        @forelse ($monthTasks->groupBy('due_date') as $date => $tasks)
            <div class="mb-3">
                <p @class(['mb-1 text-xs font-semibold uppercase tracking-wide', 'text-navy-700' => \Carbon\Carbon::parse($date)->isToday(), 'text-slate-500' => ! \Carbon\Carbon::parse($date)->isToday()])>
                    {{ \Carbon\Carbon::parse($date)->translatedFormat('l, d F') }}
                </p>
                <ul class="space-y-1.5">
                    @foreach ($tasks as $task)
                        <li>
                            <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" class="flex items-center justify-between gap-2 rounded-lg border-l-4 px-3 py-2 text-sm font-medium {{ $task['status']->chip() }}">
                                <span class="truncate">{{ $task['title'] }}</span>
                                <span class="shrink-0 text-xs">{{ $task['status']->label() }}</span>
                            </a>
                        </li>
                    @endforeach
                </ul>
            </div>
        @empty
            <div class="ws-card"><x-kms.empty icon="calendar" title="Tidak ada tenggat bulan ini" /></div>
        @endforelse
    </div>
@endsection
