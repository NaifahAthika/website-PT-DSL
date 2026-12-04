@props(['user', 'size' => 'size-8 text-xs'])
@php
    // warna avatar konsisten per pengguna
    $palette = ['bg-navy-800 text-white', 'bg-blue-100 text-blue-800', 'bg-emerald-100 text-emerald-800', 'bg-amber-100 text-amber-800', 'bg-rose-100 text-rose-800', 'bg-violet-100 text-violet-800'];
@endphp
<span {{ $attributes->merge(['class' => "inline-flex shrink-0 items-center justify-center rounded-full font-bold ring-2 ring-white {$size} ".$palette[$user->id % count($palette)]]) }} title="{{ $user->name }}">
    {{ $user->initials() }}
</span>
