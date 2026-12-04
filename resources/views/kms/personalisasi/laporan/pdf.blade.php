<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>Rekap Tugas {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .head { border-bottom: 2px solid #172238; padding-bottom: 8px; margin-bottom: 12px; }
        .head h1 { font-size: 16px; margin: 0; color: #172238; }
        .head p { margin: 2px 0 0; color: #475569; }
        .summary { margin-bottom: 12px; }
        .summary span { display: inline-block; margin-right: 14px; }
        table { width: 100%; border-collapse: collapse; }
        th { background: #172238; color: #fff; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .late { color: #dc2626; font-weight: bold; }
        .foot { margin-top: 14px; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Laporan Rekapitulasi Tugas</h1>
        <p>{{ config('company.name') }} — KMS Penugasan Kerja</p>
        <p>Periode (berdasarkan tenggat): {{ $from->translatedFormat('d F Y') }} s.d. {{ $to->translatedFormat('d F Y') }}</p>
    </div>

    <div class="summary">
        <span><strong>Total:</strong> {{ $tasks->count() }}</span>
        @foreach (App\Services\Kms\TaskStatus::cases() as $s)
            <span><strong>{{ $s->label() }}:</strong> {{ $counts[$s->value] }}</span>
        @endforeach
        <span><strong>Terlambat:</strong> {{ $overdue }}</span>
        <span><strong>Penyelesaian:</strong> {{ $completionRate }}%</span>
    </div>

    <table>
        <thead>
            <tr><th style="width:24px">No</th><th>Judul</th><th>Kategori</th><th>Penerima</th><th>Prioritas</th><th>Status</th><th>Tenggat</th></tr>
        </thead>
        <tbody>
            @forelse ($tasks as $task)
                <tr>
                    <td>{{ $loop->iteration }}</td>
                    <td>{{ $task['title'] }}</td>
                    <td>{{ $task['category'] }}</td>
                    <td>{{ $task['assignees']->pluck('name')->implode(', ') }}</td>
                    <td>{{ $task['priority']->label() }}</td>
                    <td>{{ $task['status']->label() }}</td>
                    <td class="{{ $task['is_overdue'] ? 'late' : '' }}">{{ $task['due']?->format('d/m/Y') }}{{ $task['is_overdue'] ? ' (terlambat)' : '' }}</td>
                </tr>
            @empty
                <tr><td colspan="7" style="text-align:center; padding:16px">Tidak ada tugas pada periode ini.</td></tr>
            @endforelse
        </tbody>
    </table>

    <p class="foot">Dicetak {{ now()->translatedFormat('d F Y H:i') }} oleh {{ auth()->user()->name }}.</p>
</body>
</html>
