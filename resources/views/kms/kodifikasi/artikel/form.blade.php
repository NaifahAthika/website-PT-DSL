@extends('layouts.repository')

@php
    $editing = $article !== null;
    $selectedDocs = array_map('intval', old('document_ids', $article?->documents->pluck('id')->all() ?? []));
    $tagText = old('tags', $article?->tags->pluck('name')->implode(', '));
    $tagText = is_array($tagText) ? implode(', ', $tagText) : $tagText;
    $listRoute = route('kms.kodifikasi.artikel.index', ['tab' => 'saya']);
    $listLabel = 'Artikel Saya';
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
                <label for="problem_solution" class="ws-label">Kendala dan Solusi <span class="font-normal text-slate-500">(opsional)</span></label>
                <textarea id="problem_solution" name="problem_solution" rows="3" maxlength="10000" class="ws-input"
                          placeholder="Kendala yang pernah terjadi beserta penyelesaiannya…">{{ old('problem_solution', $article?->problem_solution) }}</textarea>
            </div>

            <div class="grid gap-5 sm:grid-cols-2">
                <fieldset>
                    <legend class="ws-label">Dokumen Terkait <span class="font-normal text-slate-500">(opsional)</span></legend>
                    <div class="max-h-48 space-y-1 overflow-y-auto rounded-lg border border-slate-300 p-2">
                        @forelse ($documents as $document)
                            <label class="flex cursor-pointer items-start gap-2 rounded-md px-1.5 py-1 text-sm hover:bg-slate-50">
                                <input type="checkbox" name="document_ids[]" value="{{ $document->id }}" class="mt-0.5 size-4 shrink-0 accent-navy-800"
                                       @checked(in_array($document->id, $selectedDocs, true))>
                                <span class="min-w-0 text-slate-800">{{ $document->title }} <span class="text-slate-500">({{ $document->doc_type }})</span></span>
                            </label>
                        @empty
                            <p class="px-1.5 py-1 text-sm text-slate-500">Belum ada dokumen di arsip.</p>
                        @endforelse
                    </div>
                </fieldset>
                <div>
                    <label for="tags" class="ws-label">Tag <span class="font-normal text-slate-500">(opsional)</span></label>
                    <input id="tags" name="tags" type="text" class="ws-input" value="{{ $tagText }}" placeholder="PEB, HS, ekspor">
                    <p class="mt-1 text-xs text-slate-500">Pisahkan dengan koma, maksimal 10 tag.</p>
                </div>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ $editing ? route('kms.kodifikasi.artikel.show', $article) : $listRoute }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Draf' }}</button>
            </div>
        </form>
    </div>
@endsection
