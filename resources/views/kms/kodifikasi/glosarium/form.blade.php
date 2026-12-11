@extends('layouts.repository')

@php $editing = $glossary !== null; @endphp

@section('title', $editing ? 'Ubah Istilah' : 'Tambah Istilah')

@section('content')
    <div class="max-w-2xl">
        <x-kms.back-link :href="route('kms.kodifikasi.glosarium.index')" label="Glosarium" />
        <x-kms.page-header :title="$editing ? 'Ubah Istilah' : 'Tambah Istilah'" eyebrow="Glosarium Ekspor-Impor" />

        <form method="POST" action="{{ $editing ? route('kms.kodifikasi.glosarium.update', $glossary) : route('kms.kodifikasi.glosarium.store') }}"
              class="ws-card space-y-5 p-5 sm:p-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div>
                <label for="term" class="ws-label">Istilah</label>
                <input id="term" name="term" type="text" maxlength="150" required class="ws-input"
                       value="{{ old('term', $glossary?->term) }}" placeholder="Contoh: Bill of Lading (B/L)">
            </div>

            <div>
                <label for="definition" class="ws-label">Definisi</label>
                <textarea id="definition" name="definition" rows="5" maxlength="2000" required class="ws-input"
                          placeholder="Penjelasan singkat dan jelas mengenai istilah…">{{ old('definition', $glossary?->definition) }}</textarea>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('kms.kodifikasi.glosarium.index') }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">Simpan Istilah</button>
            </div>
        </form>
    </div>
@endsection
