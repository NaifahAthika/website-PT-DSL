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
                ['label' => 'Artikel Terbit', 'value' => $stats['published'], 'href' => route('kms.kodifikasi.artikel.index', ['status' => 'terbit'])],
                ['label' => 'Menunggu Verifikasi', 'value' => $stats['waiting'], 'href' => route('kms.kodifikasi.artikel.index', ['status' => 'menunggu_verifikasi'])],
                ['label' => 'Pengguna Aktif', 'value' => $stats['activeUsers'], 'href' => null],
            ];
        @endphp
        <div class="grid gap-3 sm:grid-cols-2 lg:grid-cols-4">
            @foreach ($cards as $card)
                <div class="ws-card p-4">
                    <p class="text-sm text-slate-500">{{ $card['label'] }}</p>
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
                <a href="{{ route('kms.kodifikasi.artikel.index', ['status' => $value]) }}" class="hover:underline">{{ $label }} <strong class="tabular-nums">{{ (int) ($byStatus[$value] ?? 0) }}</strong></a>
            @endforeach
        </p>
    @endif

    <div class="mt-5 grid gap-4 lg:grid-cols-2">
        {{-- Artikel paling sering diakses --}}
        <section class="ws-card overflow-x-auto">
            <h2 class="px-4 pt-4 font-bold text-navy-950">Artikel Paling Sering Diakses</h2>
            @if ($popular->isEmpty())
                <x-kms.empty icon="book" title="Belum ada data akses" text="Jumlah akses dihitung setiap kali detail artikel terbit dibuka." />
            @else
                <table class="ws-table mt-2">
                    <thead><tr><th>Judul Artikel</th><th>Kategori</th><th class="text-right">Dilihat</th></tr></thead>
                    <tbody>
                        @foreach ($popular as $article)
                            <tr>
                                <td><a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="font-semibold text-navy-950 hover:underline">{{ $article->title }}</a></td>
                                <td>{{ $article->category->name }}</td>
                                <td class="text-right tabular-nums">{{ number_format($article->view_count, 0, ',', '.') }}</td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            @endif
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
