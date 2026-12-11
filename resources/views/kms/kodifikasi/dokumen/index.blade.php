@extends('layouts.repository')

@section('title', 'Arsip Dokumen')

@section('content')
    @php $browse = \Illuminate\Support\Arr::only($filters, ['kategori', 'jenis']); @endphp

    <x-kms.page-header title="Arsip Dokumen" :eyebrow="number_format($documents->total(), 0, ',', '.').' dokumen'" description="Dokumen acuan ekspor-impor beserta versi terbarunya.">
        @if (auth()->user()->isAdmin())
            <x-slot:actions>
                <a href="{{ route('kms.kodifikasi.dokumen.create') }}" class="ws-btn ws-btn-primary">
                    <x-icon name="upload" class="size-4" /> Unggah Dokumen
                </a>
            </x-slot:actions>
        @endif
    </x-kms.page-header>

    {{-- Filter jelajah (kata kunci lewat Pencarian di bar atas) --}}
    <form method="GET" action="{{ route('kms.kodifikasi.dokumen.index') }}" class="mb-3 flex flex-col gap-2 sm:flex-row">
        @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif

        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" name="kategori" class="ws-input sm:w-56">
            <option value="">Semua kategori</option>
            @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
        </select>

        <label for="jenis" class="sr-only">Jenis</label>
        <select id="jenis" name="jenis" class="ws-input sm:w-48">
            <option value="">Semua jenis</option>
            @foreach ($docTypes as $type)
                <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="funnel" class="size-4" /> Terapkan</button>
        @if ($browse)
            <a href="{{ route('kms.kodifikasi.dokumen.index') }}" class="ws-btn ws-btn-ghost">Reset</a>
        @endif
    </form>

    @include('kms.kodifikasi._active-query', ['route' => 'kms.kodifikasi.dokumen.index'])

    <div class="ws-card divide-y divide-slate-100 overflow-hidden">
        @forelse ($documents as $document)
            @include('kms.kodifikasi.dokumen._row', ['actions' => true])
        @empty
            <x-kms.empty icon="document" title="Tidak ada dokumen"
                         :text="$filters ? 'Tidak ada dokumen yang cocok dengan pencarian atau filter.' : 'Belum ada dokumen pada arsip.'" />
        @endforelse
    </div>

    <div class="mt-4">{{ $documents->links() }}</div>
@endsection
