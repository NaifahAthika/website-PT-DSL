{{--
    Layout "Portal Pengetahuan" — KMS Strategi Kodifikasi (Bagian 2).
    Gaya mengikuti DSL Workspace (kelas .ws-*), tanpa JavaScript: di layar lebar sidebar tetap,
    di HP/tablet menjadi bar atas dengan menu yang dapat digeser.
    Menu Administrasi hanya tampil untuk Administrator/Knowledge Manager.
--}}
@php
    $me = auth()->user();
    $nav = [
        ['route' => 'kms.kodifikasi.beranda', 'active' => 'kms.kodifikasi.beranda', 'icon' => 'home', 'label' => 'Beranda'],
        ['route' => 'kms.kodifikasi.artikel.index', 'active' => 'kms.kodifikasi.artikel.*', 'icon' => 'book', 'label' => 'Artikel Pengetahuan',
            'badge' => $me->isAdmin() ? \App\Models\KnowledgeArticle::where('status', \App\Models\KnowledgeArticle::STATUS_MENUNGGU)->count() : 0],
        ['route' => 'kms.kodifikasi.pencarian', 'active' => 'kms.kodifikasi.pencarian', 'icon' => 'search', 'label' => 'Pencarian'],
        ['route' => 'kms.kodifikasi.dokumen.index', 'active' => 'kms.kodifikasi.dokumen.*', 'icon' => 'document', 'label' => 'Arsip Dokumen'],
        ['route' => 'kms.kodifikasi.glosarium.index', 'active' => 'kms.kodifikasi.glosarium.*', 'icon' => 'list', 'label' => 'Glosarium'],
        ['route' => 'kms.kodifikasi.kontribusi.index', 'active' => 'kms.kodifikasi.kontribusi.*', 'icon' => 'pencil', 'label' => 'Kontribusi Saya'],
    ];
    $admin = [
        ['route' => 'kms.kodifikasi.kategori.index', 'active' => 'kms.kodifikasi.kategori.*', 'icon' => 'grid', 'label' => 'Kelola Kategori'],
        ['route' => 'kms.kodifikasi.laporan.index', 'active' => 'kms.kodifikasi.laporan.*', 'icon' => 'chart', 'label' => 'Laporan'],
    ];
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#172238">
    <title>@hasSection('title')@yield('title') — @endif Portal Pengetahuan DSL</title>
    @fonts
    @vite(['resources/css/app.css'])
</head>
<body class="min-h-screen bg-slate-100/70 text-slate-700">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

    <aside aria-label="Navigasi portal pengetahuan"
           class="relative flex flex-col bg-gradient-to-b from-navy-900 to-navy-950 lg:fixed lg:inset-y-0 lg:left-0 lg:z-40 lg:w-64">
        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-gold-400 to-gold-600" aria-hidden="true"></span>

        <div class="flex h-16 shrink-0 items-center justify-between gap-2 px-5 lg:h-[72px]">
            <a href="{{ route('kms.kodifikasi.beranda') }}" aria-label="Beranda Portal Pengetahuan"><x-logo light /></a>
            <p class="inline-flex items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-gold-300 lg:hidden">
                <x-icon name="book" class="size-3.5" /> Portal Pengetahuan
            </p>
        </div>

        <p class="mx-5 mb-2 hidden w-fit items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-gold-300 lg:inline-flex">
            <x-icon name="book" class="size-3.5" /> Portal Pengetahuan
        </p>

        <nav class="flex gap-1 overflow-x-auto px-3 pb-3 lg:flex-1 lg:flex-col lg:gap-6 lg:overflow-visible lg:py-4">
            <ul class="flex gap-1 lg:flex-col">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" class="ws-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                            <span class="whitespace-nowrap lg:flex-1">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="rounded-full bg-gold-400 px-1.5 py-0.5 text-[11px] leading-none font-bold text-navy-950" title="Menunggu verifikasi">{{ $item['badge'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($me->isAdmin())
                <div class="flex gap-1 lg:block">
                    <p class="hidden px-3 text-[11px] font-bold tracking-[0.16em] text-navy-400 uppercase lg:block">Administrasi</p>
                    <ul class="flex gap-1 lg:mt-2 lg:flex-col">
                        @foreach ($admin as $item)
                            <li>
                                <a href="{{ route($item['route']) }}" class="ws-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                                    <span class="whitespace-nowrap">{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div class="flex gap-1 lg:block">
                <p class="hidden px-3 text-[11px] font-bold tracking-[0.16em] text-navy-400 uppercase lg:block">Modul Penugasan</p>
                <ul class="flex gap-1 lg:mt-2 lg:flex-col">
                    <li>
                        <a href="{{ route('kms.personalisasi') }}" class="ws-nav-link">
                            <x-icon name="clipboard" class="size-5 shrink-0" />
                            <span class="whitespace-nowrap">Portal Penugasan</span>
                            <x-icon name="arrow-up-right" class="size-3.5 opacity-60" />
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="hidden shrink-0 border-t border-white/10 p-3 lg:block">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5">
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-white">{{ $me->name }}</p>
                    <p class="truncate text-xs text-navy-300">{{ $me->roleLabel() }}</p>
                </div>
                <a href="{{ route('portal') }}" class="rounded-lg p-1.5 text-navy-300 transition hover:bg-white/10 hover:text-white" title="Ganti portal" aria-label="Ganti portal">
                    <x-icon name="grid" class="size-[18px]" />
                </a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="cursor-pointer rounded-lg p-1.5 text-navy-300 transition hover:bg-red-500/15 hover:text-red-300" title="Keluar" aria-label="Keluar">
                        <x-icon name="logout" class="size-[18px]" />
                    </button>
                </form>
            </div>
        </div>
    </aside>

    <main id="konten" class="w-full px-4 py-6 sm:px-6 lg:pr-8 lg:pl-72">
        @if (session('status'))
            <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status">
                <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0" />
                <span>{{ session('status') }}</span>
            </div>
        @endif

        @if ($errors->any())
            <div class="mb-4 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                <ul class="list-disc space-y-0.5 pl-5">
                    @foreach ($errors->all() as $error)
                        <li>{{ $error }}</li>
                    @endforeach
                </ul>
            </div>
        @endif

        @yield('content')

        {{-- Akun & keluar untuk layar kecil (di layar lebar ada di sidebar) --}}
        <div class="mt-8 flex items-center justify-between gap-3 border-t border-slate-200 pt-4 text-sm lg:hidden">
            <span class="min-w-0 truncate text-slate-600">{{ $me->name }} · {{ $me->roleLabel() }}</span>
            <span class="flex shrink-0 items-center gap-2">
                <a href="{{ route('portal') }}" class="ws-btn ws-btn-ghost">Ganti portal</a>
                <form method="POST" action="{{ route('logout') }}">
                    @csrf
                    <button type="submit" class="ws-btn ws-btn-ghost">Keluar</button>
                </form>
            </span>
        </div>
    </main>
</body>
</html>
