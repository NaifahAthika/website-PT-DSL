@extends('layouts.repository')

@section('title', 'Beranda')

@section('content')
    <x-kms.page-header title="Beranda" :eyebrow="now()->translatedFormat('l, d F Y')"
                       :description="'Halo, '.auth()->user()->name.'. '.($isAdmin ? 'Ringkasan repositori pengetahuan.' : 'Pengetahuan terbaru dan yang paling sering dibaca.')" />

    @if ($isAdmin)
        {{-- Statistik administrasi (Gbr 3.14). Antrean verifikasi dibuat menonjol karena satu-satunya angka yang menuntut tindakan Admin. --}}
        @php
            $cards = [
                ['label' => 'Dokumen Arsip', 'value' => $stats['documents'], 'href' => route('kms.kodifikasi.dokumen.index')],
                ['label' => 'Artikel Terbit', 'value' => $stats['published'], 'href' => route('kms.kodifikasi.artikel.index')],
                ['label' => 'Pengguna Aktif', 'value' => $stats['activeUsers'], 'href' => null],
            ];
            $waiting = (int) $stats['waiting'];
        @endphp
        <div class="grid gap-3 lg:grid-cols-[minmax(0,2fr)_minmax(0,3fr)]">
            <div @class(['ws-card flex flex-col justify-between gap-4 p-5 sm:flex-row sm:items-end lg:flex-col lg:items-start',
                         'border-navy-900 bg-navy-900 text-white' => $waiting > 0])>
                <div>
                    <p @class(['text-sm font-semibold', 'text-navy-200' => $waiting > 0, 'text-slate-500' => $waiting === 0])>Menunggu Verifikasi</p>
                    <p @class(['mt-1 text-5xl font-extrabold tabular-nums', 'text-gold-300' => $waiting > 0, 'text-navy-950' => $waiting === 0])>{{ number_format($waiting, 0, ',', '.') }}</p>
                    <p @class(['mt-1 text-sm', 'text-navy-100' => $waiting > 0, 'text-slate-500' => $waiting === 0])>
                        {{ $waiting > 0 ? 'Artikel kontribusi pegawai menunggu keputusan Anda.' : 'Antrean kosong. Semua kontribusi sudah diputuskan.' }}
                    </p>
                </div>
                @if ($waiting > 0)
                    <a href="{{ route('kms.kodifikasi.artikel.index', ['tab' => 'verifikasi']) }}" class="ws-btn ws-btn-gold">Tinjau Antrean</a>
                @endif
            </div>

            <div class="grid grid-cols-3 gap-3">
                @foreach ($cards as $card)
                    <div class="ws-card p-4">
                        <p class="text-xs text-slate-500 sm:text-sm">{{ $card['label'] }}</p>
                        @if ($card['href'])
                            <a href="{{ $card['href'] }}" class="mt-1 block text-2xl font-extrabold text-navy-950 tabular-nums hover:underline sm:text-3xl">{{ number_format($card['value'], 0, ',', '.') }}</a>
                        @else
                            <p class="mt-1 text-2xl font-extrabold text-navy-950 tabular-nums sm:text-3xl">{{ number_format($card['value'], 0, ',', '.') }}</p>
                        @endif
                    </div>
                @endforeach
            </div>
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
                        <p class="text-sm text-slate-800"><strong>{{ $activity->user?->name ?? 'Pengguna' }}</strong> {{ \Illuminate\Support\Str::lcfirst($activity->description) }}</p>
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
