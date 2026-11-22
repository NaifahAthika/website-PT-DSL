@php
    $org = config('company.organization');
    $divisions = $org['divisions'];
    $initials = fn (string $name) => collect(explode(' ', $name))->map(fn ($w) => mb_substr($w, 0, 1))->take(2)->implode('');
    $memberCount = collect($divisions)->sum(fn ($d) => count($d['members']));
    $peopleCount = 1 + ($org['manager'] ? 1 : 0) + count($divisions) + $memberCount;
@endphp

<section id="organisasi" class="section bg-gradient-to-b from-white to-navy-50" data-section>
    <div class="container-page">
        <div class="reveal mx-auto max-w-3xl text-center">
            <p class="eyebrow">Struktur Organisasi</p>
            <h2 class="section-title">Tim & Divisi Danatrans</h2>
            <p class="section-lead mx-auto">Struktur yang ringkas dengan pembagian tanggung jawab yang jelas di setiap divisi.</p>

            <ul class="mt-7 flex flex-wrap justify-center gap-2 text-sm font-semibold">
                <li class="rounded-full bg-navy-800 px-4 py-1.5 text-white">1 Direktur</li>
                <li class="rounded-full bg-white px-4 py-1.5 text-navy-800 ring-1 ring-navy-200">{{ count($divisions) }} Divisi</li>
                <li class="rounded-full bg-white px-4 py-1.5 text-navy-800 ring-1 ring-navy-200">{{ $peopleCount }} Personel</li>
            </ul>
        </div>

        {{-- ===================== Bagan ===================== --}}
        <div class="mt-16">
            {{-- Pimpinan --}}
            <div class="reveal flex flex-col items-center">
                @foreach (array_filter(['director' => $org['director'], 'manager' => $org['manager']]) as $level => $leader)
                    <div class="group flex w-full max-w-sm cursor-default items-center gap-4 rounded-3xl bg-navy-900 p-5 shadow-xl shadow-navy-900/25 transition duration-300 hover:-translate-y-1 hover:shadow-2xl">
                        <span class="flex size-16 shrink-0 items-center justify-center rounded-2xl bg-gold-400 font-display text-xl font-extrabold text-navy-950 transition duration-300 group-hover:rotate-6">
                            {{ $initials($leader['name']) }}
                        </span>
                        <div>
                            <p class="text-xs font-bold tracking-[0.18em] text-gold-400 uppercase">{{ $leader['role'] }}</p>
                            <p class="mt-1 font-display text-xl font-bold text-white sm:text-2xl">{{ $leader['name'] }}</p>
                        </div>
                    </div>
                    <span class="h-10 w-0.5 bg-navy-300" aria-hidden="true"></span>
                @endforeach
            </div>

            {{-- Divisi --}}
            <div class="relative">
                {{-- garis cabang horizontal (5 kolom) --}}
                <span class="absolute top-0 right-[10%] left-[10%] hidden h-0.5 bg-navy-300 xl:block" aria-hidden="true"></span>

                <ul class="grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-5 xl:gap-4">
                    @foreach ($divisions as $division)
                        <li class="reveal flex flex-col" style="--reveal-delay: {{ $loop->index * 80 }}ms">
                            <span class="mx-auto hidden h-8 w-0.5 bg-navy-300 xl:block" aria-hidden="true"></span>

                            <article class="group flex flex-1 cursor-default flex-col overflow-hidden rounded-3xl border border-slate-200 bg-white shadow-sm transition duration-300 hover:-translate-y-2 hover:border-navy-300 hover:shadow-2xl hover:shadow-navy-900/15">
                                {{-- kepala kartu: nama divisi --}}
                                <header class="flex items-center gap-3 bg-navy-800 px-5 py-4 transition-colors duration-300 group-hover:bg-navy-900">
                                    <span class="flex size-10 shrink-0 items-center justify-center rounded-xl bg-white/10 text-gold-400 ring-1 ring-white/15 transition duration-300 group-hover:scale-110 group-hover:bg-gold-400 group-hover:text-navy-950">
                                        <x-icon :name="$division['icon']" class="size-5" />
                                    </span>
                                    <div class="min-w-0">
                                        <p class="text-[11px] font-bold tracking-[0.18em] text-navy-300 uppercase">Divisi</p>
                                        <h3 class="text-base leading-tight font-bold text-white">{{ $division['name'] }}</h3>
                                    </div>
                                </header>

                                <div class="flex flex-1 flex-col p-5">
                                    {{-- kepala divisi --}}
                                    <p class="text-xs font-bold tracking-wider text-slate-500 uppercase">Kepala Divisi</p>
                                    <div class="mt-2.5 flex items-center gap-3 rounded-2xl bg-navy-50 p-3 transition-colors duration-300 group-hover:bg-gold-300/30">
                                        <span class="flex size-10 shrink-0 items-center justify-center rounded-full bg-navy-800 text-sm font-bold text-white">{{ $initials($division['head']) }}</span>
                                        <p class="font-bold leading-snug text-navy-950">{{ $division['head'] }}</p>
                                    </div>

                                    {{-- anggota --}}
                                    @if (count($division['members']))
                                        <p class="mt-5 text-xs font-bold tracking-wider text-slate-500 uppercase">
                                            Anggota Tim <span class="text-navy-400">({{ count($division['members']) }})</span>
                                        </p>
                                        <ul class="mt-2.5 space-y-2">
                                            @foreach ($division['members'] as $member)
                                                <li class="flex items-center gap-3 rounded-xl px-1 py-1">
                                                    <span class="flex size-8 shrink-0 items-center justify-center rounded-full bg-slate-100 text-xs font-bold text-slate-700 ring-1 ring-slate-200">{{ $initials($member['name']) }}</span>
                                                    <div class="min-w-0 leading-tight">
                                                        <p class="font-semibold text-navy-900">{{ $member['name'] }}</p>
                                                        <p class="text-xs text-slate-500">{{ $member['role'] }}</p>
                                                    </div>
                                                </li>
                                            @endforeach
                                        </ul>
                                    @endif
                                </div>
                            </article>
                        </li>
                    @endforeach
                </ul>
            </div>
        </div>

        {{-- ===================== Ringkasan tugas ===================== --}}
        <div class="mt-20">
            <div class="reveal text-center">
                <p class="eyebrow">Tanggung Jawab</p>
                <h3 class="mt-3 text-2xl font-extrabold tracking-tight text-navy-950 sm:text-3xl">Ringkasan Tugas Divisi</h3>
            </div>

            <ul class="mt-10 grid gap-4 md:grid-cols-2">
                @foreach ($divisions as $division)
                    <li class="reveal group flex cursor-default items-start gap-4 rounded-2xl border border-slate-200 bg-white p-5 transition duration-300 hover:-translate-y-1 hover:border-navy-800 hover:bg-navy-800 hover:shadow-xl hover:shadow-navy-900/20 {{ $loop->last && $loop->count % 2 ? 'md:col-span-2 md:mx-auto md:w-[calc(50%-0.5rem)]' : '' }}"
                        style="--reveal-delay: {{ ($loop->index % 2) * 80 }}ms">
                        <span class="icon-box transition duration-300 group-hover:bg-gold-400 group-hover:text-navy-950 group-hover:ring-gold-400">
                            <x-icon :name="$division['icon']" class="size-5" />
                        </span>
                        <div>
                            <p class="font-bold text-navy-950 transition-colors duration-300 group-hover:text-white">Divisi {{ $division['name'] }}</p>
                            <p class="mt-1 leading-relaxed text-slate-600 transition-colors duration-300 group-hover:text-navy-100">{{ $division['duty'] }}</p>
                        </div>
                    </li>
                @endforeach
            </ul>
        </div>
    </div>
</section>
