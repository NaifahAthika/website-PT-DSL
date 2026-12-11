@extends('layouts.repository')

@section('title', 'Beranda')

@section('content')
    <x-kms.page-header title="Beranda" eyebrow="Portal Pengetahuan"
                       :description="'Halo, '.auth()->user()->name.'. '.($isAdmin ? 'Ringkasan repositori pengetahuan.' : 'Pengetahuan terbaru dan yang paling sering dibaca.')" />

    @if ($isAdmin)
        {{-- Statistik administrasi (Gbr 3.14) --}}
        @php
            $cards = [
                ['label' => 'Dokumen Arsip', 'value' => $stats['documents'], 'href' => route('kms.kodifikasi.dokumen.index')],
                ['label' => 'Artikel Terbit', 'value' => $stats['published'], 'href' => route('kms.kodifikasi.artikel.index')],
                ['label' => 'Menunggu Verifikasi', 'value' => $stats['waiting'], 'href' => route('kms.kodifikasi.artikel.index', ['tab' => 'verifikasi'])],
                ['label' => 'Pengguna Aktif', 'value' => $stats['activeUsers'], 'href' => null],
            ];
        @endphp
        <div class="grid grid-cols-2 gap-3 lg:grid-cols-4">
            @foreach ($cards as $card)
                <div class="ws-card p-4">
                    <p class="text-xs text-slate-500 sm:text-sm">{{ $card['label'] }}</p>
                    @if ($card['href'])
                        <a href="{{ $card['href'] }}" class="mt-1 block text-3xl font-extrabold text-navy-950 tabular-nums hover:underline">{{ number_format($card['value'], 0, ',', '.') }}</a>
                    @else
                        <p class="mt-1 text-3xl font-extrabold text-navy-950 tabular-nums">{{ number_format($card['value'], 0, ',', '.') }}</p>
                    @endif
                </div>
            @endforeach
        </div>

        <p class="mt-3 flex flex-wrap gap-x-4 gap-y-1 text-sm text-slate-600">
            <span class="font-semibold text-slate-700">Artikel per status:</span>
            @foreach (\App\Models\KnowledgeArticle::STATUS_LABELS as $value => $label)
                <a href="{{ route('kms.kodifikasi.artikel.index', ['tab' => 'semua', 'status' => $value]) }}" class="hover:underline">{{ $label }} <strong class="tabular-nums">{{ (int) ($byStatus[$value] ?? 0) }}</strong></a>
            @endforeach
        </p>
    @endif

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        {{-- Artikel paling sering diakses --}}
        <section class="ws-card overflow-hidden">
            <h2 class="px-4 pt-4 pb-2 font-bold text-navy-950 sm:px-5">Artikel Paling Sering Diakses</h2>
            @forelse ($popular as $article)
                <a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="flex items-center gap-3 border-t border-slate-100 px-4 py-3 transition hover:bg-slate-50 sm:px-5">
                    <div class="min-w-0 flex-1">
                        <p class="font-semibold break-words text-navy-950">{{ $article->title }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $article->category->name }}</p>
                    </div>
                    <span class="flex shrink-0 items-center gap-1 text-sm text-slate-500 tabular-nums" title="Dilihat">
                        <x-icon name="eye" class="size-4" /> {{ number_format($article->view_count, 0, ',', '.') }}
                    </span>
                </a>
            @empty
                <x-kms.empty icon="book" title="Belum ada data akses" text="Jumlah akses dihitung setiap kali detail artikel terbit dibuka." />
            @endforelse
        </section>

        @if ($isAdmin)
            {{-- Aktivitas terbaru (NF-06) --}}
            <section class="ws-card">
                <h2 class="px-4 pt-4 font-bold text-navy-950">Aktivitas Terbaru</h2>
                @forelse ($activities as $activity)
                    <div class="border-b border-slate-100 px-4 py-3 last:border-b-0">
                        <p class="text-sm text-slate-800"><strong>{{ $activity->user?->name ?? 'Pengguna' }}</strong> — {{ $activity->description }}</p>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $activity->actionLabel() }} · {{ $activity->created_at->diffForHumans() }}</p>
                    </div>
                @empty
                    <x-kms.empty icon="clock" title="Belum ada aktivitas" />
                @endforelse
            </section>
        @else
            {{-- Artikel terbaru --}}
            <section class="ws-card">
                <h2 class="px-4 pt-4 font-bold text-navy-950">Artikel Terbaru</h2>
                @forelse ($latest as $article)
                    <a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="block border-b border-slate-100 px-4 py-3 transition last:border-b-0 hover:bg-slate-50">
                        <span class="font-semibold text-navy-950">{{ $article->title }}</span>
                        <p class="mt-0.5 text-xs text-slate-500">{{ $article->type }} · {{ $article->category->name }} · terbit {{ $article->published_at?->translatedFormat('d M Y') }} · oleh {{ $article->author->name }}</p>
                    </a>
                @empty
                    <x-kms.empty icon="book" title="Belum ada artikel terbit" />
                @endforelse
            </section>
        @endif
    </div>
@endsection
