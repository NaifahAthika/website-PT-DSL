@extends('layouts.workspace')

@php $editing = $employee !== null; @endphp

@section('title', $editing ? 'Ubah Pegawai' : 'Tambah Pegawai')
@section('inline_errors', true)

@section('content')
    <div class="max-w-3xl">
        <x-kms.back-link :href="route('kms.personalisasi.pegawai.index')" label="Data Pegawai" />
        <x-kms.page-header :title="$editing ? 'Ubah Pegawai' : 'Tambah Pegawai'" eyebrow="Data Pegawai" />

        <form method="POST" action="{{ $editing ? route('kms.personalisasi.pegawai.update', $employee->id) : route('kms.personalisasi.pegawai.store') }}" class="ws-card" novalidate>
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="grid gap-5 p-5 sm:grid-cols-2 sm:p-6">
                <div class="sm:col-span-2">
                    <label for="name" class="ws-label">Nama lengkap</label>
                    <input id="name" name="name" value="{{ old('name', $employee?->name) }}" required maxlength="100" class="ws-input" autofocus>
                    @error('name') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div class="sm:col-span-2">
                    <label for="email" class="ws-label">Email</label>
                    <input id="email" type="email" name="email" value="{{ old('email', $employee?->email) }}" required placeholder="nama@dsl.co.id" class="ws-input">
                    @error('email') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="position" class="ws-label">Jabatan</label>
                    <input id="position" name="position" value="{{ old('position', $employee?->position) }}" required maxlength="100" placeholder="mis. Staf Dokumen" class="ws-input">
                    @error('position') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="role" class="ws-label">Peran</label>
                    <select id="role" name="role" class="ws-input">
                        @foreach (['pegawai' => 'Pegawai', 'supervisor' => 'Supervisor'] as $value => $label)
                            <option value="{{ $value }}" @selected(old('role', $employee?->role ?? 'pegawai') === $value)>{{ $label }}</option>
                        @endforeach
                    </select>
                    @error('role') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password" class="ws-label">Kata sandi {{ $editing ? 'baru' : '' }} @if ($editing)<span class="font-normal text-slate-400">(opsional)</span>@endif</label>
                    <input id="password" type="password" name="password" autocomplete="new-password" minlength="8" {{ $editing ? '' : 'required' }} class="ws-input" placeholder="Minimal 8 karakter">
                    @error('password') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>
                <div>
                    <label for="password_confirmation" class="ws-label">Ulangi kata sandi</label>
                    <input id="password_confirmation" type="password" name="password_confirmation" autocomplete="new-password" class="ws-input">
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 border-t border-slate-100 bg-slate-50/70 p-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ route('kms.personalisasi.pegawai.index') }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Tambah Pegawai' }}</button>
            </div>
        </form>
    </div>
@endsection
