<!DOCTYPE html>
<html lang="{{ str_replace('_', '-', app()->getLocale()) }}">
<head>
    @section('title', 'Login')
    @include('partials.head')
</head>
<body class="min-h-screen bg-white">
    <div class="grid min-h-screen lg:grid-cols-2">
        {{-- Panel foto (desktop) --}}
        <aside class="relative isolate hidden overflow-hidden bg-navy-950 lg:flex lg:flex-col lg:justify-between lg:p-12">
            <img src="{{ asset(config('company.images.login')) }}" alt="" class="hero-bg absolute inset-0 -z-20 size-full object-cover">
            <div class="absolute inset-0 -z-10 bg-gradient-to-br from-navy-950/90 via-navy-900/80 to-navy-800/70" aria-hidden="true"></div>

            <a href="{{ route('home') }}"><x-logo light /></a>

            <div>
                <p class="text-sm font-bold tracking-[0.2em] text-gold-400 uppercase">Knowledge Management System</p>
                <h1 class="mt-4 max-w-lg text-4xl leading-tight font-extrabold text-white xl:text-5xl">
                    Satu pintu untuk pengetahuan & penugasan tim.
                </h1>
                <ul class="mt-10 space-y-4">
                    <li class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-gold-400 ring-1 ring-white/15"><x-icon name="book" /></span>
                        <span>
                            <span class="block font-bold text-white">Portal Pengetahuan (KMS Kodifikasi)</span>
                            <span class="block text-sm text-navy-200">Repositori SOP, artikel pengetahuan, dan glosarium.</span>
                        </span>
                    </li>
                    <li class="flex items-start gap-4">
                        <span class="flex size-11 shrink-0 items-center justify-center rounded-xl bg-white/10 text-gold-400 ring-1 ring-white/15"><x-icon name="clipboard" /></span>
                        <span>
                            <span class="block font-bold text-white">Portal Penugasan (KMS Personalisasi)</span>
                            <span class="block text-sm text-navy-200">Penugasan kerja, kanban progres, dan diskusi tugas.</span>
                        </span>
                    </li>
                </ul>
            </div>

            <p class="text-sm text-navy-300">&copy; {{ date('Y') }} {{ config('company.name') }}</p>
        </aside>

        {{-- Form login --}}
        <main class="flex flex-col px-5 py-8 sm:px-10">
            <div class="flex items-center justify-between">
                <a href="{{ route('home') }}" class="lg:hidden"><x-logo /></a>
                <a href="{{ route('home') }}" class="group ml-auto inline-flex items-center gap-2 text-sm font-semibold text-slate-600 transition hover:text-navy-900">
                    <x-icon name="arrow-left" class="size-4 transition-transform group-hover:-translate-x-1" />
                    Kembali ke Beranda
                </a>
            </div>

            <div class="mx-auto my-auto w-full max-w-md py-12">
                <span class="icon-box size-14"><x-icon name="lock" class="size-6" /></span>
                <h2 class="mt-6 text-3xl font-extrabold tracking-tight text-navy-950 sm:text-4xl">Login</h2>
                <p class="mt-3 text-slate-600">Khusus pegawai PT. Danatrans Service Logistics. Setelah masuk, pilih portal yang ingin Anda buka.</p>

                <form method="POST" action="{{ route('login.store') }}" class="mt-9 space-y-5" novalidate>
                    @csrf

                    @if ($errors->any())
                        <div class="flex items-start gap-3 rounded-xl border border-red-200 bg-red-50 p-4 text-sm text-red-700" role="alert">
                            <x-icon name="x" class="mt-0.5 size-4 shrink-0" />
                            <span>{{ $errors->first() }}</span>
                        </div>
                    @endif

                    <div>
                        <label for="email" class="mb-2 block text-sm font-semibold text-navy-900">Email</label>
                        <input id="email" name="email" type="email" value="{{ old('email') }}" required autofocus autocomplete="username"
                               placeholder="nama@danatrans.co.id" class="form-input">
                    </div>

                    <div>
                        <label for="password" class="mb-2 block text-sm font-semibold text-navy-900">Kata Sandi</label>
                        <input id="password" name="password" type="password" required autocomplete="current-password"
                               placeholder="••••••••" class="form-input">
                    </div>

                    <label class="flex cursor-pointer items-center gap-2.5 text-sm text-slate-600">
                        <input type="checkbox" name="remember" class="size-4 rounded border-slate-300 accent-navy-800">
                        Ingat saya
                    </label>

                    <button type="submit" class="group btn btn-primary w-full py-3.5">
                        Masuk
                        <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
                    </button>
                </form>

                <p class="mt-8 text-center text-sm text-slate-500">Lupa kata sandi? Hubungi Divisi Konsultasi & System.</p>
            </div>
        </main>
    </div>
</body>
</html>
