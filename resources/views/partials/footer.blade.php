@php
    $mapsUrl = 'https://www.google.com/maps/search/?api=1&query='.urlencode(config('company.address'));
@endphp

<footer id="kontak" class="relative overflow-hidden bg-navy-950 text-navy-200" data-section>
    <div class="pointer-events-none absolute -top-40 -right-40 size-[28rem] rounded-full bg-navy-700/30 blur-3xl" aria-hidden="true"></div>

    {{-- Ajakan kontak --}}
    <div class="container-page relative pt-20 sm:pt-24">
        <div class="reveal flex flex-col gap-8 border-b border-white/10 pb-14 lg:flex-row lg:items-end lg:justify-between">
            <div>
                <p class="text-sm font-bold tracking-[0.2em] text-gold-400 uppercase">Kontak & Lokasi</p>
                <h2 class="mt-4 max-w-2xl text-3xl leading-tight font-extrabold text-white sm:text-4xl lg:text-5xl">
                    Siap mengurus cargo ekspor-impor Anda.
                </h2>
            </div>
            <a href="{{ $mapsUrl }}" target="_blank" rel="noopener" class="group btn btn-gold self-start lg:self-auto">
                <x-icon name="map-pin" class="size-5" />
                Lihat Lokasi di Peta
                <x-icon name="arrow-right" class="size-4 transition-transform group-hover:translate-x-1" />
            </a>
        </div>
    </div>

    <div class="container-page relative grid gap-12 py-14 md:grid-cols-12">
        <div class="md:col-span-5">
            <x-logo light />
            <p class="mt-6 max-w-sm leading-relaxed text-navy-300">{{ config('company.subheadline') }}</p>
            <p class="mt-6 font-display text-lg font-bold text-white">{{ config('company.tagline') }}</p>
        </div>

        <div class="md:col-span-4">
            <h3 class="font-bold text-white">Alamat Kantor</h3>
            <div class="mt-4 flex gap-3 leading-relaxed">
                <x-icon name="map-pin" class="mt-0.5 size-5 shrink-0 text-gold-400" />
                <address class="not-italic">{{ config('company.address') }}</address>
            </div>
            <div class="mt-6 flex flex-wrap gap-2">
                @foreach (config('company.fields') as $field)
                    <span class="rounded-full border border-white/15 bg-white/5 px-3 py-1 text-sm text-white">{{ $field }}</span>
                @endforeach
            </div>
        </div>

        <div class="md:col-span-3">
            <h3 class="font-bold text-white">Navigasi</h3>
            <ul class="mt-4 space-y-2.5">
                @foreach (['tentang' => 'Tentang Kami', 'layanan' => 'Layanan', 'alur' => 'Alur Layanan', 'organisasi' => 'Struktur Organisasi'] as $id => $label)
                    <li><a href="{{ route('home') }}#{{ $id }}" class="transition hover:text-white">{{ $label }}</a></li>
                @endforeach
                <li><a href="{{ route('login') }}" class="transition hover:text-white">Login Pegawai</a></li>
            </ul>
        </div>
    </div>

    <div class="relative border-t border-white/10">
        <div class="container-page flex flex-col gap-2 py-6 text-sm text-navy-400 sm:flex-row sm:items-center sm:justify-between">
            <p>&copy; {{ date('Y') }} {{ config('company.name') }}. Seluruh hak cipta dilindungi.</p>
            <p>Semarang, Jawa Tengah — Indonesia</p>
        </div>
    </div>
</footer>
