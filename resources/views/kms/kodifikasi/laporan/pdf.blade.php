<!DOCTYPE html>
<html lang="id">
<head>
    <meta charset="utf-8">
    <title>{{ $typeLabel }} {{ $from->format('d/m/Y') }} - {{ $to->format('d/m/Y') }}</title>
    <style>
        @page { margin: 28px 32px; }
        body { font-family: DejaVu Sans, sans-serif; font-size: 10px; color: #1e293b; }
        .head { border-bottom: 2px solid #172238; padding-bottom: 8px; margin-bottom: 12px; }
        .head h1 { font-size: 16px; margin: 0; color: #172238; }
        .head p { margin: 2px 0 0; color: #475569; }
        .summary { margin-bottom: 10px; }
        .summary span { display: inline-block; margin-right: 12px; }
        table { width: 100%; border-collapse: collapse; }
        thead { display: table-header-group; }
        tr { page-break-inside: avoid; }
        th { background: #172238; color: #fff; text-align: left; padding: 6px; font-size: 9px; text-transform: uppercase; }
        td { padding: 6px; border-bottom: 1px solid #e2e8f0; vertical-align: top; }
        tr:nth-child(even) td { background: #f8fafc; }
        .num { text-align: right; }
        .total td { font-weight: bold; border-top: 2px solid #172238; background: #eef2f7; }
        .note { margin-top: 8px; color: #b45309; }
        .foot { margin-top: 14px; color: #64748b; font-size: 9px; }
    </style>
</head>
<body>
    <div class="head">
        <h1>Laporan {{ $typeLabel }}</h1>
        <p>{{ config('company.name') }} — KMS Repositori Pengetahuan (Strategi Kodifikasi)</p>
        <p>Periode: {{ $from->translatedFormat('d F Y') }} s.d. {{ $to->translatedFormat('d F Y') }}</p>
    </div>

    @if ($type === 'rekap')
        <table>
            <thead>
                <tr><th>Kategori</th><th class="num">Dokumen Baru</th><th class="num">Revisi Dokumen</th><th class="num">Artikel Terbit</th><th class="num">Kontribusi Pegawai</th></tr>
            </thead>
            <tbody>
                @foreach ($recap['rows'] as $row)
                    <tr>
                        <td>{{ $row['category'] }}</td>
                        <td class="num">{{ $row['dokumen_baru'] }}</td>
                        <td class="num">{{ $row['revisi_dokumen'] }}</td>
                        <td class="num">{{ $row['artikel_terbit'] }}</td>
                        <td class="num">{{ $row['kontribusi_pegawai'] }}</td>
                    </tr>
                @endforeach
                <tr class="total">
                    <td>Total</td>
                    <td class="num">{{ $recap['totals']['dokumen_baru'] }}</td>
                    <td class="num">{{ $recap['totals']['revisi_dokumen'] }}</td>
                    <td class="num">{{ $recap['totals']['artikel_terbit'] }}</td>
                    <td class="num">{{ $recap['totals']['kontribusi_pegawai'] }}</td>
                </tr>
            </tbody>
        </table>
        <p class="foot">Kategori dikelompokkan per kategori induk. Dokumen Baru = dokumen dibuat; Revisi Dokumen = versi ke-2 dan seterusnya diunggah;
            Artikel Terbit = artikel berstatus Terbit dengan tanggal terbit dalam periode; Kontribusi Pegawai = artikel yang ditulis Pegawai/Supervisor.</p>
    @else
        <div class="summary">
            <span><strong>Total aktivitas:</strong> {{ $activityTotal }}</span>
            @foreach ($activitySummary as $action => $total)
                <span><strong>{{ \App\Models\ActivityLog::ACTION_LABELS[$action] ?? $action }}:</strong> {{ $total }}</span>
            @endforeach
        </div>
        <table>
            <thead><tr><th style="width:80px">Waktu</th><th style="width:110px">Pengguna</th><th style="width:130px">Aktivitas</th><th>Keterangan</th></tr></thead>
            <tbody>
                @forelse ($activities as $activity)
                    <tr>
                        <td>{{ $activity->created_at->format('d/m/Y H.i') }}</td>
                        <td>{{ $activity->user?->name ?? '-' }}</td>
                        <td>{{ $activity->actionLabel() }}</td>
                        <td>{{ $activity->description }}</td>
                    </tr>
                @empty
                    <tr><td colspan="4">Tidak ada aktivitas pada periode ini.</td></tr>
                @endforelse
            </tbody>
        </table>
        @if ($activityTotal > $rowLimit)
            <p class="note">PDF memuat {{ $rowLimit }} aktivitas pertama dari {{ $activityTotal }}. Gunakan unduhan Excel untuk data lengkap.</p>
        @endif
    @endif

    <p class="foot">Dibuat oleh {{ $generatedBy }} pada {{ now()->translatedFormat('d F Y H.i') }} WIB.</p>
</body>
</html>
