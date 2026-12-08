{{-- Lencana status artikel. Variabel: $article --}}
@php
    $classes = [
        'draf' => 'bg-slate-100 text-slate-700 ring-slate-200',
        'menunggu_verifikasi' => 'bg-amber-50 text-amber-800 ring-amber-200',
        'revisi' => 'bg-rose-50 text-rose-700 ring-rose-200',
        'terbit' => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        'ditolak' => 'bg-slate-100 text-slate-500 ring-slate-200',
    ];
@endphp
<span class="ws-badge {{ $classes[$article->status] ?? $classes['draf'] }}">{{ $article->statusLabel() }}</span>
