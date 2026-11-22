@extends('layouts.internal')

@section('title', 'Pilih Portal')

@section('content')
    @php
        $portals = [
            [
                'route' => 'kms.kodifikasi', 'icon' => 'book', 'image' => 'images/documentation.jpg',
                'title' => 'Portal Pengetahuan', 'sub' => 'KMS Kodifikasi',
                'desc' => 'Akses pengetahuan terdokumentasi perusahaan secara terpusat.',
                'features' => ['Repositori SOP', 'Artikel Pengetahuan', 'Glosarium'],
            ],
            [
                'route' => 'kms.personalisasi', 'icon' => 'clipboard', 'image' => 'images/customer-service.jpg',
                'title' => 'Portal Penugasan', 'sub' => 'KMS Personalisasi',
                'desc' => 'Kelola pekerjaan tim dan berbagi pengalaman antarpegawai.',
                'features' => ['Penugasan Kerja', 'Kanban Progres', 'Diskusi Tugas'],
            ],
        ];
    @endphp

    <section class="container-page py-14 sm:py-20">
        <div class="reveal max-w-2xl">
            <p class="eyebrow">Selamat datang</p>
            <h1 class="section-title">Halo, {{ auth()->user()->name }}</h1>
            <p class="section-lead">Pilih portal Knowledge Management System yang ingin Anda buka.</p>
        </div>

        <div class="mt-12 grid gap-6 md:grid-cols-2 lg:gap-8">
            @foreach ($portals as $p)
                <a href="{{ route($p['route']) }}"
                   class="reveal group flex flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white p-4 shadow-lg shadow-navy-900/5 transition duration-300 hover:-translate-y-2 hover:border-navy-900 hover:bg-navy-900 hover:shadow-2xl hover:shadow-navy-900/30 sm:p-5"
                   style="--reveal-delay: {{ $loop->index * 120 }}ms">
                    <div class="relative overflow-hidden rounded-2xl">
                        <img src="{{ asset($p['image']) }}" alt="" class="aspect-[16/8] w-full object-cover transition duration-700 group-hover:scale-110">
                        <div class="absolute inset-0 bg-gradient-to-t from-navy-950/70 to-transparent"></div>
                        <span class="absolute bottom-4 left-4 flex size-14 items-center justify-center rounded-2xl bg-white text-navy-800 shadow-lg transition duration-300 group-hover:bg-gold-400 group-hover:text-navy-950">
                            <x-icon :name="$p['icon']" class="size-7" />
                        </span>
                    </div>
                    <div class="flex flex-1 flex-col px-2 pt-6 pb-2">
                        <p class="text-sm font-bold tracking-wider text-navy-500 uppercase transition-colors group-hover:text-gold-400">{{ $p['sub'] }}</p>
                        <h2 class="mt-1 text-2xl font-extrabold text-navy-950 transition-colors group-hover:text-white sm:text-3xl">{{ $p['title'] }}</h2>
                        <p class="mt-3 leading-relaxed text-slate-600 transition-colors group-hover:text-navy-100">{{ $p['desc'] }}</p>
                        <div class="mt-5 flex flex-wrap gap-2">
                            @foreach ($p['features'] as $f)
                                <span class="rounded-full bg-navy-50 px-3 py-1 text-sm font-semibold text-navy-700 transition-colors group-hover:bg-white/10 group-hover:text-white">{{ $f }}</span>
                            @endforeach
                        </div>
                        <span class="mt-7 inline-flex items-center gap-2 font-bold text-navy-800 transition-colors group-hover:text-gold-400">
                            Buka Portal
                            <x-icon name="arrow-right" class="size-5 transition-transform group-hover:translate-x-1.5" />
                        </span>
                    </div>
                </a>
            @endforeach
        </div>
    </section>
@endsection
