@extends('layouts.workspace')

@section('title', 'Laporan Rekapitulasi')

@section('content')
    <x-kms.page-header title="Laporan Rekapitulasi" eyebrow="Per periode tenggat" />

    <form method="GET" class="ws-card mb-4 flex flex-col gap-3 p-4 sm:flex-row sm:flex-wrap sm:items-end">
        <div>
            <label for="dari" class="ws-label">Dari Tanggal</label>
            <input id="dari" type="date" name="dari" value="{{ $query['dari'] }}" class="ws-input">
        </div>
        <div>
            <label for="sampai" class="ws-label">Sampai Tanggal</label>
            <input id="sampai" type="date" name="sampai" value="{{ $query['sampai'] }}" class="ws-input">
        </div>
        <button type="submit" class="ws-btn ws-btn-primary">Tampilkan</button>
        <div class="flex gap-2 sm:ml-auto">
            <a href="{{ route('kms.personalisasi.laporan.excel', $query) }}" class="ws-btn ws-btn-secondary flex-1"><x-icon name="download" class="size-4 text-emerald-600" /> Unduh Excel</a>
            <a href="{{ route('kms.personalisasi.laporan.pdf', $query) }}" class="ws-btn ws-btn-secondary flex-1"><x-icon name="download" class="size-4 text-red-600" /> Unduh PDF</a>
        </div>
    </form>

    <p class="mb-3 text-sm text-slate-500">
        <strong class="text-slate-800">{{ $from->translatedFormat('d M Y') }} – {{ $to->translatedFormat('d M Y') }}</strong> ·
        {{ $tasks->count() }} tugas · {{ $completionRate }}% selesai
        @if ($overdue) · <span class="font-semibold text-red-600">{{ $overdue }} terlambat</span> @endif
    </p>

    <div class="mb-4 grid grid-cols-2 gap-3 md:grid-cols-4">
        @foreach (App\Services\Kms\TaskStatus::cases() as $s)
            <div class="ws-card p-3">
                <span class="flex items-center gap-1.5 text-xs font-medium text-slate-500"><span class="size-2 rounded-full {{ $s->dot() }}"></span>{{ $s->label() }}</span>
                <span class="mt-1 block text-2xl font-bold text-slate-900 tabular-nums">{{ $counts[$s->value] }}</span>
            </div>
        @endforeach
    </div>

    <div class="ws-card overflow-hidden">
        @if ($tasks->isEmpty())
            <x-kms.empty icon="chart" title="Tidak ada tugas pada periode ini" />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="ws-table min-w-[44rem]">
                    <thead class="bg-navy-50/70">
                        <tr><th class="w-12">No</th><th>Judul</th><th>Penerima</th><th>Status</th><th>Tenggat</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($tasks as $task)
                            <tr class="transition hover:bg-slate-50">
                                <td class="text-slate-500 tabular-nums">{{ $loop->iteration }}</td>
                                <td>
                                    <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" class="font-semibold text-slate-900 hover:underline">{{ $task['title'] }}</a>
                                    <span class="block text-xs text-slate-500">{{ $task['category'] }} · {{ $task['priority']->label() }}</span>
                                </td>
                                <td>{{ $task['assignees']->pluck('name')->implode(', ') }}</td>
                                <td><x-kms.status-badge :status="$task['status']" /></td>
                                <td><x-kms.due-date :task="$task" /></td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- HP: daftar kartu --}}
            <ol class="divide-y divide-slate-100 md:hidden">
                @foreach ($tasks as $task)
                    <li>
                        <a href="{{ route('kms.personalisasi.tugas.show', $task['id']) }}" class="flex gap-3 p-4 transition hover:bg-slate-50">
                            <span class="w-5 shrink-0 text-sm text-slate-400 tabular-nums">{{ $loop->iteration }}</span>
                            <span class="min-w-0 flex-1">
                                <span class="block font-semibold text-navy-950">{{ $task['title'] }}</span>
                                <span class="mt-0.5 block truncate text-xs text-slate-500">{{ $task['assignees']->pluck('name')->implode(', ') }}</span>
                                <span class="mt-2 flex flex-wrap items-center gap-2 text-xs">
                                    <x-kms.status-badge :status="$task['status']" />
                                    <x-kms.due-date :task="$task" class="ml-auto" />
                                </span>
                            </span>
                        </a>
                    </li>
                @endforeach
            </ol>
        @endif
    </div>
@endsection
