{{-- Saran kata kunci (Gbr 3.11): tag yang paling banyak dipakai artikel Terbit. Variabel: $suggestions --}}
@if ($suggestions->isNotEmpty())
    <p class="mt-3">Coba kata kunci:
        @foreach ($suggestions as $suggestion)
            <a href="{{ route('kms.kodifikasi.pencarian', ['q' => $suggestion]) }}"
               class="ws-badge ml-1 bg-slate-100 text-slate-700 ring-slate-200 hover:bg-slate-200">{{ $suggestion }}</a>
        @endforeach
    </p>
@endif
