<section id="beranda" class="relative isolate flex min-h-[100svh] items-center overflow-hidden bg-navy-950" data-section>
    {{-- Foto latar + lapisan navy --}}
    <img src="{{ asset(config('company.images.hero')) }}" alt=""
         class="hero-bg absolute inset-0 -z-20 size-full object-cover" fetchpriority="high">
    <div class="absolute inset-0 -z-10 bg-gradient-to-b from-navy-950/85 via-navy-900/70 to-navy-950/95" aria-hidden="true"></div>
    <div class="absolute inset-0 -z-10 bg-[radial-gradient(ellipse_at_center,transparent_30%,rgb(14_21_36/0.55)_100%)]" aria-hidden="true"></div>

    <div class="container-page relative pt-32 pb-28 text-center sm:pt-36">
        <p class="reveal inline-flex items-center gap-2.5 rounded-full border border-white/20 bg-white/10 px-4 py-2 text-xs font-semibold tracking-[0.15em] text-white uppercase backdrop-blur-sm sm:text-sm">
            <span class="relative flex size-2">
                <span class="absolute inline-flex size-full animate-ping rounded-full bg-gold-400 opacity-75"></span>
                <span class="relative inline-flex size-2 rounded-full bg-gold-400"></span>
            </span>
            {{ config('company.name') }}
        </p>

        <h1 class="reveal mx-auto mt-8 max-w-5xl text-5xl leading-[1.05] font-extrabold tracking-tight text-white sm:text-6xl md:text-7xl lg:text-8xl" style="--reveal-delay: 100ms">
            Moving Cargo.<br>
            <span class="text-gradient-gold">Connecting Business.</span>
        </h1>

        <p class="reveal mx-auto mt-7 max-w-3xl text-lg leading-relaxed text-navy-100 sm:text-xl md:text-2xl" style="--reveal-delay: 200ms">
            {{ config('company.subheadline') }}
        </p>

        <div class="reveal mt-10 flex flex-col items-stretch justify-center gap-4 sm:flex-row sm:items-center" style="--reveal-delay: 300ms">
            <a href="#layanan" class="group btn btn-gold px-8 py-4 text-base sm:text-lg">
                Lihat Layanan Kami
                <x-icon name="arrow-right" class="size-5 transition-transform group-hover:translate-x-1" />
            </a>
            <a href="#alur" class="btn btn-ghost-light px-8 py-4 text-base sm:text-lg">Alur Ekspor & Impor</a>
        </div>

        {{-- Sorotan bidang usaha --}}
        <dl class="reveal mx-auto mt-16 grid max-w-4xl grid-cols-2 gap-x-6 gap-y-8 sm:mt-20 md:grid-cols-4" style="--reveal-delay: 400ms">
            @foreach (config('company.hero_highlights') as $item)
                <div class="group flex flex-col-reverse items-center">
                    <dt class="mt-1.5 text-sm text-navy-200 sm:text-base">{{ $item['label'] }}</dt>
                    <dd class="font-display text-3xl font-extrabold text-gold-400 transition-transform duration-300 group-hover:-translate-y-1 sm:text-4xl">{{ $item['title'] }}</dd>
                </div>
            @endforeach
        </dl>
    </div>

    {{-- indikator scroll --}}
    <a href="#tentang" class="absolute bottom-5 left-1/2 -translate-x-1/2" aria-label="Gulir ke bagian Tentang">
        <span class="flex h-11 w-7 justify-center rounded-full border-2 border-white/40 pt-2">
            <span class="scroll-dot block size-1.5 rounded-full bg-white"></span>
        </span>
    </a>
</section>
