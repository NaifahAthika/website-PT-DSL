@props(['users', 'names' => false])
<span {{ $attributes->merge(['class' => 'inline-flex items-center gap-2']) }}>
    <span class="flex shrink-0 -space-x-1.5">
        @foreach ($users->take(3) as $user)
            <x-kms.avatar :user="$user" size="size-7 text-[11px]" />
        @endforeach
        @if ($users->count() > 3)
            <span class="inline-flex size-7 items-center justify-center rounded-full bg-slate-100 text-[11px] font-bold text-slate-600 ring-2 ring-white">+{{ $users->count() - 3 }}</span>
        @endif
    </span>
    @if ($names)
        <span class="truncate text-slate-700">{{ $users->map->firstName()->implode(', ') }}</span>
    @endif
</span>
