<section id="layanan" class="section bg-gradient-to-b from-navy-50 to-white" data-section>
    <div class="container-page">
        <div class="reveal mx-auto max-w-3xl text-center">
            <p class="eyebrow">Layanan Utama</p>
            <h2 class="section-title">Solusi logistik end-to-end</h2>
            <p class="section-lead mx-auto">Dari pengurusan dokumen hingga pengantaran cargo, setiap layanan saling terhubung dalam satu koordinasi.</p>
        </div>

        <div class="mt-14 grid gap-6 sm:grid-cols-2 lg:grid-cols-3 lg:gap-8">
            @foreach (config('company.services') as $service)
                <article class="reveal group flex flex-col overflow-hidden rounded-3xl border border-white bg-white p-4 shadow-lg shadow-navy-900/5 transition duration-300 hover:-translate-y-2 hover:bg-navy-900 hover:shadow-2xl hover:shadow-navy-900/30 sm:p-5"
                         style="--reveal-delay: {{ ($loop->index % 3) * 100 }}ms">
                    <div class="relative overflow-hidden rounded-2xl">
                        <img src="{{ asset($service['image']) }}" alt="{{ $service['title'] }}" loading="lazy"
                             class="aspect-[16/10] w-full object-cover transition duration-700 group-hover:scale-110">
                        <span class="absolute top-3 left-3 rounded-full bg-white/90 px-3 py-1 text-xs font-bold text-navy-900 backdrop-blur tabular-nums">
                            {{ str_pad($loop->iteration, 2, '0', STR_PAD_LEFT) }}
                        </span>
                    </div>

                    <div class="flex flex-1 flex-col px-2 pt-6 pb-2">
                        <div class="flex items-start justify-between gap-4">
                            <h3 class="text-xl font-extrabold text-navy-900 transition-colors duration-300 group-hover:text-white sm:text-2xl">{{ $service['title'] }}</h3>
                            <x-icon :name="$service['icon']" class="size-7 shrink-0 text-navy-500 transition duration-300 group-hover:rotate-[-8deg] group-hover:text-gold-400" />
                        </div>
                        <p class="mt-3 leading-relaxed text-slate-600 transition-colors duration-300 group-hover:text-navy-100">{{ $service['desc'] }}</p>

                        <ul class="mt-5 space-y-2.5 border-t border-slate-100 pt-5 transition-colors duration-300 group-hover:border-white/10">
                            @foreach ($service['points'] as $point)
                                <li class="flex items-start gap-2.5 text-sm text-slate-700 transition-colors duration-300 group-hover:text-navy-100 sm:text-[15px]">
                                    <x-icon name="check" class="mt-0.5 size-4 shrink-0 text-emerald-500 transition-colors duration-300 group-hover:text-gold-400" />
                                    {{ $point }}
                                </li>
                            @endforeach
                        </ul>
                    </div>
                </article>
            @endforeach
        </div>
    </div>
</section>
