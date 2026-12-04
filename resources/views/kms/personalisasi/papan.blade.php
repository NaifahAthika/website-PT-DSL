@extends('layouts.workspace')

@section('title', 'Papan Tugas')

@php
    use App\Services\Kms\TaskPriority;
    $me = auth()->user();
@endphp

@section('content')
    <x-kms.page-header title="Papan Tugas" eyebrow="Kanban Progres">
        @if ($me->isSupervisor())
            <x-slot:actions>
                <a href="{{ route('kms.personalisasi.tugas.create') }}" class="ws-btn ws-btn-gold w-full sm:w-auto">
                    <x-icon name="plus" class="size-4" /> Tugas Baru
                </a>
            </x-slot:actions>
        @endif
    </x-kms.page-header>

    <form method="GET" class="mb-4 flex flex-col gap-2 sm:flex-row sm:flex-wrap sm:items-center" role="search">
        <label class="relative sm:w-64">
            <span class="sr-only">Cari tugas</span>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $filters['q'] ?? '' }}" placeholder="Cari tugas..." class="ws-input pl-9">
        </label>
        <div class="grid grid-cols-2 gap-2 sm:flex">
            <select name="priority" class="ws-input sm:w-36" aria-label="Prioritas" data-autosubmit>
                <option value="">Semua prioritas</option>
                @foreach (TaskPriority::cases() as $p)
                    <option value="{{ $p->value }}" @selected(($filters['priority'] ?? '') === $p->value)>{{ $p->label() }}</option>
                @endforeach
            </select>
            <select name="category" class="ws-input sm:w-40" aria-label="Kategori" data-autosubmit>
                <option value="">Semua kategori</option>
                @foreach ($categories as $c)
                    <option value="{{ $c['id'] }}" @selected(($filters['category'] ?? '') == $c['id'])>{{ $c['name'] }}</option>
                @endforeach
            </select>
            @if ($me->isSupervisor())
                <select name="assignee" class="ws-input sm:w-40" aria-label="Pegawai" data-autosubmit>
                    <option value="">Semua pegawai</option>
                    @foreach ($pegawai as $p)
                        <option value="{{ $p->id }}" @selected(($filters['assignee'] ?? '') == $p->id)>{{ $p->name }}</option>
                    @endforeach
                </select>
            @endif
        </div>
        <button type="submit" class="ws-btn ws-btn-secondary sm:hidden">Terapkan</button>
        @if ($filters)
            <a href="{{ route('kms.personalisasi.papan') }}" class="text-sm font-medium text-navy-700 hover:underline">Reset</a>
        @endif
    </form>

    {{-- Kanban (F-06, F-08): kolom digulir horizontal di HP --}}
    <div class="-mx-4 overflow-x-auto px-4 pb-4 sm:-mx-6 sm:px-6 lg:mx-0 lg:px-0" data-kanban data-role="{{ $me->role }}"
         data-allowed='@json($allowed)'>
        <div class="grid min-w-[64rem] grid-cols-4 gap-4">
            @foreach ($columns as $value => $column)
                <section class="flex min-w-0 flex-col rounded-2xl border-t-4 bg-slate-200/50 p-2 {{ $column['status']->accent() }}" data-column="{{ $value }}" aria-label="{{ $column['status']->label() }}">
                    <header class="flex items-center gap-2 px-2 py-1.5">
                        <x-icon :name="$column['status']->icon()" class="size-4 text-slate-500" />
                        <h2 class="text-sm font-bold text-navy-950">{{ $column['status']->label() }}</h2>
                        <span class="ml-auto rounded-full bg-white px-2 py-0.5 text-xs font-semibold text-slate-500 ring-1 ring-slate-200" data-count>{{ $column['tasks']->count() }}</span>
                    </header>

                    <ul class="mt-1 flex min-h-32 flex-1 flex-col gap-2 rounded-lg p-0.5 transition" data-dropzone data-status="{{ $value }}">
                        @foreach ($column['tasks'] as $task)
                            @php $draggable = ! empty($allowed[$task['id']]); @endphp
                            <li class="kanban-card ws-card ws-card-hover group relative p-3.5 {{ $draggable ? 'cursor-grab active:cursor-grabbing' : '' }}"
                                data-task-id="{{ $task['id'] }}" data-draggable="{{ $draggable ? 'true' : 'false' }}"
                                data-status-url="{{ route('kms.personalisasi.tugas.status', $task['id']) }}" data-title="{{ $task['title'] }}">
                                <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" draggable="false" class="block font-semibold leading-snug text-slate-900 after:absolute after:inset-0 hover:text-navy-700">
                                    {{ $task['title'] }}
                                </a>
                                <div class="mt-2 flex flex-wrap items-center gap-1.5">
                                    <x-kms.priority-badge :priority="$task['priority']" />
                                    <span class="ws-badge bg-white text-slate-600 ring-slate-200">{{ $task['category'] }}</span>
                                </div>
                                <div class="mt-3 flex items-center justify-between gap-2 text-xs">
                                    <x-kms.avatars :users="$task['assignees']" />
                                    <x-kms.due-date :task="$task" />
                                </div>
                            </li>
                        @endforeach
                    </ul>
                </section>
            @endforeach
        </div>
    </div>

@endsection
