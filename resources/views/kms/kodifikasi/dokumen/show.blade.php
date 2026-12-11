@extends('layouts.repository')

@section('title', $document->title)

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $current = $document->currentVersion;
        $format = fn ($version) => strtoupper(pathinfo($version->original_name, PATHINFO_EXTENSION)) ?: 'tidak dikenal';
    @endphp

    <x-kms.back-link :href="route('kms.kodifikasi.dokumen.index')" label="Arsip Dokumen" />
    {{-- Header sendiri (bukan x-kms.page-header) agar judul panjang turun baris, tidak terpotong --}}
    <div class="mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between">
        <div class="min-w-0">
            <p class="ws-eyebrow">{{ ($document->category->parent ? $document->category->parent->name.' › ' : '').$document->category->name }}</p>
            <h1 class="mt-0.5 text-xl font-extrabold tracking-tight break-words text-navy-950 sm:text-2xl">{{ $document->title }}</h1>
        </div>
        <div class="flex flex-wrap items-center gap-2">
            @if ($current)
                <a href="{{ route('kms.kodifikasi.dokumen.versi.unduh', [$document, $current]) }}" class="ws-btn ws-btn-secondary flex-1 sm:flex-none">
                    <x-icon name="download" class="size-4" /> Unduh
                </a>
            @endif
            @if ($isAdmin)
                <a href="{{ route('kms.kodifikasi.dokumen.versi.create', $document) }}" class="ws-btn ws-btn-primary flex-1 sm:flex-none">
                    <x-icon name="upload" class="size-4" /> Unggah Versi Baru
                </a>
            @endif
        </div>
    </div>

    <div class="grid gap-4 lg:grid-cols-[1fr_20rem]">
        {{-- Pratinjau versi aktif --}}
        <div class="ws-card min-w-0 overflow-hidden">
            @if ($current && $canPreview && $current->mime_type === 'application/pdf')
                {{-- PDF di dalam iframe tidak tampil baik di peramban HP: di layar kecil buka di tab baru --}}
                <iframe src="{{ route('kms.kodifikasi.dokumen.versi.pratinjau', [$document, $current]) }}"
                        title="Pratinjau {{ $document->title }}" class="hidden h-[70vh] w-full lg:block"></iframe>
                <x-kms.empty icon="document" title="Pratinjau PDF" text="Buka pratinjau untuk membaca dokumen di penampil PDF perangkat Anda." class="lg:hidden">
                    <a href="{{ route('kms.kodifikasi.dokumen.versi.pratinjau', [$document, $current]) }}" target="_blank" rel="noopener" class="ws-btn ws-btn-primary mt-4">
                        <x-icon name="eye" class="size-4" /> Buka Pratinjau
                    </a>
                </x-kms.empty>
            @elseif ($current && $canPreview)
                {{-- Ukuran gambar tidak disimpan, jadi ruangnya dipesan lebih dulu (tinggi tetap) agar tata letak tidak bergeser saat dimuat --}}
                <div class="flex h-[60vh] items-center justify-center bg-slate-50 p-2 lg:h-[70vh]">
                    <img src="{{ route('kms.kodifikasi.dokumen.versi.pratinjau', [$document, $current]) }}"
                         alt="Pratinjau {{ $document->title }}" decoding="async" class="max-h-full max-w-full object-contain">
                </div>
            @else
                <x-kms.empty icon="document" title="Pratinjau tidak tersedia"
                             text="Format {{ $current ? $format($current) : '' }} tidak dapat ditampilkan di peramban. Silakan unduh berkasnya." />
            @endif
        </div>

        <div class="space-y-4">
            <div class="ws-card p-5">
                <h2 class="text-sm font-semibold text-slate-500">Informasi Dokumen</h2>
                <dl class="mt-3 space-y-2 text-sm">
                    <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Jenis</dt><dd class="font-medium text-slate-900">{{ $document->doc_type }}</dd></div>
                    <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Kategori</dt><dd class="font-medium text-slate-900">{{ $document->category->name }}</dd></div>
                    @if ($current)
                        <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Format</dt><dd class="font-medium text-slate-900">{{ $format($current) }} ({{ \Illuminate\Support\Number::fileSize($current->size, 1) }})</dd></div>
                    @endif
                    <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Pengunggah</dt><dd class="font-medium text-slate-900">{{ $document->uploader->name }}</dd></div>
                    <div class="flex gap-2"><dt class="w-24 shrink-0 text-slate-500">Versi aktif</dt><dd class="font-bold text-slate-900">v{{ $document->current_version }}</dd></div>
                </dl>
                @if ($document->description)
                    <p class="mt-4 border-t border-slate-100 pt-3 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $document->description }}</p>
                @endif

                @if ($isAdmin)
                    <div class="mt-4 flex gap-2 border-t border-slate-100 pt-3">
                        <a href="{{ route('kms.kodifikasi.dokumen.edit', $document) }}" class="ws-btn ws-btn-secondary flex-1">
                            <x-icon name="pencil" class="size-4" /> Ubah
                        </a>
                        <form method="POST" action="{{ route('kms.kodifikasi.dokumen.destroy', $document) }}" class="flex-1"
                              onsubmit="return confirm(@js('Hapus dokumen "'.$document->title.'" beserta seluruh versinya?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ws-btn ws-btn-danger w-full"><x-icon name="trash" class="size-4" /> Hapus</button>
                        </form>
                    </div>
                @endif
            </div>

            <div class="ws-card p-5">
                <h2 class="text-sm font-semibold text-slate-500">Riwayat Versi</h2>
                <ol class="mt-3 divide-y divide-slate-100">
                    @foreach ($versions as $version)
                        <li class="py-3 first:pt-0 last:pb-0">
                            <div class="flex items-center justify-between gap-2">
                                <span class="font-bold text-slate-900">v{{ $version->version_number }}</span>
                                @if ($version->version_number === $document->current_version)
                                    <span class="ws-badge bg-emerald-50 text-emerald-700 ring-emerald-100">Aktif</span>
                                @endif
                                <a href="{{ route('kms.kodifikasi.dokumen.versi.unduh', [$document, $version]) }}" class="text-sm font-semibold text-navy-700 hover:underline">Unduh</a>
                            </div>
                            <p class="mt-0.5 text-xs text-slate-500">{{ $version->created_at->translatedFormat('d M Y, H.i') }} · {{ $version->uploader->name }}</p>
                            @if ($version->change_note)
                                <p class="mt-1 text-sm text-slate-700">{{ $version->change_note }}</p>
                            @endif
                        </li>
                    @endforeach
                </ol>
            </div>
        </div>
    </div>
@endsection
