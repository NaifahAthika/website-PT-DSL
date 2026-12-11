@extends('layouts.repository')

@php $uploads = config('kodifikasi.uploads'); @endphp

@section('title', 'Unggah Versi Baru')

@section('content')
    <div class="max-w-2xl">
        <x-kms.back-link :href="route('kms.kodifikasi.dokumen.show', $document)" label="Detail Dokumen" />
        <x-kms.page-header title="Unggah Versi Baru" :eyebrow="$document->title"
                           :description="'Versi aktif saat ini: v'.$document->current_version.'. Versi lama tetap tersimpan pada riwayat.'" />

        <form method="POST" enctype="multipart/form-data" data-upload-form action="{{ route('kms.kodifikasi.dokumen.versi.store', $document) }}"
              class="ws-card space-y-5 p-5 sm:p-6">
            @csrf

            <div>
                <label for="file" class="ws-label">Berkas Revisi</label>
                <input id="file" name="file" type="file" required class="ws-input" accept=".{{ implode(',.', $uploads['mimes']) }}">
                <p class="mt-1 text-xs text-slate-500">
                    {{ strtoupper(implode(', ', array_diff($uploads['mimes'], ['jpeg']))) }} · maks. {{ \Illuminate\Support\Number::fileSize($uploads['max_kb'] * 1024) }}
                </p>
            </div>

            <div>
                <label for="change_note" class="ws-label">Catatan Perubahan</label>
                <textarea id="change_note" name="change_note" rows="3" maxlength="500" required class="ws-input"
                          placeholder="Contoh: Penyesuaian alur dengan ketentuan terbaru.">{{ old('change_note') }}</textarea>
            </div>

            <div class="flex flex-col-reverse gap-2 sm:flex-row sm:justify-end">
                <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary" data-upload-submit>Unggah Versi {{ $document->current_version + 1 }}</button>
            </div>
        </form>
    </div>
@endsection
