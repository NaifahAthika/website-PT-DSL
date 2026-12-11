@extends('layouts.repository')

@php $editing = $category !== null; @endphp

@section('title', $editing ? 'Ubah Kategori' : 'Tambah Kategori')

@section('content')
    <div class="max-w-2xl">
        <x-kms.back-link :href="route('kms.kodifikasi.kategori.index')" label="Kelola Kategori" />
        <x-kms.page-header :title="$editing ? 'Ubah Kategori' : 'Tambah Kategori'" eyebrow="Administrasi" />

        <form method="POST" action="{{ $editing ? route('kms.kodifikasi.kategori.update', $category) : route('kms.kodifikasi.kategori.store') }}"
              class="ws-card space-y-5 p-5 sm:p-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div>
                <label for="name" class="ws-label">Nama Kategori</label>
                <input id="name" name="name" type="text" maxlength="100" required class="ws-input"
                       value="{{ old('name', $category?->name) }}" placeholder="Contoh: Ekspor">
            </div>

            <div>
                <label for="parent_id" class="ws-label">Kategori Induk</label>
                <select id="parent_id" name="parent_id" class="ws-input">
                    <option value="">— Tidak ada (kategori tingkat pertama) —</option>
                    @foreach ($parents as $parent)
                        <option value="{{ $parent->id }}" @selected((string) old('parent_id', $category?->parent_id) === (string) $parent->id)>{{ $parent->name }}</option>
                    @endforeach
                </select>
                <p class="mt-1 text-xs text-slate-500">Hanya kategori tingkat pertama yang dapat menjadi induk (maksimal dua tingkat).</p>
            </div>

            <div>
                <label for="description" class="ws-label">Deskripsi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="500" class="ws-input">{{ old('description', $category?->description) }}</textarea>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('kms.kodifikasi.kategori.index') }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">Simpan Kategori</button>
            </div>
        </form>
    </div>
@endsection
