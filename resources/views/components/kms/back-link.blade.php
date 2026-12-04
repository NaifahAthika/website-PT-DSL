{{-- Tautan kembali kecil (pengganti breadcrumb) --}}
@props(['href', 'label'])
<a href="{{ $href }}" {{ $attributes->merge(['class' => 'group mb-3 inline-flex items-center gap-1.5 text-sm font-semibold text-navy-600 transition hover:text-navy-900']) }}>
    <x-icon name="arrow-left" class="size-4 transition group-hover:-translate-x-0.5" /> {{ $label }}
</a>
