@extends('layouts.repository')

@section('title', 'Pencarian Pengetahuan')

@section('content')
    @php
        $tabs = ['semua' => 'Semua', 'artikel' => 'Artikel', 'dokumen' => 'Dokumen', 'glosarium' => 'Glosarium'];
        $total = $searched ? array_sum($counts) : 0;
        $advanced = \Illuminate\Support\Arr::except($filters, ['q']);
    @endphp

    <x-kms.page-header title="Pencarian Pengetahuan" :eyebrow="$searched ? number_format($total, 0, ',', '.').' hasil' : null"
                       :description="filled($filters['q'] ?? null) ? 'Hasil untuk “'.$filters['q'].'” pada artikel terbit, dokumen, dan glosarium.' : 'Cari artikel terbit, dokumen acuan, dan istilah glosarium sekaligus lewat kotak pencarian di atas.'" />

    {{-- Filter lanjutan; kata kunci diketik di kotak pencarian bar atas --}}
    <details class="ws-card group mb-4" @if ($advanced) open @endif>
        <summary class="flex cursor-pointer list-none items-center justify-between gap-2 px-4 py-3 text-sm font-semibold text-navy-950">
            <span class="inline-flex items-center gap-2">
                <x-icon name="funnel" class="size-4" /> Filter lanjutan
                @if ($advanced)<span class="rounded-full bg-navy-800 px-1.5 py-0.5 text-[11px] leading-none text-white">{{ count($advanced) }}</span>@endif
            </span>
            <x-icon name="chevron-right" class="size-4 text-slate-400 transition group-open:rotate-90" />
        </summary>
        <form method="GET" action="{{ route('kms.kodifikasi.pencarian') }}" class="grid gap-3 border-t border-slate-100 p-4 sm:grid-cols-2 lg:grid-cols-5 lg:items-end">
            @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif
            <div>
                <label for="kategori" class="ws-label">Kategori</label>
                <select id="kategori" name="kategori" class="ws-input">
                    <option value="">Semua kategori</option>
                    @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
                </select>
            </div>
            <div>
                <label for="jenis" class="ws-label">Jenis</label>
                <select id="jenis" name="jenis" class="ws-input">
                    <option value="">Semua jenis</option>
                    @foreach ($types as $type)
                        <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="tag" class="ws-label">Tag</label>
                <select id="tag" name="tag" class="ws-input">
                    <option value="">Semua tag</option>
                    @foreach ($tags as $tag)
                        <option value="{{ $tag }}" @selected(mb_strtolower($filters['tag'] ?? '') === mb_strtolower($tag))>{{ $tag }}</option>
                    @endforeach
                </select>
            </div>
            <div>
                <label for="dari" class="ws-label">Diperbarui dari</label>
                <input id="dari" name="dari" type="date" value="{{ $filters['dari'] ?? '' }}" class="ws-input">
            </div>
            <div>
                <label for="sampai" class="ws-label">Sampai</label>
                <input id="sampai" name="sampai" type="date" value="{{ $filters['sampai'] ?? '' }}" class="ws-input">
            </div>
            <div class="flex gap-2 sm:col-span-2 lg:col-span-5 lg:justify-end">
                @if ($advanced)
                    <a href="{{ route('kms.kodifikasi.pencarian', array_filter(['q' => $filters['q'] ?? null])) }}" class="ws-btn ws-btn-ghost">Reset filter</a>
                @endif
                <button type="submit" class="ws-btn ws-btn-primary flex-1 sm:flex-none"><x-icon name="search" class="size-4" /> Terapkan</button>
            </div>
        </form>
    </details>

    @if (! $searched)
        <div class="ws-card p-6 text-sm text-slate-600">
            Ketik kata kunci pada kotak pencarian di atas atau gunakan filter lanjutan.
            @include('kms.kodifikasi.pencarian._suggestions')
        </div>
    @else
        <nav class="-mx-4 mb-3 overflow-x-auto border-b border-slate-200 px-4 sm:mx-0 sm:px-0" aria-label="Jenis hasil">
            <ul class="flex gap-1">
                @foreach ($tabs as $key => $label)
                    <li>
                        <a href="{{ route('kms.kodifikasi.pencarian', [...$filters, 'tab' => $key]) }}"
                           @class(['-mb-px block border-b-2 px-3 py-2.5 text-sm font-semibold whitespace-nowrap', 'border-navy-800 text-navy-950' => $tab === $key, 'border-transparent text-slate-500 hover:text-slate-800' => $tab !== $key])
                           @if ($tab === $key) aria-current="page" @endif>
                            {{ $label }} ({{ $key === 'semua' ? $total : $counts[$key] }})
                        </a>
                    </li>
                @endforeach
            </ul>
        </nav>

        @if ($total === 0)
            <div class="ws-card p-6 text-sm text-slate-600">
                <p class="font-semibold text-slate-900">Tidak ada pengetahuan yang cocok.</p>
                <p class="mt-1">Periksa ejaan, gunakan kata kunci yang lebih umum, atau kurangi filter.</p>
                @include('kms.kodifikasi.pencarian._suggestions')
            </div>
        @else
            <div class="ws-card divide-y divide-slate-100 overflow-hidden">
                @if (in_array($tab, ['semua', 'artikel'], true))
                    @foreach ($results['artikel'] as $article)
                        @include('kms.kodifikasi.artikel._row', ['prefix' => 'Artikel'])
                    @endforeach
                @endif
                @if (in_array($tab, ['semua', 'dokumen'], true))
                    @foreach ($results['dokumen'] as $document)
                        @include('kms.kodifikasi.dokumen._row', ['prefix' => 'Dokumen'])
                    @endforeach
                @endif
                @if (in_array($tab, ['semua', 'glosarium'], true))
                    @foreach ($results['glosarium'] as $glossary)
                        <a href="{{ route('kms.kodifikasi.glosarium.index', ['q' => $glossary->term]) }}" class="block px-4 py-3.5 transition hover:bg-slate-50 sm:px-5">
                            <span class="ws-badge bg-slate-100 text-slate-700 ring-slate-200">Glosarium</span>
                            <p class="mt-1.5 font-bold break-words text-navy-950">{{ $glossary->term }}</p>
                            <p class="mt-1 line-clamp-2 text-sm text-slate-600">{{ $glossary->definition }}</p>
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
