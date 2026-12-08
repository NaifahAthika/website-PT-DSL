@extends('layouts.repository')

@php
    $editing = $article !== null;
    $selectedDocs = array_map('intval', old('document_ids', $article?->documents->pluck('id')->all() ?? []));
    $tagText = old('tags', $article?->tags->pluck('name')->implode(', '));
    $tagText = is_array($tagText) ? implode(', ', $tagText) : $tagText;
    $listRoute = auth()->user()->isAdmin() ? route('kms.kodifikasi.artikel.index') : route('kms.kodifikasi.kontribusi.index');
    $listLabel = auth()->user()->isAdmin() ? 'Artikel Pengetahuan' : 'Kontribusi Saya';
    $intro = auth()->user()->isAdmin()
        ? 'Artikel disimpan sebagai Draf. Ringkasan dan Isi/Langkah Kerja wajib lengkap sebelum diajukan atau diterbitkan.'
        : 'Artikel disimpan sebagai Draf. Setelah lengkap, ajukan untuk diverifikasi Knowledge Manager sebelum diterbitkan.';
@endphp

@section('title', $editing ? 'Ubah Artikel' : 'Tulis Artikel')

@section('content')
    <div class="max-w-3xl">
        <x-kms.back-link :href="$editing ? route('kms.kodifikasi.artikel.show', $article) : $listRoute"
                         :label="$editing ? 'Detail Artikel' : $listLabel" />
        <x-kms.page-header :title="$editing ? 'Ubah Artikel' : 'Tulis Artikel Pengetahuan'" eyebrow="Templat Kodifikasi"
                           :description="$editing ? null : $intro" />

        <form method="POST" action="{{ $editing ? route('kms.kodifikasi.artikel.update', $article) : route('kms.kodifikasi.artikel.store') }}"
              class="ws-card space-y-5 p-5 sm:p-6">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div>
                <label for="title" class="ws-label">Judul</label>
                <input id="title" name="title" type="text" maxlength="200" required class="ws-input"
                       value="{{ old('title', $article?->title) }}" placeholder="Contoh: Penanganan PEB Ditolak">
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="category_id" class="ws-label">Kategori</label>
                    <select id="category_id" name="category_id" required class="ws-input">
                        <option value="">Pilih kategori…</option>
                        @include('kms.kodifikasi.dokumen._category-options', ['selected' => old('category_id', $article?->category_id)])
                    </select>
                </div>
                <div>
                    <label for="type" class="ws-label">Jenis Pengetahuan</label>
                    <select id="type" name="type" required class="ws-input">
                        <option value="">Pilih jenis…</option>
                        @foreach ($types as $type)
                            <option value="{{ $type }}" @selected(old('type', $article?->type) === $type)>{{ $type }}</option>
                        @endforeach
                    </select>
                </div>
            </div>

            <div>
                <label for="summary" class="ws-label">Ringkasan</label>
                <textarea id="summary" name="summary" rows="2" maxlength="1000" class="ws-input"
                          placeholder="Tujuan dan konteks penggunaan pengetahuan…">{{ old('summary', $article?->summary) }}</textarea>
            </div>

            <div>
                <label for="content" class="ws-label">Isi / Langkah Kerja</label>
                <textarea id="content" name="content" rows="8" maxlength="20000" class="ws-input"
                          placeholder="1. Tuliskan langkah secara berurutan…">{{ old('content', $article?->content) }}</textarea>
            </div>

            <div>
                <label for="problem_solution" class="ws-label">Kendala dan Solusi <span class="font-normal text-slate-400">(opsional)</span></label>
                <textarea id="problem_solution" name="problem_solution" rows="3" maxlength="10000" class="ws-input"
                          placeholder="Kendala yang pernah terjadi beserta penyelesaiannya…">{{ old('problem_solution', $article?->problem_solution) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <div>
                    <label for="document_ids" class="ws-label">Dokumen Terkait <span class="font-normal text-slate-400">(opsional)</span></label>
                    <select id="document_ids" name="document_ids[]" multiple size="5" class="ws-input">
                        @foreach ($documents as $document)
                            <option value="{{ $document->id }}" @selected(in_array($document->id, $selectedDocs, true))>{{ $document->title }} ({{ $document->doc_type }})</option>
                        @endforeach
                    </select>
                    <p class="mt-1 text-xs text-slate-500">Tahan Ctrl/Cmd untuk memilih lebih dari satu.</p>
                </div>
                <div>
                    <label for="tags" class="ws-label">Tag <span class="font-normal text-slate-400">(opsional)</span></label>
                    <input id="tags" name="tags" type="text" class="ws-input" value="{{ $tagText }}" placeholder="PEB, HS, ekspor">
                    <p class="mt-1 text-xs text-slate-500">Pisahkan dengan koma, maksimal 10 tag.</p>
                </div>
            </div>

            <div class="flex justify-end gap-2">
                <a href="{{ $editing ? route('kms.kodifikasi.artikel.show', $article) : $listRoute }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Draf' }}</button>
            </div>
        </form>
    </div>
@endsection
