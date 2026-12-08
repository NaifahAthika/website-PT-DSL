@extends('layouts.repository')

@section('title', 'Glosarium Ekspor-Impor')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $letter = isset($filters['huruf']) ? strtoupper($filters['huruf']) : null;
    @endphp

    <x-kms.page-header title="Glosarium Ekspor-Impor" eyebrow="Repositori Pengetahuan" description="Daftar istilah ekspor-impor beserta definisinya.">
        @if ($isAdmin)
            <x-slot:actions>
                <a href="{{ route('kms.kodifikasi.glosarium.create') }}" class="ws-btn ws-btn-primary">
                    <x-icon name="plus" class="size-4" /> Tambah Istilah
                </a>
            </x-slot:actions>
        @endif
    </x-kms.page-header>

    <form method="GET" action="{{ route('kms.kodifikasi.glosarium.index') }}" class="mb-3 flex gap-2" role="search">
        <label for="q" class="sr-only">Cari istilah</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari istilah atau definisi…" class="ws-input flex-1">
        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="search" class="size-4" /> Cari</button>
    </form>

    <nav class="mb-4 flex flex-wrap gap-1 text-sm" aria-label="Huruf awal">
        <a href="{{ route('kms.kodifikasi.glosarium.index', \Illuminate\Support\Arr::except($filters, 'huruf')) }}"
           @class(['rounded px-2 py-1 font-semibold', 'bg-navy-800 text-white' => ! $letter, 'text-slate-600 hover:bg-slate-200' => $letter])>Semua</a>
        @foreach (range('A', 'Z') as $char)
            <a href="{{ route('kms.kodifikasi.glosarium.index', [...$filters, 'huruf' => $char]) }}"
               @class(['rounded px-2 py-1 font-semibold', 'bg-navy-800 text-white' => $letter === $char, 'text-slate-600 hover:bg-slate-200' => $letter !== $char])
               @if ($letter === $char) aria-current="page" @endif>{{ $char }}</a>
        @endforeach
    </nav>

    <div class="ws-card divide-y divide-slate-100">
        @forelse ($glossaries as $glossary)
            <div class="flex flex-col gap-2 p-4 sm:flex-row sm:items-start sm:justify-between">
                <div class="min-w-0">
                    <h2 class="font-bold text-navy-950">{{ $glossary->term }}</h2>
                    <p class="mt-1 text-sm leading-relaxed whitespace-pre-line text-slate-700">{{ $glossary->definition }}</p>
                </div>
                @if ($isAdmin)
                    <div class="flex shrink-0 gap-1">
                        <a href="{{ route('kms.kodifikasi.glosarium.edit', $glossary) }}" class="ws-btn ws-btn-ghost"><x-icon name="pencil" class="size-4" /> Ubah</a>
                        <form method="POST" action="{{ route('kms.kodifikasi.glosarium.destroy', $glossary) }}"
                              onsubmit="return confirm(@js('Hapus istilah "'.$glossary->term.'"?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ws-btn ws-btn-ghost text-red-700 hover:bg-red-50"><x-icon name="trash" class="size-4" /> Hapus</button>
                        </form>
                    </div>
                @endif
            </div>
        @empty
            <x-kms.empty icon="list" title="Istilah tidak ditemukan"
                         :text="$filters ? 'Tidak ada istilah yang cocok. Coba kata kunci atau huruf lain.' : 'Glosarium masih kosong.'" />
        @endforelse
    </div>

    <div class="mt-4">{{ $glossaries->links() }}</div>
@endsection
