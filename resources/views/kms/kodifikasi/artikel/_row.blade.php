{{--
    Satu baris artikel (daftar artikel, hasil pencarian, beranda). Rapi di HP tanpa tabel.
    Variabel: $article; opsional $showStatus (bool), $prefix (teks lencana, mis. "Artikel"), $showNote (catatan revisi), $meta (teks tambahan kanan)
--}}
@php
    $showStatus ??= false;
    $showNote ??= false;
    $prefix ??= null;
@endphp
<a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="block px-4 py-3.5 transition hover:bg-slate-50 sm:px-5">
    <div class="flex flex-wrap items-center gap-1.5">
        <span class="ws-badge bg-blue-50 text-blue-700 ring-blue-100">{{ $prefix ? $prefix.' · ' : '' }}{{ $article->type }}</span>
        @if ($showStatus)
            @include('kms.kodifikasi.artikel._status-badge')
        @endif
    </div>
    <div class="mt-1.5 flex items-start justify-between gap-3">
        <p class="min-w-0 font-bold break-words text-navy-950">{{ $article->title }}</p>
        @isset($meta)
            <span class="shrink-0 text-sm text-slate-500 tabular-nums">{{ $meta }}</span>
        @endisset
    </div>
    <p class="mt-0.5 text-xs text-slate-500">
        {{ $article->category->name }}
        @if ($article->relationLoaded('author')) · {{ $article->author->name }} @endif
        · {{ $article->updated_at->translatedFormat('d M Y') }}
    </p>
    @if ($showNote && $article->review_note && in_array($article->status, ['revisi', 'ditolak'], true))
        <p class="mt-1 text-xs text-rose-700">
            {{ $article->status === 'revisi' ? 'Catatan' : 'Alasan' }}: {{ \Illuminate\Support\Str::limit($article->review_note, 120) }}
        </p>
    @elseif ($article->summary)
        <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $article->summary }}</p>
    @endif
</a>
