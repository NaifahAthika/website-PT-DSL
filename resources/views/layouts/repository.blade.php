{{--
    Layout "Portal Pengetahuan" — KMS Strategi Kodifikasi (Bagian 2).
    Gaya mengikuti DSL Workspace (kelas .ws-*): sidebar tetap di layar lebar, menu laci di HP/tablet
    (resources/js/kms-kodifikasi.js). Bar atas berisi satu kotak Pencarian Pengetahuan (F-09) untuk semua halaman.
    Menu Administrasi hanya tampil untuk Administrator/Knowledge Manager.
--}}
@php
    $me = auth()->user();
    $waiting = $me->isAdmin() ? \App\Models\KnowledgeArticle::where('status', \App\Models\KnowledgeArticle::STATUS_MENUNGGU)->count() : 0;
    $nav = [
        ['route' => 'kms.kodifikasi.beranda', 'active' => 'kms.kodifikasi.beranda', 'icon' => 'home', 'label' => 'Beranda'],
        ['route' => 'kms.kodifikasi.artikel.index', 'active' => 'kms.kodifikasi.artikel.*', 'icon' => 'book', 'label' => 'Artikel Pengetahuan', 'badge' => $waiting],
        ['route' => 'kms.kodifikasi.dokumen.index', 'active' => 'kms.kodifikasi.dokumen.*', 'icon' => 'document', 'label' => 'Arsip Dokumen'],
        ['route' => 'kms.kodifikasi.glosarium.index', 'active' => 'kms.kodifikasi.glosarium.*', 'icon' => 'list', 'label' => 'Glosarium'],
    ];
    $admin = [
        ['route' => 'kms.kodifikasi.kategori.index', 'active' => 'kms.kodifikasi.kategori.*', 'icon' => 'grid', 'label' => 'Kelola Kategori'],
        ['route' => 'kms.kodifikasi.laporan.index', 'active' => 'kms.kodifikasi.laporan.*', 'icon' => 'chart', 'label' => 'Laporan'],
    ];
    $searchTerm = request()->routeIs('kms.kodifikasi.pencarian') ? request()->query('q') : null;
@endphp
<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    <meta charset="utf-8">
    <meta name="viewport" content="width=device-width, initial-scale=1">
    <meta name="csrf-token" content="{{ csrf_token() }}">
    <meta name="robots" content="noindex">
    <meta name="theme-color" content="#172238">
    <title>@hasSection('title')@yield('title') | @endif Portal Pengetahuan DSL</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/kms-kodifikasi.js'])
</head>
<body class="min-h-screen bg-slate-100/70 text-slate-700">
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

    {{-- ===================== Sidebar (laci di HP) ===================== --}}
    <div data-sidebar-backdrop class="ws-backdrop fixed inset-0 z-40 bg-navy-950/50 lg:hidden" aria-hidden="true"></div>

    <aside id="ws-sidebar" aria-label="Navigasi portal pengetahuan"
           class="ws-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col overflow-hidden bg-gradient-to-b from-navy-900 to-navy-950">
        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-gold-400 to-gold-600" aria-hidden="true"></span>

        <div class="flex h-[72px] shrink-0 items-center justify-between gap-2 px-5">
            <a href="{{ route('kms.kodifikasi.beranda') }}" aria-label="Beranda Portal Pengetahuan"><x-logo light /></a>
            <button type="button" data-sidebar-close class="rounded-lg p-1.5 text-navy-200 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <p class="mx-5 mb-2 inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-gold-300">
            <x-icon name="book" class="size-3.5" /> Portal Pengetahuan
        </p>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" class="ws-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                            <span class="flex-1">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="rounded-full bg-gold-400 px-1.5 py-0.5 text-[11px] leading-none font-bold text-navy-950" title="Menunggu verifikasi"><span class="sr-only">(</span>{{ $item['badge'] }}<span class="sr-only"> menunggu verifikasi)</span></span>
                            @endif
                        </a>
                    </li>
                @endforeach
            </ul>

            @if ($me->isAdmin())
                <div>
                    <p class="px-3 text-[11px] font-bold tracking-[0.16em] text-navy-400 uppercase">Administrasi</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($admin as $item)
                            <li>
                                <a href="{{ route($item['route']) }}" class="ws-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                                    <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                                    <span>{{ $item['label'] }}</span>
                                </a>
                            </li>
                        @endforeach
                    </ul>
                </div>
            @endif

            <div>
                <p class="px-3 text-[11px] font-bold tracking-[0.16em] text-navy-400 uppercase">Modul Penugasan</p>
                <ul class="mt-2 space-y-1">
                    <li>
                        <a href="{{ route('kms.personalisasi') }}" class="ws-nav-link">
                            <x-icon name="clipboard" class="size-5 shrink-0" />
                            <span class="flex-1">Portal Penugasan</span>
                            <x-icon name="arrow-up-right" class="size-3.5 opacity-60" />
                        </a>
                    </li>
                </ul>
            </div>
        </nav>

        <div class="shrink-0 border-t border-white/10 p-3">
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

    {{-- ===================== Konten ===================== --}}
    <div class="lg:pl-64" data-sidebar-content>
        {{-- Bar atas: tombol menu (HP) + Pencarian Pengetahuan untuk semua halaman --}}
        <header class="sticky top-0 z-30 border-b border-slate-200/80 bg-white/90 backdrop-blur">
            <div class="flex h-16 items-center gap-2 px-4 sm:px-6 lg:px-8">
                <button type="button" data-sidebar-open aria-label="Buka menu" aria-controls="ws-sidebar" aria-expanded="false"
                        class="-ml-1 flex size-10 shrink-0 cursor-pointer items-center justify-center rounded-lg text-navy-900 transition hover:bg-slate-100 lg:hidden">
                    <x-icon name="menu" class="size-6" />
                </button>

                <form method="GET" action="{{ route('kms.kodifikasi.pencarian') }}" role="search" class="relative min-w-0 flex-1 lg:max-w-2xl">
                    <label for="cari-global" class="sr-only">Cari artikel, dokumen, atau istilah</label>
                    <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
                    <input id="cari-global" name="q" type="search" value="{{ $searchTerm }}" maxlength="100"
                           placeholder="Cari artikel, dokumen, atau istilah…" class="ws-input rounded-full bg-slate-50 pl-9">
                </form>
            </div>
        </header>

        <main id="konten" class="w-full px-4 py-6 sm:px-6 lg:px-8">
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
        </main>
    </div>
</body>
</html>
