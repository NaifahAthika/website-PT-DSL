@extends('layouts.repository')

@section('title', 'Arsip Dokumen')

@section('content')
    @php $isAdmin = auth()->user()->isAdmin(); @endphp

    <x-kms.page-header title="Arsip Dokumen" eyebrow="Repositori Pengetahuan" description="Dokumen acuan ekspor-impor beserta versi terbarunya.">
        @if ($isAdmin)
            <x-slot:actions>
                <a href="{{ route('kms.kodifikasi.dokumen.create') }}" class="ws-btn ws-btn-primary">
                    <x-icon name="upload" class="size-4" /> Unggah Dokumen
                </a>
            </x-slot:actions>
        @endif
    </x-kms.page-header>

    <form method="GET" action="{{ route('kms.kodifikasi.dokumen.index') }}" class="mb-4 flex flex-col gap-2 sm:flex-row" role="search">
        <label for="q" class="sr-only">Cari dokumen</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari dokumen…" class="ws-input sm:flex-1">

        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" name="kategori" class="ws-input sm:w-52">
            <option value="">Semua kategori</option>
            @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
        </select>

        <label for="jenis" class="sr-only">Jenis</label>
        <select id="jenis" name="jenis" class="ws-input sm:w-40">
            <option value="">Semua jenis</option>
            @foreach ($docTypes as $type)
                <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="search" class="size-4" /> Cari</button>
    </form>

    <div class="ws-card overflow-x-auto">
        @if ($documents->isEmpty())
            <x-kms.empty icon="document" title="Tidak ada dokumen"
                         :text="$filters ? 'Tidak ada dokumen yang cocok dengan pencarian atau filter.' : 'Belum ada dokumen pada arsip.'" />
        @else
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Nama Dokumen</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        <th>Versi</th>
                        <th>Diperbarui</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($documents as $document)
                        <tr>
                            <td class="font-semibold text-navy-950">
                                <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}" class="hover:underline">{{ $document->title }}</a>
                            </td>
                            <td><span class="ws-badge bg-navy-50 text-navy-700 ring-navy-100">{{ $document->doc_type }}</span></td>
                            <td>{{ $document->category->name }}</td>
                            <td class="tabular-nums">v{{ $document->current_version }}</td>
                            <td class="whitespace-nowrap">{{ $document->updated_at->translatedFormat('d M Y') }}</td>
                            <td>
                                <div class="flex justify-end gap-1">
                                    <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}" class="ws-btn ws-btn-ghost">Lihat</a>
                                    @if ($document->currentVersion)
                                        <a href="{{ route('kms.kodifikasi.dokumen.versi.unduh', [$document, $document->currentVersion]) }}" class="ws-btn ws-btn-ghost">Unduh</a>
                                    @endif
                                    @if ($isAdmin)
                                        <a href="{{ route('kms.kodifikasi.dokumen.edit', $document) }}" class="ws-btn ws-btn-ghost">Ubah</a>
                                    @endif
                                </div>
                            </td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="mt-4">{{ $documents->links() }}</div>
@endsection
