{{-- Tenggat: merah bila terlambat, kuning bila hari ini/besok --}}
@props(['task'])
@php
    $days = $task['due'] ? (int) today()->diffInDays($task['due'], false) : null;
    $done = $task['status'] === \App\Services\Kms\TaskStatus::Completed;
@endphp
<span {{ $attributes->class([
    'inline-flex items-center gap-1 whitespace-nowrap',
    'font-semibold text-red-600' => $task['is_overdue'],
    'font-semibold text-amber-700' => ! $done && ! $task['is_overdue'] && $days !== null && $days <= 1,
    'text-slate-600' => $done || $days === null || $days > 1,
]) }}>
    @if ($task['due'])
        {{ $task['due']->translatedFormat('d M Y') }}
        @if (! $done)
            @if ($task['is_overdue']) <span class="text-xs">(terlambat)</span>
            @elseif ($days === 0) <span class="text-xs">(hari ini)</span>
            @elseif ($days === 1) <span class="text-xs">(besok)</span>
            @endif
        @endif
    @else
        —
    @endif
</span>
