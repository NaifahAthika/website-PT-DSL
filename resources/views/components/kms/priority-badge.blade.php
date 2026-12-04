@props(['priority'])
<span {{ $attributes->merge(['class' => 'ws-badge '.$priority->badge()]) }}>{{ $priority->label() }}</span>
