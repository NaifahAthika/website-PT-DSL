{{--
    Penanda kata kunci aktif pada halaman jelajah (kata kunci diketik lewat Pencarian di bar atas,
    atau datang dari tautan hasil pencarian). Variabel: $filters, $route (nama rute halaman ini)
--}}
@if (filled($filters['q'] ?? null))
    <p class="mb-3 flex flex-wrap items-center gap-2 text-sm text-slate-600">
        Kata kunci: <span class="ws-badge bg-navy-50 text-navy-800 ring-navy-100">“{{ $filters['q'] }}”</span>
        <a href="{{ route($route, \Illuminate\Support\Arr::except(request()->query(), ['q', 'page'])) }}" class="font-semibold text-navy-700 hover:underline">Hapus</a>
    </p>
@endif
