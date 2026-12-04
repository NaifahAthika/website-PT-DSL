@extends('layouts.workspace')

@section('title', 'Notifikasi')

@php $unreadCount = $notifications->whereNull('read_at')->count(); @endphp

@section('content')
    <div class="max-w-4xl">
        <x-kms.page-header title="Notifikasi" :eyebrow="$unreadCount ? $unreadCount.' belum dibaca' : 'Semua sudah dibaca'">
            @if ($unreadCount)
                <x-slot:actions>
                    <form method="POST" action="{{ route('kms.personalisasi.notifikasi.read-all') }}">
                        @csrf
                        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="check" class="size-4" /> Tandai dibaca</button>
                    </form>
                </x-slot:actions>
            @endif
        </x-kms.page-header>

        <div class="ws-card overflow-hidden">
            @forelse ($notifications as $n)
                <a href="{{ route('kms.personalisasi.notifikasi.open', $n['id']) }}"
                   @class(['flex items-start gap-3 border-b border-slate-100 px-4 py-3.5 transition last:border-b-0 hover:bg-slate-50', 'bg-blue-50/40' => ! $n['read_at']])>
                    <span @class([
                        'mt-0.5 flex size-9 shrink-0 items-center justify-center rounded-lg',
                        'bg-red-50 text-red-600' => $n['type'] === 'deadline',
                        'bg-blue-50 text-blue-600' => in_array($n['type'], ['mentioned', 'commented']),
                        'bg-emerald-50 text-emerald-600' => $n['type'] === 'status_changed',
                        'bg-navy-50 text-navy-700' => $n['type'] === 'task_assigned',
                    ])>
                        <x-icon :name="$n['meta']['icon']" class="size-[18px]" />
                    </span>
                    <span class="min-w-0 flex-1">
                        <span @class(['block text-sm', 'font-semibold text-slate-900' => ! $n['read_at'], 'text-slate-700' => $n['read_at']])>{{ $n['data']['message'] }}</span>
                        <span class="mt-0.5 block text-xs text-slate-400">{{ $n['meta']['label'] }} · {{ $n['time']->diffForHumans() }}</span>
                    </span>
                    @unless ($n['read_at'])
                        <span class="mt-2 size-2 shrink-0 rounded-full bg-blue-600" aria-label="Belum dibaca"></span>
                    @endunless
                </a>
            @empty
                <x-kms.empty icon="bell" title="Belum ada notifikasi" />
            @endforelse
        </div>
    </div>
@endsection
