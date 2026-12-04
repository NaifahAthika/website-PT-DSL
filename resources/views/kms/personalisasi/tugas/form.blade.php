@extends('layouts.workspace')

@php
    use App\Services\Kms\TaskPriority;
    $editing = $task !== null;
    $selectedAssignees = array_map('intval', old('assignees', $task['assignee_ids'] ?? []));
    $selectedSops = array_map('intval', old('sop_ids', $task['sop_ids'] ?? []));
    $uploads = config('kms.uploads');
@endphp

@section('title', $editing ? 'Ubah Tugas' : 'Tugas Baru')
@section('inline_errors', true)

@section('content')
    <div class="max-w-4xl">
        <x-kms.back-link :href="$editing ? route('kms.personalisasi.tugas.show', $task['id']) : route('kms.personalisasi.papan')" :label="$editing ? 'Detail Tugas' : 'Papan Tugas'" />
        <x-kms.page-header :title="$editing ? 'Ubah Tugas' : 'Tugas Baru'" eyebrow="Penugasan Kerja" />

        @if ($errors->any())
            <div class="mb-5 rounded-lg border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">
                {{ $errors->count() === 1 ? $errors->first() : 'Ada '.$errors->count().' isian yang perlu diperbaiki.' }}
            </div>
        @endif

        <form method="POST" enctype="multipart/form-data" novalidate
              action="{{ $editing ? route('kms.personalisasi.tugas.update', $task['id']) : route('kms.personalisasi.tugas.store') }}"
              class="ws-card divide-y divide-slate-100">
            @csrf
            @if ($editing) @method('PUT') @endif

            <div class="space-y-5 p-5 sm:p-6">
                <div>
                    <label for="title" class="ws-label">Judul <span class="text-red-500">*</span></label>
                    <input id="title" name="title" value="{{ old('title', $task['title'] ?? '') }}" maxlength="150" required autofocus
                           placeholder="mis. Draft B/L konsolidasi LCL" @class(['ws-input text-base font-semibold', 'border-red-400' => $errors->has('title')])>
                    @error('title') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div>
                    <label for="instruction" class="ws-label">Instruksi</label>
                    <textarea id="instruction" name="instruction" rows="5" maxlength="5000" placeholder="Jelaskan apa yang harus dikerjakan, dokumen yang diperlukan, dan hasil yang diharapkan."
                              class="ws-input leading-relaxed">{{ old('instruction', $task['instruction'] ?? '') }}</textarea>
                    @error('instruction') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                </div>

                <div class="grid gap-4 sm:grid-cols-3">
                    <div>
                        <label for="category_id" class="ws-label">Kategori <span class="text-red-500">*</span></label>
                        <select id="category_id" name="category_id" class="ws-input" required>
                            <option value="">Pilih kategori</option>
                            @foreach ($categories as $c)
                                <option value="{{ $c['id'] }}" @selected(old('category_id', $task['category_id'] ?? '') == $c['id'])>{{ $c['name'] }}</option>
                            @endforeach
                        </select>
                        @error('category_id') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="priority" class="ws-label">Prioritas <span class="text-red-500">*</span></label>
                        <select id="priority" name="priority" class="ws-input" required>
                            @foreach (TaskPriority::cases() as $p)
                                <option value="{{ $p->value }}" @selected(old('priority', $task['priority']->value ?? 'sedang') === $p->value)>{{ $p->label() }}</option>
                            @endforeach
                        </select>
                        @error('priority') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                    <div>
                        <label for="due_date" class="ws-label">Tenggat <span class="text-red-500">*</span></label>
                        <input id="due_date" type="date" name="due_date" value="{{ old('due_date', $task['due_date'] ?? '') }}" @unless ($editing) min="{{ today()->toDateString() }}" @endunless required class="ws-input">
                        @error('due_date') <p class="mt-1.5 text-sm text-red-600">{{ $message }}</p> @enderror
                    </div>
                </div>
            </div>

            {{-- Penerima tugas (F-04) --}}
            <fieldset class="p-5 sm:p-6">
                <legend class="ws-label mb-3">Penerima Tugas <span class="text-red-500">*</span></legend>
                                <div class="flex flex-wrap gap-2">
                    @foreach ($pegawai as $p)
                        <label class="cursor-pointer">
                            <input type="checkbox" name="assignees[]" value="{{ $p->id }}" class="peer sr-only" @checked(in_array((int) $p->id, $selectedAssignees, true))>
                            <span class="inline-flex items-center gap-2 rounded-full border border-slate-300 bg-white py-1 pr-3 pl-1 text-sm text-slate-700 transition peer-checked:border-navy-700 peer-checked:bg-navy-50 peer-checked:text-navy-900 peer-focus-visible:ring-4 peer-focus-visible:ring-navy-100 hover:border-slate-400">
                                <x-kms.avatar :user="$p" size="size-6 text-[10px]" class="ring-0" />
                                <span><span class="font-semibold">{{ '@'.$p->firstName() }}</span> <span class="text-slate-500">· {{ $p->position }}</span></span>
                            </span>
                        </label>
                    @endforeach
                </div>
                @error('assignees') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @error('assignees.*') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
            </fieldset>

            {{-- Panduan Kerja (SOP) dari modul Kodifikasi (F-05) --}}
            <fieldset class="p-5 sm:p-6">
                <legend class="ws-label">Panduan Kerja (SOP)</legend>
                <p class="mb-3 text-xs text-slate-500">Dari repositori KMS Kodifikasi <span class="text-amber-700">(contoh sementara)</span></p>
                <div class="grid gap-2 sm:grid-cols-2">
                    @foreach ($sopArticles as $sop)
                        <label class="flex cursor-pointer items-start gap-2.5 rounded-lg border border-slate-200 p-3 text-sm transition hover:bg-slate-50 has-[:checked]:border-navy-600 has-[:checked]:bg-navy-50">
                            <input type="checkbox" name="sop_ids[]" value="{{ $sop['id'] }}" class="mt-0.5 size-4 accent-navy-800" @checked(in_array((int) $sop['id'], $selectedSops, true))>
                            <span>
                                <span class="block font-semibold text-slate-900">{{ $sop['title'] }}</span>
                                <span class="text-xs text-slate-500">{{ $sop['code'] }}</span>
                            </span>
                        </label>
                    @endforeach
                </div>
            </fieldset>

            {{-- Berkas acuan (F-05, NF-04) --}}
            <div class="p-5 sm:p-6">
                <label for="files" class="ws-label">Berkas Acuan</label>
                <label for="files" class="flex cursor-pointer flex-col items-center justify-center gap-1 rounded-lg border-2 border-dashed border-slate-300 px-4 py-6 text-center transition hover:border-navy-400 hover:bg-slate-50">
                    <x-icon name="upload" class="size-6 text-slate-400" />
                    <span class="text-sm font-semibold text-slate-700">Pilih berkas</span>
                    <span class="text-xs text-slate-500">{{ strtoupper(implode(', ', array_diff($uploads['mimes'], ['jpeg']))) }} · maks. {{ $uploads['max_kb'] / 1024 }} MB per berkas, hingga 5 berkas</span>
                    <span class="text-xs font-medium text-navy-700" data-file-names></span>
                </label>
                <input id="files" type="file" name="files[]" multiple accept=".{{ implode(',.', $uploads['mimes']) }}" class="sr-only" data-file-input>
                @error('files') <p class="mt-2 text-sm text-red-600">{{ $message }}</p> @enderror
                @foreach ($errors->get('files.*') as $messages)
                    <p class="mt-2 text-sm text-red-600">{{ $messages[0] }}</p>
                @endforeach

                @if ($editing && $references->isNotEmpty())
                    <ul class="mt-3 divide-y divide-slate-100 rounded-lg border border-slate-200">
                        @foreach ($references as $file)
                            <li class="flex items-center gap-3 px-3 py-2 text-sm">
                                <x-icon name="paperclip" class="size-4 text-slate-400" />
                                <a href="{{ route('kms.personalisasi.lampiran.download', $file['id']) }}" class="min-w-0 flex-1 truncate font-medium text-slate-800 hover:underline">{{ $file['file_name'] }}</a>
                                <button type="submit" form="hapus-lampiran-{{ $file['id'] }}" class="ws-btn ws-btn-ghost p-1 text-slate-400 hover:text-red-600" aria-label="Hapus {{ $file['file_name'] }}">
                                    <x-icon name="trash" class="size-4" />
                                </button>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </div>

            <div class="flex flex-col-reverse gap-2 bg-slate-50/70 p-4 sm:flex-row sm:justify-end sm:px-6">
                <a href="{{ $editing ? route('kms.personalisasi.tugas.show', $task['id']) : route('kms.personalisasi.papan') }}" class="ws-btn ws-btn-secondary">Batal</a>
                <button type="submit" class="ws-btn ws-btn-primary">{{ $editing ? 'Simpan Perubahan' : 'Simpan Tugas' }}</button>
            </div>
        </form>

        @if ($editing)
            @foreach ($references as $file)
                <form id="hapus-lampiran-{{ $file['id'] }}" method="POST" action="{{ route('kms.personalisasi.lampiran.destroy', $file['id']) }}" class="hidden" data-confirm="Hapus berkas {{ $file['file_name'] }}?">
                    @csrf @method('DELETE')
                </form>
            @endforeach

            <div class="mt-6 flex flex-col gap-3 rounded-xl border border-red-200 p-5 sm:flex-row sm:items-center sm:justify-between">
                <div>
                    <p class="font-semibold text-slate-900">Hapus tugas</p>
                    <p class="text-sm text-slate-500">Semua catatan, komentar, dan lampiran ikut terhapus.</p>
                </div>
                <form method="POST" action="{{ route('kms.personalisasi.tugas.destroy', $task['id']) }}" data-confirm="Hapus tugas &quot;{{ $task['title'] }}&quot;? Tindakan ini tidak dapat dibatalkan.">
                    @csrf @method('DELETE')
                    <button type="submit" class="ws-btn ws-btn-danger"><x-icon name="trash" class="size-4" /> Hapus Tugas</button>
                </form>
            </div>
        @endif
    </div>
@endsection
