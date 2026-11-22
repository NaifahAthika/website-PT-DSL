<section id="tentang" class="section overflow-hidden" data-section>
    <div class="container-page">
        {{-- Profil singkat --}}
        <div class="grid items-center gap-14 lg:grid-cols-2 lg:gap-20">
            <div class="reveal relative">
                <div class="group relative overflow-hidden rounded-[2rem] shadow-2xl shadow-navy-900/20">
                    <img src="{{ asset(config('company.images.about')) }}" alt="Kolaborasi bersama mitra bisnis"
                         class="aspect-[4/3] w-full object-cover transition duration-700 group-hover:scale-105" loading="lazy">
                    <div class="absolute inset-0 bg-gradient-to-t from-navy-950/60 to-transparent" aria-hidden="true"></div>
                    <p class="absolute bottom-6 left-6 right-6 font-display text-xl font-bold text-white sm:text-2xl">
                        {{ config('company.tagline') }}
                    </p>
                </div>
                {{-- info singkat di bawah foto --}}
                <div class="mt-4 grid grid-cols-2 gap-3 sm:gap-4">
                    <div class="group flex cursor-default items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-navy-800 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20">
                        <span class="icon-box size-11 rounded-xl transition duration-300 group-hover:bg-gold-400 group-hover:text-navy-950 group-hover:ring-gold-400">
                            <x-icon name="map-pin" class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase transition-colors group-hover:text-navy-300">Berbasis di</p>
                            <p class="font-display font-extrabold text-navy-950 transition-colors group-hover:text-white sm:text-lg">Semarang, Jateng</p>
                        </div>
                    </div>
                    <div class="group flex cursor-default items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-navy-800 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20">
                        <span class="icon-box size-11 rounded-xl transition duration-300 group-hover:bg-gold-400 group-hover:text-navy-950 group-hover:ring-gold-400">
                            <x-icon name="globe" class="size-5" />
                        </span>
                        <div class="min-w-0">
                            <p class="text-xs font-semibold tracking-wider text-slate-500 uppercase transition-colors group-hover:text-navy-300">Fokus</p>
                            <p class="font-display font-extrabold text-navy-950 transition-colors group-hover:text-white sm:text-lg">Ekspor & Impor</p>
                        </div>
                    </div>
                </div>
            </div>

            <div>
                <div class="reveal">
                    <p class="eyebrow">Tentang Kami</p>
                    <h2 class="section-title">Mitra logistik ekspor-impor dari Semarang</h2>
                </div>
                <div class="reveal mt-6 space-y-5 text-base leading-relaxed text-slate-600 sm:text-lg" style="--reveal-delay: 100ms">
                    @foreach (config('company.overview') as $paragraph)
                        <p>{{ $paragraph }}</p>
                    @endforeach
                </div>

                <ul class="mt-9 grid grid-cols-2 gap-3 sm:gap-4">
                    @foreach (config('company.highlights') as $item)
                        <li class="reveal group flex cursor-default items-center gap-3 rounded-2xl border border-slate-200 bg-white p-4 transition duration-300 hover:-translate-y-1 hover:border-navy-800 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20"
                            style="--reveal-delay: {{ 150 + $loop->index * 70 }}ms">
                            <span class="icon-box size-10 rounded-xl transition duration-300 group-hover:bg-white/10 group-hover:text-gold-400 group-hover:ring-white/20">
                                <x-icon :name="$item['icon']" class="size-5" />
                            </span>
                            <span class="text-sm font-semibold text-navy-950 transition-colors duration-300 group-hover:text-white sm:text-base">{{ $item['label'] }}</span>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- Visi --}}
        <figure class="reveal group relative mt-24 overflow-hidden rounded-[2rem] bg-navy-900 px-7 py-12 text-center sm:px-14 sm:py-16 lg:mt-32">
            <div class="pointer-events-none absolute -top-32 -left-32 size-80 rounded-full bg-navy-600/40 blur-3xl transition-transform duration-1000 group-hover:translate-x-20" aria-hidden="true"></div>
            <div class="pointer-events-none absolute -right-32 -bottom-32 size-80 rounded-full bg-gold-500/15 blur-3xl transition-transform duration-1000 group-hover:-translate-x-20" aria-hidden="true"></div>
            <figcaption class="relative inline-flex items-center gap-2 rounded-full bg-white/10 px-4 py-1.5 text-xs font-bold tracking-[0.2em] text-gold-400 uppercase sm:text-sm">
                <x-icon name="eye" class="size-4" /> Visi Kami
            </figcaption>
            <blockquote class="relative mx-auto mt-7 max-w-4xl font-display text-2xl leading-snug font-bold text-white sm:text-3xl lg:text-4xl">
                “{{ config('company.vision') }}”
            </blockquote>
        </figure>

        {{-- Misi --}}
        <div class="mt-20">
            <div class="reveal text-center">
                <p class="eyebrow">Misi Utama</p>
                <h3 class="mt-3 text-2xl font-extrabold tracking-tight text-navy-950 sm:text-3xl lg:text-4xl">Empat komitmen kerja kami</h3>
            </div>
            <ol class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (config('company.missions') as $mission)
                    <li class="reveal group card relative cursor-default overflow-hidden p-7 transition duration-300 hover:-translate-y-2 hover:border-navy-800 hover:bg-navy-800 hover:shadow-2xl hover:shadow-navy-900/25"
                        style="--reveal-delay: {{ $loop->index * 90 }}ms">
                        <span class="font-display text-5xl font-extrabold text-navy-100 tabular-nums transition-colors duration-300 group-hover:text-gold-400">{{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}</span>
                        <p class="mt-4 font-display text-xl font-bold text-navy-950 transition-colors duration-300 group-hover:text-white">{{ $mission['title'] }}</p>
                        <p class="mt-2 leading-relaxed text-slate-600 transition-colors duration-300 group-hover:text-navy-100">{{ $mission['desc'] }}</p>
                    </li>
                @endforeach
            </ol>
        </div>

        {{-- Nilai layanan --}}
        <div class="mt-24">
            <div class="reveal text-center">
                <p class="eyebrow">Nilai Layanan</p>
                <h3 class="mt-3 text-2xl font-extrabold tracking-tight text-navy-950 sm:text-3xl lg:text-4xl">Why Danatrans?</h3>
            </div>

            <div class="mt-10 grid gap-5 sm:grid-cols-2 lg:grid-cols-4">
                @foreach (config('company.values') as $value)
                    <div class="reveal group relative cursor-default overflow-hidden rounded-3xl border border-slate-200 bg-gradient-to-b from-navy-50/60 to-white p-7 transition duration-300 hover:-translate-y-2 hover:border-navy-300 hover:shadow-2xl hover:shadow-navy-900/15"
                         style="--reveal-delay: {{ $loop->index * 90 }}ms">
                        <span class="absolute inset-0 origin-bottom scale-y-0 bg-gradient-to-br from-navy-700 to-navy-950 transition-transform duration-500 ease-out group-hover:scale-y-100" aria-hidden="true"></span>
                        <div class="relative">
                            <span class="icon-box size-14 transition duration-300 group-hover:scale-110 group-hover:bg-gold-400 group-hover:text-navy-950 group-hover:ring-gold-400">
                                <x-icon :name="$value['icon']" class="size-6" />
                            </span>
                            <p class="mt-6 font-display text-xl font-bold text-navy-950 transition-colors duration-300 group-hover:text-white">{{ $value['title'] }}</p>
                            <p class="mt-2 leading-relaxed text-slate-600 transition-colors duration-300 group-hover:text-navy-200">{{ $value['desc'] }}</p>
                        </div>
                    </div>
                @endforeach
            </div>
        </div>
    </div>
</section>
