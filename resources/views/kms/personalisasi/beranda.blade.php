@extends('layouts.workspace')

@section('title', 'Beranda')

@php
    use App\Services\Kms\TaskStatus;
    $me = auth()->user();
    $scope = $me->isSupervisor() ? ['lingkup' => 'semua'] : [];
@endphp

@section('content')
    {{-- Banner sapaan (foto + navy, senada hero company profile) --}}
    <section class="relative overflow-hidden rounded-2xl bg-navy-900 px-5 py-5 text-white shadow-lg shadow-navy-900/20 sm:px-7 sm:py-6">
        <img src="{{ asset(config('company.images.hero')) }}" alt="" class="absolute inset-0 size-full object-cover opacity-25" aria-hidden="true">
        <div class="absolute inset-0 bg-gradient-to-r from-navy-950 via-navy-900/90 to-navy-900/40" aria-hidden="true"></div>
        <div class="relative flex flex-col gap-4 sm:flex-row sm:items-center sm:justify-between">
            <div>
                <p class="inline-flex items-center gap-2 text-xs font-bold tracking-[0.2em] text-gold-400 uppercase">
                    <span class="h-0.5 w-6 rounded-full bg-gold-400"></span>{{ today()->translatedFormat('l, d F Y') }}
                </p>
                <h1 class="mt-1.5 text-2xl font-extrabold tracking-tight sm:text-3xl">Halo, <span class="text-gradient-gold">{{ $me->firstName() }}</span></h1>
                <p class="mt-1 text-sm text-navy-200">{{ $me->isSupervisor() ? 'Pantau progres tim hari ini.' : 'Ini tugas Anda hari ini.' }}</p>
            </div>
            <a href="{{ route('kms.personalisasi.papan') }}" class="ws-btn w-fit border border-white/30 bg-white/10 text-white backdrop-blur hover:bg-white/20">
                <x-icon name="board" class="size-4" /> Buka Papan
            </a>
        </div>
    </section>

    {{-- Kartu jumlah per status --}}
    <div class="mt-4 grid grid-cols-2 gap-3 lg:grid-cols-4">
        @foreach (TaskStatus::cases() as $status)
            <a href="{{ route('kms.personalisasi.tugas.index', ['status' => $status->value] + $scope) }}"
               class="ws-card group flex flex-col items-start gap-3 p-4 transition duration-300 sm:flex-row sm:items-center sm:gap-4 hover:-translate-y-1 hover:border-navy-800 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20">
                <span class="flex size-11 shrink-0 items-center justify-center rounded-xl transition duration-300 group-hover:bg-gold-400 group-hover:text-navy-950 {{ $status->iconBox() }}">
                    <x-icon :name="$status->icon()" class="size-5" />
                </span>
                <span class="min-w-0">
                    <span class="block font-display text-2xl leading-none font-extrabold text-navy-950 tabular-nums transition group-hover:text-white">{{ $counts[$status->value] }}</span>
                    <span class="mt-1 block text-sm font-medium text-slate-500 transition group-hover:text-navy-200">{{ $status->label() }}</span>
                </span>
            </a>
        @endforeach
    </div>

    @if ($overdue)
        <a href="{{ route('kms.personalisasi.tugas.index', ['deadline' => 'lewat'] + $scope) }}"
           class="mt-3 flex items-center gap-3 rounded-2xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700 transition hover:bg-red-100">
            <x-icon name="warning" class="size-5 shrink-0" />
            <span><strong>{{ $overdue }} tugas</strong> lewat tenggat</span>
            <x-icon name="arrow-right" class="ml-auto size-4" />
        </a>
    @endif

    <div class="mt-5 grid gap-5 {{ $me->isSupervisor() ? 'xl:grid-cols-3' : '' }}">
        {{-- Tenggat terdekat --}}
        <section class="min-w-0 {{ $me->isSupervisor() ? 'xl:col-span-2' : '' }}">
            <div class="mb-3 flex items-center justify-between">
                <h2 class="ws-eyebrow">Tenggat Terdekat</h2>
                <a href="{{ route('kms.personalisasi.kalender') }}" class="text-sm font-semibold text-navy-700 hover:underline">Kalender</a>
            </div>

            <div class="ws-card overflow-hidden">
                @forelse ($upcoming as $task)
                    <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}"
                       class="group flex items-center gap-4 border-b border-slate-100 px-4 py-3 transition last:border-b-0 hover:bg-navy-50/60 sm:px-5">
                        <span class="hidden size-2.5 shrink-0 rounded-full sm:block {{ $task['status']->dot() }}"></span>
                        <span class="min-w-0 flex-1">
                            <span class="block truncate font-semibold text-navy-950 group-hover:text-navy-700">{{ $task['title'] }}</span>
                            <span class="mt-1 flex flex-wrap items-center gap-2 text-xs">
                                <x-kms.status-badge :status="$task['status']" />
                                @if ($me->isSupervisor())
                                    <x-kms.avatars :users="$task['assignees']" names class="text-slate-500" />
                                @endif
                            </span>
                        </span>
                        <x-kms.due-date :task="$task" class="shrink-0 text-right text-sm" />
                    </a>
                @empty
                    <x-kms.empty icon="check-circle" title="Semua tugas selesai" />
                @endforelse
            </div>
        </section>

        {{-- Menunggu review (Supervisor) --}}
        @if ($me->isSupervisor())
            <section class="min-w-0">
                <h2 class="ws-eyebrow mb-3">Menunggu Review ({{ $toReview->count() }})</h2>
                <div class="space-y-3">
                    @forelse ($toReview as $task)
                        <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}"
                           class="ws-card group block border-l-4 border-l-amber-400 p-4 transition duration-300 hover:-translate-y-0.5 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20">
                            <p class="font-semibold text-navy-950 transition group-hover:text-white">{{ $task['title'] }}</p>
                            <div class="mt-2 flex items-center justify-between gap-2 text-xs text-slate-500 transition group-hover:text-navy-200">
                                <span>{{ $task['assignees']->map->firstName()->implode(', ') }}</span>
                                <span class="inline-flex items-center gap-1 font-semibold text-amber-600 group-hover:text-gold-400">Review <x-icon name="arrow-right" class="size-3.5" /></span>
                            </div>
                        </a>
                    @empty
                        <div class="ws-card"><x-kms.empty icon="check-circle" title="Tidak ada antrean" /></div>
                    @endforelse
                </div>
            </section>
        @endif
    </div>
@endsection
