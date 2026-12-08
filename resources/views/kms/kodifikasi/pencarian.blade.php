@extends('layouts.repository')

@section('title', 'Pencarian Pengetahuan')

@section('content')
    @php
        $tabs = ['semua' => 'Semua', 'artikel' => 'Artikel', 'dokumen' => 'Dokumen', 'glosarium' => 'Glosarium'];
        $total = $searched ? array_sum($counts) : 0;
    @endphp

    <x-kms.page-header title="Pencarian Pengetahuan" eyebrow="Repositori Pengetahuan"
                       description="Cari artikel terbit, dokumen acuan, dan istilah glosarium sekaligus." />

    <form method="GET" action="{{ route('kms.kodifikasi.pencarian') }}" class="ws-card mb-4 space-y-3 p-4" role="search">
        <div class="flex gap-2">
            <label for="q" class="sr-only">Kata kunci</label>
            <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Contoh: PEB, packing list, kode HS…" class="ws-input flex-1" autofocus>
            <button type="submit" class="ws-btn ws-btn-primary"><x-icon name="search" class="size-4" /> Cari</button>
        </div>
        <div class="grid gap-2 sm:grid-cols-2 lg:grid-cols-5">
            <div>
                <label for="kategori" class="sr-only">Kategori</label>
                <select id="kategori" name="kategori" class="ws-input">
                    <option value="">Semua kategori</option>
                    @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
                </select>
            </div>
            <div>
                <label for="jenis" class="sr-only">Jenis</label>
                <select id="jenis" name="jenis" class="ws-input">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tag" class="sr-only">Tag</label>
                <select id="tag" name="tag" class="ws-input">
                    <option value="">Semua tag</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag }}" @selected(mb_strtolower($filters['tag'] ?? '') === mb_strtolower($tag))>{{ $tag }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dari" class="sr-only">Diperbarui dari tanggal</label>
                <input id="dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" class="ws-input" title="Diperbarui dari tanggal">
            </div>
            <div>
                <label for="sampai" class="sr-only">Diperbarui sampai tanggal</label>
                <input id="sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" class="ws-input" title="Diperbarui sampai tanggal">
            </div>
        </div>
    </form>

    @if (! $searched)
        <div class="ws-card p-6 text-sm text-slate-600">
            Masukkan kata kunci atau pilih filter untuk mulai mencari.
            @include('kms.kodifikasi.pencarian._suggestions')
        </div>
    @else
        <nav class="mb-3 flex flex-wrap gap-1 border-b border-slate-200" aria-label="Jenis hasil">
            @foreach ($tabs as $key => $label)
                <a href="{{ route('kms.kodifikasi.pencarian', [...$filters, 'tab' => $key]) }}"
                   @class(['-mb-px border-b-2 px-3 py-2 text-sm font-semibold', 'border-navy-800 text-navy-950' => $tab === $key, 'border-transparent text-slate-500 hover:text-slate-800' => $tab !== $key])
                   @if ($tab === $key) aria-current="page" @endif>
                    {{ $label }} ({{ $key === 'semua' ? $total : $counts[$key] }})
                </a>
            @endforeach
        </nav>

        @if ($total === 0)
            <div class="ws-card p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">Tidak ada pengetahuan yang cocok.</p>
                <p class="mt-1">Periksa ejaan, gunakan kata kunci yang lebih umum, atau kurangi filter.</p>
                @include('kms.kodifikasi.pencarian._suggestions')
            </div>
        @else
            <div class="ws-card divide-y divide-slate-100">
                @if (in_array($tab, ['semua', 'artikel'], true))
                    @foreach ($results['artikel'] as $article)
                        <a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="block p-4 transition hover:bg-slate-50">
                            <span class="ws-badge bg-blue-50 text-blue-700 ring-blue-100">Artikel · {{ $article->type }}</span>
                            <span class="ml-1 font-bold text-navy-950">{{ $article->title }}</span>
                            <p class="mt-1 text-xs text-slate-500">{{ $article->category->name }} · Diperbarui {{ $article->updated_at->translatedFormat('d M Y') }} · oleh {{ $article->author->name }}</p>
                            @if ($article->summary)<p class="mt-1 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($article->summary, 160) }}</p>@endif
                        </a>
                    @endforeach
                @endif
                @if (in_array($tab, ['semua', 'dokumen'], true))
                    @foreach ($results['dokumen'] as $document)
                        <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}" class="block p-4 transition hover:bg-slate-50">
                            <span class="ws-badge bg-emerald-50 text-emerald-700 ring-emerald-100">Dokumen · {{ $document->doc_type }}</span>
                            <span class="ml-1 font-bold text-navy-950">{{ $document->title }} (v{{ $document->current_version }})</span>
                            <p class="mt-1 text-xs text-slate-500">{{ $document->category->name }} · Diperbarui {{ $document->updated_at->translatedFormat('d M Y') }}</p>
                            @if ($document->description)<p class="mt-1 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($document->description, 160) }}</p>@endif
                        </a>
                    @endforeach
                @endif
                @if (in_array($tab, ['semua', 'glosarium'], true))
                    @foreach ($results['glosarium'] as $glossary)
                        <a href="{{ route('kms.kodifikasi.glosarium.index', ['q' => $glossary->term]) }}" class="block p-4 transition hover:bg-slate-50">
                            <span class="ws-badge bg-slate-100 text-slate-700 ring-slate-200">Glosarium</span>
                            <span class="ml-1 font-bold text-navy-950">{{ $glossary->term }}</span>
                            <p class="mt-1 text-sm text-slate-700">{{ \Illuminate\Support\Str::limit($glossary->definition, 200) }}</p>
                        </a>
                    @endforeach
                @endif
            </div>

            @if ($tab === 'semua')
                <p class="mt-3 text-xs text-slate-500">Menampilkan maksimal 5 hasil per jenis. Pilih tab untuk melihat semua hasil.</p>
            @else
                <div class="mt-4">{{ $results[$tab]->links() }}</div>
            @endif
        @endif
    @endif
@endsection
