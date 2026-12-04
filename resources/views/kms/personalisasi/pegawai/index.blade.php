@extends('layouts.workspace')

@section('title', 'Data Pegawai')

@section('content')
    <x-kms.page-header title="Data Pegawai" :eyebrow="$users->where('is_active', true)->count().' akun aktif'">
        <x-slot:actions>
            <a href="{{ route('kms.personalisasi.pegawai.create') }}" class="ws-btn ws-btn-primary"><x-icon name="user-plus" class="size-4" /> Tambah Pegawai</a>
        </x-slot:actions>
    </x-kms.page-header>

    <form method="GET" class="mb-4 max-w-sm" role="search">
        <label class="relative block">
            <span class="sr-only">Cari pegawai</span>
            <x-icon name="search" class="pointer-events-none absolute top-1/2 left-3 size-4 -translate-y-1/2 text-slate-400" />
            <input type="search" name="q" value="{{ $q }}" placeholder="Cari nama, email, jabatan..." class="ws-input pl-9">
        </label>
    </form>

    <div class="ws-card overflow-hidden">
        @if ($users->isEmpty())
            <x-kms.empty icon="users" title="Pegawai tidak ditemukan" />
        @else
            <div class="hidden overflow-x-auto md:block">
                <table class="ws-table min-w-[44rem]">
                    <thead class="bg-navy-50/70">
                        <tr><th>Nama</th><th>Email</th><th>Jabatan</th><th>Peran</th><th>Status</th><th class="text-right">Aksi</th></tr>
                    </thead>
                    <tbody>
                        @foreach ($users as $user)
                            @php $isMe = (int) $user->id === (int) auth()->id(); @endphp
                            <tr @class(['transition hover:bg-slate-50', 'text-slate-400' => ! $user->is_active])>
                                <td>
                                    <span class="flex items-center gap-2.5">
                                        <x-kms.avatar :user="$user" size="size-7 text-[11px]" :class="$user->is_active ? '' : 'opacity-50'" />
                                        <span class="font-semibold {{ $user->is_active ? 'text-slate-900' : '' }}">{{ $user->name }}</span>
                                        @if ($isMe) <span class="text-xs text-slate-400">(Anda)</span> @endif
                                    </span>
                                </td>
                                <td>{{ $user->email }}</td>
                                <td>{{ $user->position }}</td>
                                <td>{{ $user->roleLabel() }}</td>
                                <td>
                                    <span @class(['ws-badge', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $user->is_active, 'bg-slate-100 text-slate-500 ring-slate-200' => ! $user->is_active])>
                                        {{ $user->is_active ? 'Aktif' : 'Nonaktif' }}
                                    </span>
                                </td>
                                <td class="text-right whitespace-nowrap">
                                    <a href="{{ route('kms.personalisasi.pegawai.edit', $user->id) }}" class="font-medium text-navy-700 hover:underline">Ubah</a>
                                    @unless ($isMe)
                                        <span class="mx-1 text-slate-300">|</span>
                                        <form method="POST" action="{{ route('kms.personalisasi.pegawai.toggle', $user->id) }}" class="inline"
                                              @if ($user->is_active) data-confirm="Nonaktifkan akun {{ $user->name }}? Pegawai ini tidak akan bisa login." @endif>
                                            @csrf @method('PATCH')
                                            <button type="submit" @class(['cursor-pointer font-medium hover:underline', 'text-red-600' => $user->is_active, 'text-emerald-700' => ! $user->is_active])>
                                                {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                            </button>
                                        </form>
                                    @endunless
                                </td>
                            </tr>
                        @endforeach
                    </tbody>
                </table>
            </div>

            {{-- HP: kartu per pegawai (aksi tetap terlihat) --}}
            <ul class="divide-y divide-slate-100 md:hidden">
                @foreach ($users as $user)
                    @php $isMe = (int) $user->id === (int) auth()->id(); @endphp
                    <li @class(['flex items-start gap-3 p-4', 'opacity-60' => ! $user->is_active])>
                        <x-kms.avatar :user="$user" />
                        <div class="min-w-0 flex-1">
                            <p class="flex flex-wrap items-center gap-x-2 gap-y-1">
                                <span class="font-semibold text-navy-950">{{ $user->name }}</span>
                                <span @class(['ws-badge', 'bg-emerald-50 text-emerald-700 ring-emerald-200' => $user->is_active, 'bg-slate-100 text-slate-500 ring-slate-200' => ! $user->is_active])>{{ $user->is_active ? 'Aktif' : 'Nonaktif' }}</span>
                            </p>
                            <p class="mt-0.5 truncate text-sm text-slate-500">{{ $user->position }} · {{ $user->roleLabel() }}</p>
                            <p class="truncate text-sm text-slate-500">{{ $user->email }}</p>
                            <div class="mt-3 flex gap-2">
                                <a href="{{ route('kms.personalisasi.pegawai.edit', $user->id) }}" class="ws-btn ws-btn-secondary flex-1 py-1.5"><x-icon name="pencil" class="size-4" /> Ubah</a>
                                @unless ($isMe)
                                    <form method="POST" action="{{ route('kms.personalisasi.pegawai.toggle', $user->id) }}" class="flex-1"
                                          @if ($user->is_active) data-confirm="Nonaktifkan akun {{ $user->name }}? Pegawai ini tidak akan bisa login." @endif>
                                        @csrf @method('PATCH')
                                        <button type="submit" @class(['ws-btn w-full py-1.5', 'ws-btn-danger' => $user->is_active, 'ws-btn-secondary text-emerald-700' => ! $user->is_active])>
                                            {{ $user->is_active ? 'Nonaktifkan' : 'Aktifkan' }}
                                        </button>
                                    </form>
                                @endunless
                            </div>
                        </div>
                    </li>
                @endforeach
            </ul>
        @endif
    </div>
@endsection
