{{--
    Satu baris dokumen (arsip dokumen & hasil pencarian). Rapi di HP tanpa tabel.
    Variabel: $document; opsional $prefix (teks lencana), $actions (bool: tombol Unduh/Ubah)
--}}
@php
    $prefix ??= null;
    $actions ??= false;
@endphp
<div class="flex items-start gap-3 px-4 py-3.5 transition hover:bg-slate-50 sm:px-5">
    <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}" class="min-w-0 flex-1">
        <span class="ws-badge bg-emerald-50 text-emerald-700 ring-emerald-100">{{ $prefix ? $prefix.' · ' : '' }}{{ $document->doc_type }}</span>
        <p class="mt-1.5 font-bold break-words text-navy-950">{{ $document->title }} <span class="font-semibold text-slate-500">v{{ $document->current_version }}</span></p>
        <p class="mt-0.5 text-xs text-slate-500">{{ $document->category->name }} · Diperbarui {{ $document->updated_at->translatedFormat('d M Y') }}</p>
        @if ($document->description)
            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $document->description }}</p>
        @endif
    </a>
    @if ($actions)
        <div class="flex shrink-0 flex-col gap-1 sm:flex-row">
            @if ($document->currentVersion)
                <a href="{{ route('kms.kodifikasi.dokumen.versi.unduh', [$document, $document->currentVersion]) }}" class="ws-btn ws-btn-ghost" title="Unduh versi terbaru">
                    <x-icon name="download" class="size-4" /><span class="hidden sm:inline">Unduh</span>
                </a>
            @endif
            @if (auth()->user()->isAdmin())
                <a href="{{ route('kms.kodifikasi.dokumen.edit', $document) }}" class="ws-btn ws-btn-ghost" title="Ubah dokumen">
                    <x-icon name="pencil" class="size-4" /><span class="hidden sm:inline">Ubah</span>
                </a>
            @endif
        </div>
    @endif
</div>
