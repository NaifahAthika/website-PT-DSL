@extends('layouts.repository')

@section('title', 'Artikel Pengetahuan')

@section('content')
    @php
        $tabLabels = ['terbit' => 'Terbit', 'verifikasi' => 'Perlu Verifikasi', 'semua' => 'Semua', 'saya' => 'Artikel Saya'];
        $browse = \Illuminate\Support\Arr::only($filters, ['kategori', 'jenis']);
        $showStatus = in_array($tab, ['saya', 'semua'], true);
        $emptyText = match (true) {
            $filters !== [] => 'Tidak ada artikel yang cocok dengan filter.',
            $tab === 'saya' => 'Bagikan pengalaman Anda menyelesaikan pekerjaan atau kendala dengan menulis artikel pertama.',
            $tab === 'verifikasi' => 'Tidak ada artikel yang menunggu verifikasi.',
            default => 'Belum ada artikel yang diterbitkan.',
        };
    @endphp

    <x-kms.page-header title="Artikel Pengetahuan" :eyebrow="number_format($articles->total(), 0, ',', '.').' artikel'"
                       description="Panduan kerja dan pengetahuan operasional, termasuk artikel yang Anda tulis.">
        <x-slot:actions>
            <a href="{{ route('kms.kodifikasi.artikel.create') }}" class="ws-btn ws-btn-primary">
                <x-icon name="pencil" class="size-4" /> Tulis Artikel
            </a>
        </x-slot:actions>
    </x-kms.page-header>

    {{-- Tab --}}
    <nav class="-mx-4 mb-4 overflow-x-auto border-b border-slate-200 px-4 sm:mx-0 sm:px-0" aria-label="Kelompok artikel">
        <ul class="flex gap-1">
            @foreach ($tabs as $key)
                <li>
                    <a href="{{ route('kms.kodifikasi.artikel.index', ['tab' => $key]) }}"
                       @class(['-mb-px flex items-center gap-1.5 border-b-2 px-3 py-2.5 text-sm font-semibold whitespace-nowrap',
                               'border-navy-800 text-navy-950' => $tab === $key,
                               'border-transparent text-slate-500 hover:text-slate-800' => $tab !== $key])
                       @if ($tab === $key) aria-current="page" @endif>
                        {{ $tabLabels[$key] }}
                        @if (in_array($key, ['saya', 'verifikasi'], true) && $tabCounts[$key])
                            <span @class(['rounded-full px-1.5 py-0.5 text-[11px] leading-none font-bold tabular-nums',
                                          'bg-gold-400 text-navy-950' => $key === 'verifikasi',
                                          'bg-slate-100 text-slate-600' => $key === 'saya'])>{{ $tabCounts[$key] }}</span>
                        @endif
                    </a>
                </li>
            @endforeach
        </ul>
    </nav>

    {{-- Filter jelajah (kata kunci lewat Pencarian di bar atas) --}}
    <form method="GET" action="{{ route('kms.kodifikasi.artikel.index') }}" class="mb-3 flex flex-col gap-2 sm:flex-row">
        <input type="hidden" name="tab" value="{{ $tab }}">
        @if ($status)<input type="hidden" name="status" value="{{ $status }}">@endif
        @if (filled($filters['q'] ?? null))<input type="hidden" name="q" value="{{ $filters['q'] }}">@endif

        <label for="kategori" class="sr-only">Kategori</label>
        <select id="kategori" name="kategori" class="ws-input sm:w-56">
            <option value="">Semua kategori</option>
            @include('kms.kodifikasi.dokumen._category-options', ['selected' => $filters['kategori'] ?? null])
        </select>

        <label for="jenis" class="sr-only">Jenis</label>
        <select id="jenis" name="jenis" class="ws-input sm:w-48">
            <option value="">Semua jenis</option>
            @foreach ($types as $type)
                <option value="{{ $type }}" @selected(($filters['jenis'] ?? null) === $type)>{{ $type }}</option>
            @endforeach
        </select>

        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="funnel" class="size-4" /> Terapkan</button>
        @if ($browse)
            <a href="{{ route('kms.kodifikasi.artikel.index', array_filter(['tab' => $tab, 'status' => $status])) }}" class="ws-btn ws-btn-ghost">Reset</a>
        @endif
    </form>

    @include('kms.kodifikasi._active-query', ['route' => 'kms.kodifikasi.artikel.index'])

    @if ($showStatus)
        <nav class="mb-3 flex flex-wrap gap-1.5" aria-label="Filter status">
            @php $keep = array_filter(['tab' => $tab, ...$browse]); @endphp
            <a href="{{ route('kms.kodifikasi.artikel.index', $keep) }}"
               @class(['ws-badge px-2.5 py-1', 'bg-navy-800 text-white ring-navy-800' => ! $status, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $status])
               @if (! $status) aria-current="true" @endif>
                Semua status <span class="tabular-nums opacity-70">{{ $statusCounts->sum() }}</span>
            </a>
            @foreach (\App\Models\KnowledgeArticle::STATUS_LABELS as $value => $label)
                <a href="{{ route('kms.kodifikasi.artikel.index', [...$keep, 'status' => $value]) }}"
                   @class(['ws-badge px-2.5 py-1', 'bg-navy-800 text-white ring-navy-800' => $status === $value, 'bg-white text-slate-700 ring-slate-200 hover:bg-slate-50' => $status !== $value])
                   @if ($status === $value) aria-current="true" @endif>
                    {{ $label }} <span class="tabular-nums opacity-70">{{ $statusCounts[$value] ?? 0 }}</span>
                </a>
            @endforeach
        </nav>
    @endif

    <div class="ws-card divide-y divide-slate-100 overflow-hidden">
        @forelse ($articles as $article)
            @include('kms.kodifikasi.artikel._row', ['showStatus' => $showStatus, 'showNote' => $tab === 'saya'])
        @empty
            <x-kms.empty :icon="$tab === 'saya' ? 'pencil' : 'book'" :title="$tab === 'saya' && $filters === [] ? 'Belum ada kontribusi' : 'Belum ada artikel'" :text="$emptyText" />
        @endforelse
    </div>

    <div class="mt-4">{{ $articles->links() }}</div>
@endsection
