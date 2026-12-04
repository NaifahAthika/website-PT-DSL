{{--
    Layout "DSL Workspace" — KMS Strategi Personalisasi (Bagian 3).
    Sidebar navy + aksen emas (senada company profile), konten di latar slate terang.
    Menu Data Pegawai & Laporan khusus Supervisor.
--}}
@inject('notificationService', 'App\Services\Kms\NotificationService')
@php
    $me = auth()->user();
    $unread = $notificationService->unreadCount($me);
    $nav = [
        ['route' => 'kms.personalisasi', 'active' => 'kms.personalisasi', 'icon' => 'home', 'label' => 'Beranda'],
        ['route' => 'kms.personalisasi.tugas.index', 'active' => 'kms.personalisasi.tugas.index', 'icon' => 'list', 'label' => 'Tugas Saya'],
        ['route' => 'kms.personalisasi.papan', 'active' => 'kms.personalisasi.papan', 'icon' => 'board', 'label' => 'Papan Tugas'],
        ['route' => 'kms.personalisasi.kalender', 'active' => 'kms.personalisasi.kalender', 'icon' => 'calendar', 'label' => 'Kalender'],
        ['route' => 'kms.personalisasi.notifikasi.index', 'active' => 'kms.personalisasi.notifikasi.*', 'icon' => 'bell', 'label' => 'Notifikasi', 'badge' => $unread],
    ];
    $manage = [
        ['route' => 'kms.personalisasi.pegawai.index', 'active' => 'kms.personalisasi.pegawai.*', 'icon' => 'users', 'label' => 'Data Pegawai'],
        ['route' => 'kms.personalisasi.laporan', 'active' => 'kms.personalisasi.laporan*', 'icon' => 'chart', 'label' => 'Laporan'],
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
    <title>@hasSection('title')@yield('title') — @endif DSL Workspace</title>
    @fonts
    @vite(['resources/css/app.css', 'resources/js/kms-personalisasi.js'])
</head>
<body class="min-h-screen bg-slate-100/70 text-slate-700" data-workspace>
    <a href="#konten" class="sr-only focus:not-sr-only focus:fixed focus:top-2 focus:left-2 focus:z-[60] focus:rounded-lg focus:bg-white focus:px-3 focus:py-2">Lewati ke konten</a>

    {{-- ===================== Sidebar ===================== --}}
    <div data-sidebar-backdrop class="ws-backdrop fixed inset-0 z-40 bg-navy-950/50 lg:hidden" aria-hidden="true"></div>

    <aside id="ws-sidebar" data-sidebar aria-label="Navigasi workspace"
           class="ws-sidebar fixed inset-y-0 left-0 z-50 flex w-64 flex-col overflow-hidden bg-gradient-to-b from-navy-900 to-navy-950">
        {{-- strip emas khas company profile --}}
        <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-gold-400 to-gold-600" aria-hidden="true"></span>

        <div class="flex h-[72px] shrink-0 items-center justify-between gap-2 px-5">
            <a href="{{ route('kms.personalisasi') }}" aria-label="Beranda DSL Workspace"><x-logo light /></a>
            <button type="button" data-sidebar-close class="rounded-lg p-1.5 text-navy-200 hover:bg-white/10 hover:text-white lg:hidden" aria-label="Tutup menu">
                <x-icon name="x" class="size-5" />
            </button>
        </div>

        <p class="mx-5 mb-2 inline-flex w-fit items-center gap-1.5 rounded-full bg-white/10 px-2.5 py-1 text-[11px] font-semibold text-gold-300">
            <x-icon name="clipboard" class="size-3.5" /> Portal Penugasan
        </p>

        <nav class="flex-1 space-y-6 overflow-y-auto px-3 py-4">
            <ul class="space-y-1">
                @foreach ($nav as $item)
                    <li>
                        <a href="{{ route($item['route']) }}" class="ws-nav-link" @if (request()->routeIs($item['active'])) aria-current="page" @endif>
                            <x-icon :name="$item['icon']" class="size-5 shrink-0" />
                            <span class="flex-1">{{ $item['label'] }}</span>
                            @if (! empty($item['badge']))
                                <span class="rounded-full bg-gold-400 px-1.5 py-0.5 text-[11px] leading-none font-bold text-navy-950">{{ $item['badge'] > 99 ? '99+' : $item['badge'] }}</span>
                            @endif
                        </a>
                    </li>
                @endforeach
                <li>
                    <a href="{{ route('kms.kodifikasi') }}" class="ws-nav-link">
                        <x-icon name="book" class="size-5 shrink-0" />
                        <span class="flex-1">Panduan Kerja (SOP)</span>
                        <x-icon name="arrow-up-right" class="size-3.5 opacity-60" />
                    </a>
                </li>
            </ul>

            @if ($me->isSupervisor())
                <div>
                    <p class="px-3 text-[11px] font-bold tracking-[0.16em] text-navy-400 uppercase">Kelola</p>
                    <ul class="mt-2 space-y-1">
                        @foreach ($manage as $item)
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
        </nav>

        <div class="shrink-0 border-t border-white/10 p-3">
            <div class="flex items-center gap-3 rounded-xl bg-white/5 p-2.5">
                <span class="flex size-9 shrink-0 items-center justify-center rounded-full bg-gold-400 text-xs font-extrabold text-navy-950">{{ $me->initials() }}</span>
                <div class="min-w-0 flex-1 leading-tight">
                    <p class="truncate text-sm font-semibold text-white">{{ $me->firstName() }}</p>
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
    <div class="lg:pl-64">
        {{-- Tombol mengambang: menu (HP) di kiri atas, notifikasi emas di kanan atas — tanpa bar atas --}}
        <button type="button" data-sidebar-open aria-label="Buka menu" aria-controls="ws-sidebar" aria-expanded="false"
                class="fixed top-4 left-4 z-30 flex size-11 cursor-pointer items-center justify-center rounded-full bg-navy-900 text-white shadow-lg shadow-navy-900/30 transition hover:bg-navy-700 lg:hidden">
            <x-icon name="menu" class="size-5" />
        </button>

        <a href="{{ route('kms.personalisasi.notifikasi.index') }}" aria-label="Notifikasi ({{ $unread }} belum dibaca)" title="Notifikasi"
           @class([
               'group fixed top-4 right-4 z-30 flex size-11 items-center justify-center rounded-full bg-gradient-to-br from-gold-300 to-gold-500 text-navy-950 shadow-lg shadow-gold-600/40 ring-4 ring-white transition duration-300 hover:scale-110 hover:shadow-xl lg:top-5 lg:right-6',
               'ring-gold-200' => request()->routeIs('kms.personalisasi.notifikasi.*'),
           ])>
            @if ($unread)
                <span class="absolute inset-0 animate-ping rounded-full bg-gold-400/50" aria-hidden="true"></span>
            @endif
            <x-icon name="bell" class="relative size-5 transition group-hover:rotate-12" />
            @if ($unread)
                <span class="absolute -top-1 -right-1 flex h-5 min-w-5 items-center justify-center rounded-full bg-red-600 px-1 text-[11px] font-bold text-white ring-2 ring-white">{{ $unread > 9 ? '9+' : $unread }}</span>
            @endif
        </a>

        <main id="konten" class="w-full px-4 pt-[4.5rem] pb-6 sm:px-6 lg:py-6 lg:pr-24 lg:pl-8">
            @if (session('status'))
                <div class="mb-4 flex items-start gap-2.5 rounded-xl border border-emerald-200 bg-emerald-50 px-4 py-3 text-sm text-emerald-800" role="status" data-flash>
                    <x-icon name="check-circle" class="mt-0.5 size-4 shrink-0" />
                    <span>{{ session('status') }}</span>
                </div>
            @endif

            @if ($errors->any() && ! View::hasSection('inline_errors'))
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

    <div data-toast-region class="pointer-events-none fixed right-4 bottom-4 left-4 z-[70] flex flex-col items-end gap-2 sm:left-auto" aria-live="polite"></div>
</body>
</html>
