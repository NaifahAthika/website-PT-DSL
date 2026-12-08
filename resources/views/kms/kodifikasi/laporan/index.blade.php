@extends('layouts.repository')

@section('title', 'Laporan Rekapitulasi')

@section('content')
    @php
        $query = ['jenis' => $type, 'dari' => $from->toDateString(), 'sampai' => $to->toDateString()];
        $labels = ['dokumen_baru' => 'Dokumen Baru', 'revisi_dokumen' => 'Revisi Dokumen', 'artikel_terbit' => 'Artikel Terbit', 'kontribusi_pegawai' => 'Kontribusi Pegawai'];
    @endphp

    <x-kms.page-header title="Laporan Rekapitulasi" eyebrow="Administrasi" description="Rekap dokumen dan aktivitas pengelolaan pengetahuan per periode." />

    <form method="GET" action="{{ route('kms.kodifikasi.laporan.index') }}" class="ws-card mb-4 grid gap-3 p-4 sm:grid-cols-2 lg:grid-cols-[1fr_11rem_11rem_auto] lg:items-end">
        <div>
            <label for="jenis" class="ws-label">Jenis Laporan</label>
            <select id="jenis" name="jenis" class="ws-input">
                @foreach ($types as $value => $label)
                    <option value="{{ $value }}" @selected($type === $value)>{{ $label }}</option>
                @endforeach
            </select>
        </div>
        <div>
            <label for="dari" class="ws-label">Dari Tanggal</label>
            <input id="dari" name="dari" type="date" required value="{{ $from->toDateString() }}" class="ws-input">
        </div>
        <div>
            <label for="sampai" class="ws-label">Sampai Tanggal</label>
            <input id="sampai" name="sampai" type="date" required value="{{ $to->toDateString() }}" class="ws-input">
        </div>
        <button type="submit" class="ws-btn ws-btn-secondary">Tampilkan</button>
    </form>

    <div class="mb-3 flex flex-col gap-2 sm:flex-row sm:items-center sm:justify-between">
        <h2 class="font-bold text-navy-950">Pratinjau: {{ $typeLabel }}, {{ $from->translatedFormat('d F Y') }} – {{ $to->translatedFormat('d F Y') }}</h2>
        <div class="flex gap-2">
            <a href="{{ route('kms.kodifikasi.laporan.pdf', $query) }}" class="ws-btn ws-btn-secondary"><x-icon name="download" class="size-4" /> Unduh PDF</a>
            <a href="{{ route('kms.kodifikasi.laporan.excel', $query) }}" class="ws-btn ws-btn-primary"><x-icon name="download" class="size-4" /> Unduh Excel</a>
        </div>
    </div>

    <div class="ws-card overflow-x-auto">
        @if ($type === 'rekap')
            @if ($recap['rows'] === [])
                <x-kms.empty icon="list" title="Belum ada kategori" text="Rekap dikelompokkan per kategori induk." />
            @else
                <table class="ws-table">
                    <thead>
                        <tr>
                            <th>Kategori</th>
                            @foreach ($labels as $label)<th class="text-right">{{ $label }}</th>@endforeach
                        </tr>
                    </thead>
                    <tbody>
                        @foreach ($recap['rows'] as $row)
                            <tr>
                                <td>{{ $row['category'] }}</td>
                                @foreach (array_keys($labels) as $key)<td class="text-right tabular-nums">{{ $row[$key] }}</td>@endforeach
                            </tr>
                        @endforeach
                        <tr class="font-bold text-navy-950">
                            <td>Total</td>
                            @foreach (array_keys($labels) as $key)<td class="text-right tabular-nums">{{ $recap['totals'][$key] }}</td>@endforeach
                        </tr>
                    </tbody>
                </table>
            @endif
        @else
            @if ($activityTotal === 0)
                <x-kms.empty icon="clock" title="Tidak ada aktivitas pada periode ini" />
            @else
                <p class="flex flex-wrap gap-x-4 gap-y-1 px-4 pt-4 text-sm text-slate-600">
                    <span class="font-semibold text-slate-700">Total {{ $activityTotal }} aktivitas:</span>
                    @foreach ($activitySummary as $action => $total)
                        <span>{{ \App\Models\ActivityLog::ACTION_LABELS[$action] ?? $action }} <strong class="tabular-nums">{{ $total }}</strong></span>
                    @endforeach
                </p>
                <table class="ws-table mt-2">
                    <thead><tr><th>Waktu</th><th>Pengguna</th><th>Aktivitas</th><th>Keterangan</th></tr></thead>
                    <tbody>
                        @foreach ($activities as $activity)
                            <tr>
                                <td class="whitespace-nowrap">{{ $activity->created_at->format('d/m/Y H.i') }}</td>
                                <td>{{ $activity->user?->name ?? '-' }}</td>
                                <td>{{ $activity->actionLabel() }}</td>
                                <td>{{ $activity->description }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
                @if ($activityTotal > $rowLimit)
                    <p class="px-4 py-3 text-xs text-amber-700">Pratinjau dan PDF menampilkan {{ $rowLimit }} aktivitas pertama. Unduh Excel untuk seluruh {{ $activityTotal }} aktivitas.</p>
                @endif
            @endif
        @endif
    </div>
@endsection
