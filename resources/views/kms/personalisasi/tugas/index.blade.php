@extends('layouts.workspace')

@section('title', 'Tugas Saya')

@php
    use App\Services\Kms\TaskPriority;
    use App\Services\Kms\TaskStatus;
    $me = auth()->user();
@endphp

@section('content')
    <x-kms.page-header title="Tugas Saya" :eyebrow="$tasks->count().' tugas'">
        @if ($me->isSupervisor())
            <x-slot:actions>
                <div class="inline-flex rounded-lg bg-slate-100 p-0.5 text-sm font-medium">
                    @foreach (['saya' => 'Buatan saya', 'semua' => 'Semua tugas'] as $key => $label)
                        <a href="{{ route('kms.personalisasi.tugas.index', ['lingkup' => $key] + $filters) }}"
                           @class(['rounded-md px-3 py-1.5 transition', 'bg-white text-slate-900 shadow-sm' => $scope === $key, 'text-slate-500 hover:text-slate-800' => $scope !== $key])>{{ $label }}</a>
                    @endforeach
                </div>
            </x-slot:actions>
        @endif
    </x-kms.page-header>

    {{-- Pencarian & filter (F-15) --}}
    <form method="GET" class="ws-card mb-4 flex flex-col gap-2 p-3 lg:flex-row lg:items-center" role="search">
        @if ($scope === 'semua') <input type="hidden" name="lingkup" value="semua"> @endif
        <label class="relative flex-1">
            <span class="sr-only">Cari tugas</span>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari tugas..." class="ws-input pl-9">
        </label>
        <div class="grid grid-cols-2 gap-2 sm:grid-cols-3 lg:flex">
            <select name="status" class="ws-input lg:w-36" aria-label="Status">
                <option value="">Semua status</option>
                @foreach (TaskStatus::cases() as $s)
                    <option value="{{ $s->value }}" @selected(($filters['status'] ?? '') === $s->value)>{{ $s->label() }}</option>
                @endforeach
            </select>
            <select name="priority" class="ws-input lg:w-36" aria-label="Prioritas">
                <option value="">Semua prioritas</option>
                @foreach (TaskPriority::cases() as $p)
                    <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            <select name="category" class="ws-input lg:w-40" aria-label="Kategori">
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c['id'] }}" @selected(($filters['category'] ?? '') == $c['id'])>{{ $c['name'] }}</option>
                @endforeach
            </select>
            <select name="deadline" class="ws-input lg:w-36" aria-label="Tenggat">
                <option value="">Semua tenggat</option>
                @foreach (['lewat' => 'Terlambat', 'hari_ini' => 'Hari ini', 'minggu_ini' => 'Minggu ini', 'bulan_ini' => 'Bulan ini'] as $key => $label)
                    <option value="{{ $key }}" @selected(($filters['deadline'] ?? '') === $key)>{{ $label }}</option>
                @endforeach
            </select>
            @if ($me->isSupervisor())
                <select name="assignee" class="ws-input lg:w-40" aria-label="Pegawai">
                    <option value="">Semua pegawai</option>
                    @foreach ($pegawai as $p)
                        <option value="{{ $p->id }}" @selected(($filters['assignee'] ?? '') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            @endif
            <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="funnel" class="size-4" /> Terapkan</button>
        </div>
    </form>

    @if ($filters)
        <div class="mb-2 text-right text-sm">
            <a href="{{ route('kms.personalisasi.tugas.index', $scope === 'semua' ? ['lingkup' => 'semua'] : []) }}" class="font-semibold text-navy-700 hover:underline">Reset filter</a>
        </div>
    @endif

    <div class="ws-card overflow-hidden">
        @if ($tasks->isEmpty())
            <x-kms.empty icon="search" title="Tidak ada tugas" />
        @else
            {{-- tabel (layar sedang ke atas) --}}
            <div class="hidden overflow-x-auto md:block">
                <table class="ws-table">
                    <thead class="bg-navy-50/70">
                        <tr><th>Judul</th>@if ($me->isSupervisor())<th>Penerima</th>@endif<th>Status</th><th>Prioritas</th><th>Tenggat</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr class="transition hover:bg-slate-50">
                                <td class="max-w-sm">
                                    <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" class="font-semibold text-slate-900 hover:text-navy-700 hover:underline">{{ $task['title'] }}</a>
                                    <span class="block text-xs text-slate-500">{{ $task['category'] }}</span>
                                </td>
                                @if ($me->isSupervisor())
                                    <td><x-kms.avatars :users="$task['assignees']" names class="max-w-[12rem]" /></td>
                                @endif
                                <td><x-kms.status-badge :status="$task['status']" /></td>
                                <td><x-kms.priority-badge :priority="$task['priority']" /></td>
                                <td><x-kms.due-date :task="$task" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- daftar kartu (HP) --}}
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($tasks as $task)
                    <li>
                        <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" class="block p-4 transition hover:bg-slate-50">
                            <p class="font-semibold text-slate-900">{{ $task['title'] }}</p>
                            <div class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                <x-kms.status-badge :status="$task['status']" />
                                <x-kms.priority-badge :priority="$task['priority']" />
                                <x-kms.due-date :task="$task" class="ml-auto" />
                            </div>
                            @if ($me->isSupervisor())
                                <x-kms.avatars :users="$task['assignees']" names class="mt-2 text-xs" />
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
