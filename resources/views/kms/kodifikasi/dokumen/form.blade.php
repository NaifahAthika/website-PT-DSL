@extends('layouts.repository')

@php
    $editing = $document !== null;
    $uploads = config('kodifikasi.uploads');
@endphp

@section('title', $editing ? 'Ubah Dokumen' : 'Unggah Dokumen')

@section('content')
    <div class="max-w-3xl">
        <x-kms.back-link :href="$editing ? route('kms.kodifikasi.dokumen.show', $document) : route('kms.kodifikasi.dokumen.index')"
                         :label="$editing ? 'Detail Dokumen' : 'Arsip Dokumen'" />
        <x-kms.page-header :title="$editing ? 'Ubah Dokumen' : 'Unggah Dokumen'" eyebrow="Arsip Dokumen"
                           :description="$editing ? 'Mengubah informasi dokumen. Berkas baru diunggah sebagai versi baru.' : null" />

        <form method="POST" enctype="multipart/form-data" @unless ($editing) data-upload-form @endunless
              action="{{ $editing ? route('kms.kodifikasi.dokumen.update', $document) : route('kms.kodifikasi.dokumen.store') }}"
              class="ws-card space-y-5 p-5 sm:p-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div>
                <label for="title" class="ws-label">Judul Dokumen</label>
                <input id="title" name="title" type="text" maxlength="200" required class="ws-input"
                       value="{{ old('title', $document?->title) }}" placeholder="Contoh: SOP Pengurusan PIB">
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="doc_type" class="ws-label">Jenis Dokumen</label>
                    <select id="doc_type" name="doc_type" required class="ws-input">
                        <option value="">Pilih jenis…</option>
                        @foreach ($docTypes as $type)
                            <option value="{{ $type }}" @selected(old('doc_type', $document?->doc_type) === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
                <div>
                    <label for="category_id" class="ws-label">Kategori</label>
                    <select id="category_id" name="category_id" required class="ws-input">
                        <option value="">Pilih kategori…</option>
                        @include('kms.kodifikasi.dokumen._category-options', ['selected' => old('category_id', $document?->category_id)])
                    </select>
                    @if ($categories->isEmpty())
                        <p class="mt-1 text-xs text-amber-700">Belum ada kategori. Tambahkan dulu di Kelola Kategori.</p>
                    @endif
                </div>
            </div>

            <div>
                <label for="description" class="ws-label">Deskripsi <span class="font-normal text-slate-500">(opsional)</span></label>
                <textarea id="description" name="description" rows="3" maxlength="2000" class="ws-input"
                          placeholder="Tuliskan deskripsi singkat isi dokumen…">{{ old('description', $document?->description) }}</textarea>
            </div>

            @unless ($editing)
                <div>
                    <label for="file" class="ws-label">Berkas</label>
                    <input id="file" name="file" type="file" required class="ws-input"
                           accept=".{{ implode(',.', $uploads['mimes']) }}">
                    <p class="mt-1 text-xs text-slate-500">
                        {{ strtoupper(implode(', ', array_diff($uploads['mimes'], ['jpeg']))) }} · maks. {{ \Illuminate\Support\Number::fileSize($uploads['max_kb'] * 1024) }}
                    </p>
                </div>

                <div>
                    <label for="change_note" class="ws-label">Catatan Versi <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="change_note" name="change_note" type="text" maxlength="500" class="ws-input"
                           value="{{ old('change_note') }}" placeholder="Contoh: Versi awal">
                </div>
            @endunless

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ $editing ? route('kms.kodifikasi.dokumen.show', $document) : route('kms.kodifikasi.dokumen.index') }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary" data-upload-submit>{{ $editing ? 'Simpan Perubahan' : 'Simpan Dokumen' }}</button>
            </div>
        </form>
    </div>
@endsection
