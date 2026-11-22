@php
    $home = route('home');
    $navLinks = [
        ['id' => 'beranda', 'label' => 'Beranda'],
        ['id' => 'tentang', 'label' => 'Tentang'],
        ['id' => 'layanan', 'label' => 'Layanan'],
        ['id' => 'alur', 'label' => 'Alur Layanan'],
        ['id' => 'organisasi', 'label' => 'Organisasi'],
        ['id' => 'kontak', 'label' => 'Kontak'],
    ];
@endphp

{{-- Navbar publik. Portal KMS sengaja tidak ditampilkan di sini — hanya bisa dipilih setelah Login. --}}
<header class="fixed inset-x-0 top-0 z-50" data-header
        @if ($transparentHeader ?? false) data-transparent-capable data-transparent="true" @endif>
    <div class="header-main">
        <div class="container-page flex h-[72px] items-center justify-between gap-6">
            <a href="{{ $home }}" aria-label="{{ config('company.name') }} — Beranda" class="shrink-0">
                <span class="logo-dark"><x-logo /></span>
                <span class="logo-light"><x-logo light /></span>
            </a>

            <nav class="hidden items-center gap-1 lg:flex" aria-label="Navigasi utama">
                @foreach ($navLinks as $link)
                    <a href="{{ $home }}#{{ $link['id'] }}" class="nav-link" data-nav-link="{{ $link['id'] }}">{{ $link['label'] }}</a>
                @endforeach
            </nav>

            <div class="flex items-center gap-2">
                <a href="{{ route('login') }}" class="nav-login btn btn-primary hidden px-5 py-2.5 sm:inline-flex sm:text-sm">
                    <x-icon name="lock" class="size-4" />
                    Login
                </a>
                <button type="button" data-menu-toggle aria-controls="mobile-menu" aria-expanded="false"
                        class="menu-button inline-flex size-11 cursor-pointer items-center justify-center rounded-xl border transition lg:hidden">
                    <span class="sr-only">Buka menu</span>
                    <x-icon name="menu" class="size-6" data-menu-open />
                    <x-icon name="x" class="hidden size-6" data-menu-close />
                </button>
            </div>
        </div>

        {{-- Menu mobile --}}
        <div id="mobile-menu" class="hidden max-h-[calc(100svh-72px)] overflow-y-auto border-t border-slate-200 bg-white lg:hidden">
            <div class="container-page space-y-4 py-5">
                <nav class="grid gap-1 sm:grid-cols-2" aria-label="Navigasi mobile">
                    @foreach ($navLinks as $link)
                        <a href="{{ $home }}#{{ $link['id'] }}" data-menu-link data-nav-link="{{ $link['id'] }}"
                           class="nav-link-mobile rounded-lg px-4 py-3 text-base font-medium text-slate-700 transition hover:bg-slate-100">
                            {{ $link['label'] }}
                        </a>
                    @endforeach
                </nav>
                <a href="{{ route('login') }}" class="btn btn-primary w-full">
                    <x-icon name="lock" class="size-4" />
                    Login
                </a>
            </div>
        </div>
    </div>
</header>
