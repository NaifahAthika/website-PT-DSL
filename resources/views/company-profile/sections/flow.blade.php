<section id="alur" class="section" data-section>
    <div class="container-page">
        <div class="reveal mx-auto max-w-3xl text-center">
            <p class="eyebrow">Alur Layanan</p>
            <h2 class="section-title">Proses ekspor & impor yang terukur</h2>
            <p class="section-lead mx-auto">Setiap shipment melewati tahapan yang jelas sehingga status pengiriman mudah dipantau.</p>
        </div>

        <div class="reveal mt-10 flex justify-center">
            <div class="inline-flex w-full max-w-md gap-1.5 rounded-full bg-white p-1.5 shadow-lg shadow-navy-900/5 ring-1 ring-slate-200 sm:w-auto sm:max-w-none" role="tablist" aria-label="Pilih alur layanan" data-tabs>
                @foreach (config('company.flows') as $key => $flow)
                    <button type="button" role="tab" id="tab-{{ $key }}" aria-controls="panel-{{ $key }}" data-flow="{{ $key }}"
                            aria-selected="{{ $loop->first ? 'true' : 'false' }}" tabindex="{{ $loop->first ? '0' : '-1' }}"
                            class="flow-tab flex flex-1 cursor-pointer items-center justify-center gap-2 rounded-full px-4 py-3 text-sm font-bold transition duration-300 sm:flex-none sm:px-7 sm:text-base">
                        <span class="flow-tab-icon flex size-7 items-center justify-center rounded-full transition duration-300">
                            <x-icon :name="$key === 'ekspor' ? 'arrow-up-right' : 'arrow-down-left'" class="size-4" />
                        </span>
                        <span class="sm:hidden">{{ ucfirst($key) }}</span>
                        <span class="hidden sm:inline">{{ $flow['label'] }}</span>
                    </button>
                @endforeach
            </div>
        </div>

        @foreach (config('company.flows') as $key => $flow)
            <div id="panel-{{ $key }}" role="tabpanel" aria-labelledby="tab-{{ $key }}" tabindex="0"
                 class="mt-14 {{ $loop->first ? '' : 'hidden' }}" data-tab-panel>
                <ol class="relative grid gap-5 sm:grid-cols-2 lg:grid-cols-3 xl:grid-cols-6 xl:gap-4">
                    {{-- garis penghubung (layar lebar) --}}
                    <span @class(['absolute top-7 right-[8.33%] left-[8.33%] hidden h-0.5 bg-gradient-to-r xl:block', 'from-navy-200 via-navy-400 to-navy-200' => $key === 'ekspor', 'from-gold-300 via-gold-500 to-gold-300' => $key !== 'ekspor']) aria-hidden="true"></span>

                    @foreach ($flow['steps'] as $step)
                        <li class="group relative flex cursor-default flex-col xl:items-center xl:text-center" style="--i: {{ $loop->index }}">
                            <span @class([
                                'relative z-10 flex size-14 shrink-0 items-center justify-center rounded-2xl font-display text-xl font-extrabold shadow-lg ring-8 ring-white transition duration-300 tabular-nums group-hover:-translate-y-1 group-hover:rotate-6',
                                'bg-navy-800 text-white shadow-navy-900/20 group-hover:bg-gold-400 group-hover:text-navy-950' => $key === 'ekspor',
                                'bg-gold-400 text-navy-950 shadow-gold-600/25 group-hover:bg-navy-800 group-hover:text-white' => $key !== 'ekspor',
                            ])>
                                {{ $loop->iteration }}
                            </span>
                            <div class="mt-4 flex-1 rounded-2xl border border-slate-200 bg-white p-5 transition duration-300 group-hover:-translate-y-1 group-hover:border-navy-800 group-hover:bg-navy-800 group-hover:shadow-xl group-hover:shadow-navy-900/20 xl:w-full">
                                <p @class(['text-xs font-bold tracking-wider uppercase transition-colors group-hover:text-gold-400', 'text-navy-500' => $key === 'ekspor', 'text-gold-600' => $key !== 'ekspor'])>Tahap {{ $loop->iteration }}</p>
                                <h3 class="mt-1.5 text-lg leading-snug font-bold text-navy-950 transition-colors group-hover:text-white">{{ $step['title'] }}</h3>
                                <p class="mt-2 text-sm leading-relaxed text-slate-600 transition-colors group-hover:text-navy-100">{{ $step['desc'] }}</p>
                            </div>
                        </li>
                    @endforeach
                </ol>
            </div>
        @endforeach
    </div>
</section>
