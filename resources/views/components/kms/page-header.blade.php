{{-- Judul halaman workspace: eyebrow bergaris emas + judul (gaya company profile) --}}
@props(['title', 'eyebrow' => null, 'description' => null])
<div {{ $attributes->merge(['class' => 'mb-4 flex flex-col gap-3 sm:flex-row sm:items-end sm:justify-between']) }}>
    <div class="min-w-0">
        @if ($eyebrow)
            <p class="ws-eyebrow">{{ $eyebrow }}</p>
        @endif
        <h1 class="mt-0.5 truncate text-2xl font-extrabold tracking-tight text-navy-950">{{ $title }}</h1>
        @if ($description)
            <p class="mt-1 text-sm text-slate-500">{{ $description }}</p>
        @endif
    </div>
    @isset($actions)
        <div class="flex flex-wrap items-center gap-2">{{ $actions }}</div>
    @endisset
</div>
