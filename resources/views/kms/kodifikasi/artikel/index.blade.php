@extends('layouts.repository')

@section('title', 'Artikel Pengetahuan')

@section('content')
    @php
        $isAdmin = auth()->user()->isAdmin();
        $others = \Illuminate\Support\Arr::except($filters, ['status']);
    @endphp

    <x-kms.page-header title="Artikel Pengetahuan" :eyebrow="$isAdmin ? 'Kelola Artikel' : 'Repositori Pengetahuan'"
                       :description="$isAdmin ? 'Seluruh artikel beserta status verifikasinya.' : 'Panduan kerja dan pengetahuan operasional yang sudah terverifikasi.'">
        <x-slot:actions>
            @if ($isAdmin)
                <a href="{{ route('kms.kodifikasi.artikel.create') }}" class="ws-btn ws-btn-primary">
                    <x-icon name="pencil" class="size-4" /> Tulis Artikel
                </a>
            @else
                <a href="{{ route('kms.kodifikasi.kontribusi.index') }}" class="ws-btn ws-btn-secondary">
                    <x-icon name="pencil" class="size-4" /> Kontribusi Saya
                </a>
            @endif
        </x-slot:actions>
    </x-kms.page-header>

    <form method="GET" action="{{ route('kms.kodifikasi.artikel.index') }}" class="mb-4 grid gap-2 sm:grid-cols-2 lg:grid-cols-[1fr_12rem_11rem_10rem_auto]" role="search">
        @if (isset($filters['status']))<input type="hidden" name="status" value="{{ $filters['status'] }}">@endif

        <label for="q" class="sr-only">Cari artikel</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari judul, isi, atau tag…" class="ws-input">

        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" name="kategori" class="ws-input">
            <option value="">Semua kategori</option>
            @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
        </select>

        <label for="jenis" class="sr-only">Jenis</label>
        <select id="jenis" name="jenis" class="ws-input">
            <option value="">Semua jenis</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <label for="tag" class="sr-only">Tag</label>
        <select id="tag" name="tag" class="ws-input">
            <option value="">Semua tag</option>
            @foreach ($tags as $tag)
                <option value="{{ $tag }}" @selected(mb_strtolower($filters['tag'] ?? '') === mb_strtolower($tag))>{{ $tag }}</option>
            @endforeach
        </select>

        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="search" class="size-4" /> Cari</button>
    </form>

    @if ($isAdmin)
        <nav class="mb-4 flex flex-wrap gap-2" aria-label="Filter status">
            <a href="{{ route('kms.kodifikasi.artikel.index', $others) }}" @class(['ws-btn', 'ws-btn-primary' => ! $status, 'ws-btn-secondary' => $status])>
                Semua <span class="tabular-nums opacity-70">{{ $counts->sum() }}</span>
            </a>
            @foreach (\App\Models\KnowledgeArticle::STATUS_LABELS as $value => $label)
                <a href="{{ route('kms.kodifikasi.artikel.index', [...$others, 'status' => $value]) }}" @class(['ws-btn', 'ws-btn-primary' => $status === $value, 'ws-btn-secondary' => $status !== $value])>
                    {{ $label }} <span class="tabular-nums opacity-70">{{ $counts[$value] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="ws-card overflow-x-auto">
        @if ($articles->isEmpty())
            <x-kms.empty icon="book" title="Belum ada artikel"
                         :text="$others ? 'Tidak ada artikel yang cocok dengan pencarian atau filter.' : ($isAdmin ? 'Tidak ada artikel pada status ini.' : 'Belum ada artikel yang diterbitkan.')" />
        @else
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Judul Artikel</th>
                        <th>Jenis</th>
                        <th>Kategori</th>
                        @if ($isAdmin)<th>Status</th>@endif
                        <th>Penulis</th>
                        <th>Diperbarui</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($articles as $article)
                        <tr>
                            <td class="font-semibold text-navy-950">
                                <a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="hover:underline">{{ $article->title }}</a>
                            </td>
                            <td><span class="ws-badge bg-navy-50 text-navy-700 ring-navy-100">{{ $article->type }}</span></td>
                            <td>{{ $article->category->name }}</td>
                            @if ($isAdmin)<td>@include('kms.kodifikasi.artikel._status-badge')</td>@endif
                            <td>{{ $article->author->name }}</td>
                            <td class="whitespace-nowrap">{{ $article->updated_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="mt-4">{{ $articles->links() }}</div>
@endsection
