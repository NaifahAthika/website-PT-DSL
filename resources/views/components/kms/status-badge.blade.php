@props(['status'])
<span {{ $attributes->merge(['class' => 'ws-badge '.$status->badge()]) }}>
    <span class="size-1.5 rounded-full {{ $status->dot() }}"></span>{{ $status->label() }}
</span>
