@extends('layouts.workspace')

@php
    use App\Services\Kms\TaskStatus;
    $me = auth()->user();
    $isReviewer = $me->isSupervisor() && $task['status'] === TaskStatus::UnderReview;
    $lastRevision = $activities->first(fn ($a) => $a['from'] === TaskStatus::UnderReview && $a['to'] === TaskStatus::InProgress && $a['note']);
    $uploads = config('kms.uploads');
    $pegawaiActions = [
        TaskStatus::InProgress->value => ['label' => $task['status'] === TaskStatus::Todo ? 'Mulai Kerjakan' : 'In Progress', 'icon' => 'play', 'class' => 'ws-btn-primary'],
        TaskStatus::UnderReview->value => ['label' => 'Ajukan Review', 'icon' => 'send', 'class' => 'ws-btn-primary'],
        TaskStatus::Todo->value => ['label' => 'Kembalikan ke To-Do', 'icon' => 'undo', 'class' => 'ws-btn-secondary'],
    ];
@endphp

@section('title', $task['title'])
@section('inline_errors', true)

@section('content')
    <x-kms.back-link :href="route('kms.personalisasi.papan')" label="Papan Tugas" />

    {{-- ===================== Judul & properti ===================== --}}
    <div class="ws-card overflow-hidden">
        <div class="relative flex flex-col gap-4 bg-gradient-to-r from-navy-900 to-navy-700 px-5 py-5 sm:flex-row sm:items-start sm:justify-between sm:px-7">
            <span class="absolute inset-x-0 top-0 h-1 bg-gradient-to-r from-gold-400 to-gold-600" aria-hidden="true"></span>
            <div class="min-w-0">
                <p class="inline-flex items-center gap-2 text-xs font-bold tracking-[0.18em] text-gold-400 uppercase"><span class="h-0.5 w-6 rounded-full bg-gold-400"></span>{{ $task['category'] }}</p>
                <h1 class="mt-2 text-2xl font-extrabold tracking-tight text-white sm:text-3xl">{{ $task['title'] }}</h1>
            </div>
            @if ($me->isSupervisor())
                <a href="{{ route('kms.personalisasi.tugas.edit', $task['id']) }}" class="ws-btn shrink-0 border border-white/30 bg-white/10 text-white hover:bg-white/20"><x-icon name="pencil" class="size-4" /> Ubah</a>
            @endif
        </div>

    @if ($errors->any())
        <div class="mt-5 rounded-xl border border-red-200 bg-red-50 px-4 py-3 text-sm text-red-700" role="alert">{{ $errors->first() }}</div>
    @endif

    <dl class="grid grid-cols-1 gap-x-8 gap-y-2.5 px-5 py-4 text-sm sm:grid-cols-2 sm:px-7 lg:grid-cols-3">
        <div class="flex items-center gap-3"><dt class="w-24 shrink-0 text-slate-500">Status</dt><dd><x-kms.status-badge :status="$task['status']" /></dd></div>
        <div class="flex items-center gap-3"><dt class="w-24 shrink-0 text-slate-500">Prioritas</dt><dd><x-kms.priority-badge :priority="$task['priority']" /></dd></div>
        <div class="flex items-center gap-3"><dt class="w-24 shrink-0 text-slate-500">Tenggat</dt><dd><x-kms.due-date :task="$task" /></dd></div>
        <div class="flex items-center gap-3"><dt class="w-24 shrink-0 text-slate-500">Penerima</dt><dd class="min-w-0"><x-kms.avatars :users="$task['assignees']" names /></dd></div>
        <div class="flex items-center gap-3"><dt class="w-24 shrink-0 text-slate-500">Dibuat oleh</dt><dd class="text-slate-800">{{ $task['creator']?->name ?? '-' }}</dd></div>
        <div class="flex items-start gap-3">
            <dt class="w-24 shrink-0 text-slate-500">Panduan</dt>
            <dd class="min-w-0 flex-1 space-y-1">
                @forelse ($sops as $sop)
                    <a href="{{ route('kms.kodifikasi') }}" class="flex min-w-0 items-start gap-1.5 font-medium text-navy-700 hover:underline" title="Buka di KMS Kodifikasi">
                        <x-icon name="book" class="size-4 shrink-0" /><span class="min-w-0 sm:truncate">{{ $sop['code'] }} · {{ $sop['title'] }}</span>
                    </a>
                @empty
                    <span class="text-slate-400">—</span>
                @endforelse
            </dd>
        </div>
    </dl>
    </div>

    {{-- HP: aksi status → konten → riwayat. Desktop: konten di kiri, aksi & riwayat di kanan. --}}
    <div class="mt-5 grid gap-6 xl:grid-cols-[minmax(0,1fr)_20rem] xl:grid-rows-[auto_1fr]">
        <div class="empty:hidden xl:col-start-2 xl:row-start-1">
            {{-- Review Supervisor (F-11) --}}
            @if ($isReviewer)
                <form method="POST" action="{{ route('kms.personalisasi.tugas.status', $task['id']) }}" class="ws-card border-amber-300 p-4">
                    @csrf @method('PATCH')
                    <p class="flex items-center gap-2 font-semibold text-slate-900"><x-icon name="eye" class="size-5 text-amber-600" /> Review Tugas</p>
                    <label for="note" class="ws-label mt-4">Catatan Revisi <span class="font-normal text-slate-500">(wajib diisi jika dikembalikan)</span></label>
                    <textarea id="note" name="note" rows="4" maxlength="1000" class="ws-input" placeholder="mis. Nomor kontainer pada B/L belum sesuai booking.">{{ old('note') }}</textarea>
                    @error('note') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                    <div class="mt-3 grid gap-2">
                        <button type="submit" name="status" value="{{ TaskStatus::Completed->value }}" class="ws-btn ws-btn-success"><x-icon name="check" class="size-4" /> Setujui (Completed)</button>
                        <button type="submit" name="status" value="{{ TaskStatus::InProgress->value }}" data-require-note class="ws-btn ws-btn-secondary"><x-icon name="undo" class="size-4" /> Kembalikan ke In Progress</button>
                    </div>
                </form>
            @elseif ($transitions)
                {{-- Aksi status pegawai (F-08) --}}
                <div class="ws-card p-4">
                    <p class="font-semibold text-slate-900">Perbarui Status</p>
                    @if ($task['status'] === TaskStatus::InProgress && $proofs->isEmpty())
                        <p class="mt-1 text-xs text-amber-700">Unggah bukti dulu sebelum review.</p>
                    @endif
                    <div class="mt-3 grid gap-2">
                        @foreach ($transitions as $to)
                            <form method="POST" action="{{ route('kms.personalisasi.tugas.status', $task['id']) }}">
                                @csrf @method('PATCH')
                                <input type="hidden" name="status" value="{{ $to->value }}">
                                <button type="submit" class="ws-btn {{ $pegawaiActions[$to->value]['class'] }} w-full">
                                    <x-icon :name="$pegawaiActions[$to->value]['icon']" class="size-4" /> {{ $pegawaiActions[$to->value]['label'] }}
                                </button>
                            </form>
                        @endforeach
                    </div>
                </div>
            @elseif ($task['status'] === TaskStatus::UnderReview)
                <div class="rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm text-amber-900">Tugas sedang ditinjau Supervisor.</div>
            @elseif ($task['status'] === TaskStatus::Completed)
                <div class="flex items-center gap-2 rounded-xl border border-emerald-200 bg-emerald-50 p-4 text-sm font-medium text-emerald-800"><x-icon name="check-circle" class="size-5" /> Tugas telah disetujui.</div>
            @endif
        </div>

        {{-- ===================== Kolom utama ===================== --}}
        <div class="min-w-0 space-y-6 xl:col-start-1 xl:row-span-2 xl:row-start-1">
            @if ($lastRevision && $task['status'] === TaskStatus::InProgress)
                <div class="flex gap-3 rounded-xl border border-amber-200 bg-amber-50 p-4 text-sm">
                    <x-icon name="undo" class="mt-0.5 size-5 shrink-0 text-amber-700" />
                    <div>
                        <p class="font-semibold text-amber-900">Dikembalikan untuk revisi oleh {{ $lastRevision['user']?->firstName() }} · {{ $lastRevision['time']->diffForHumans() }}</p>
                        <p class="mt-1 whitespace-pre-line text-amber-900">{{ $lastRevision['note'] }}</p>
                    </div>
                </div>
            @endif

            <section>
                <h2 class="ws-eyebrow mb-3">Instruksi</h2>
                <div class="ws-card border-l-4 border-l-navy-700 px-5 py-4 leading-relaxed whitespace-pre-line text-slate-800">{{ $task['instruction'] ?: '—' }}</div>

                @if ($references->isNotEmpty())
                    <ul class="mt-4 flex flex-wrap gap-2">
                        @foreach ($references as $file)
                            <li>
                                <a href="{{ route('kms.personalisasi.lampiran.download', $file['id']) }}" class="inline-flex items-center gap-2 rounded-lg border border-slate-200 px-3 py-1.5 text-sm font-medium text-slate-700 transition hover:border-slate-300 hover:bg-slate-50">
                                    <x-icon name="paperclip" class="size-4 text-slate-400" />{{ $file['file_name'] }}
                                </a>
                            </li>
                        @endforeach
                    </ul>
                @endif
            </section>

            {{-- Catatan kerja berbasis blok + Kendala (F-09) --}}
            <section>
                <div class="mb-2 flex items-center justify-between gap-3">
                    <h2 class="ws-eyebrow">Catatan Kerja & Kendala</h2>
                    @if ($canEditBlocks)
                        <span class="text-xs text-slate-400" data-editor-status>Tersimpan otomatis</span>
                    @endif
                </div>
                <div class="ws-card px-4 py-3 sm:px-6">
                    @if ($canEditBlocks)
                        <p class="mb-2 border-b border-slate-100 pb-2 text-xs text-slate-500">Klik <strong>+</strong> untuk checklist atau blok <strong class="text-amber-700">Kendala</strong>.</p>
                    @endif
                    @if ($canEditBlocks || $hasBlocks)
                        <div class="ws-editor min-h-24" data-editor
                             data-readonly="{{ $canEditBlocks ? 'false' : 'true' }}"
                             data-save-url="{{ route('kms.personalisasi.tugas.catatan', $task['id']) }}"></div>
                        <script type="application/json" data-editor-data>@json($editorData)</script>
                        <noscript><p class="text-sm text-slate-500">Aktifkan JavaScript untuk melihat catatan.</p></noscript>
                    @else
                        <p class="py-4 text-sm text-slate-400">Belum ada catatan.</p>
                    @endif
                </div>
            </section>

            {{-- Bukti pengerjaan (F-10) --}}
            <section>
                <h2 class="ws-eyebrow mb-3">Bukti Pengerjaan</h2>
                <div class="ws-card divide-y divide-slate-100">
                    @forelse ($proofs as $file)
                        <div class="flex items-center gap-3 px-4 py-3 text-sm">
                            <span class="flex size-9 shrink-0 items-center justify-center rounded-lg bg-slate-100 text-[10px] font-bold text-slate-600 uppercase">{{ pathinfo($file['file_name'], PATHINFO_EXTENSION) }}</span>
                            <div class="min-w-0 flex-1">
                                <a href="{{ route('kms.personalisasi.lampiran.download', $file['id']) }}" class="block truncate font-semibold text-slate-900 hover:underline">{{ $file['file_name'] }}</a>
                                <p class="text-xs text-slate-500">{{ $file['uploader']?->firstName() }} · {{ $file['time']->diffForHumans() }} · {{ Number::fileSize($file['size'] ?? 0) }}</p>
                            </div>
                            <a href="{{ route('kms.personalisasi.lampiran.download', $file['id']) }}" class="ws-btn ws-btn-ghost p-1.5" aria-label="Unduh"><x-icon name="download" class="size-4" /></a>
                            @if ($task['status'] !== TaskStatus::Completed && ($me->isSupervisor() || (int) $file['uploaded_by'] === (int) $me->id))
                                <form method="POST" action="{{ route('kms.personalisasi.lampiran.destroy', $file['id']) }}" data-confirm="Hapus berkas {{ $file['file_name'] }}?">
                                    @csrf @method('DELETE')
                                    <button type="submit" class="ws-btn ws-btn-ghost p-1.5 hover:text-red-600" aria-label="Hapus"><x-icon name="trash" class="size-4" /></button>
                                </form>
                            @endif
                        </div>
                    @empty
                        <p class="px-4 py-4 text-sm text-slate-400">Belum ada bukti pengerjaan.</p>
                    @endforelse

                    @if ($canUploadProof)
                        <form method="POST" action="{{ route('kms.personalisasi.lampiran.store', $task['id']) }}" enctype="multipart/form-data" class="flex flex-col gap-2 p-3 sm:flex-row sm:items-center">
                            @csrf
                            <input type="hidden" name="kind" value="proof">
                            <label class="flex min-w-0 flex-1 cursor-pointer items-center gap-2 rounded-lg border border-dashed border-slate-300 px-3 py-2 text-sm text-slate-600 transition hover:border-navy-400 hover:bg-slate-50">
                                <x-icon name="paperclip" class="size-4 shrink-0 text-slate-400" />
                                <span class="truncate" data-file-names data-placeholder="Pilih berkas ({{ strtoupper(implode(', ', array_diff($uploads['mimes'], ['jpeg']))) }}, maks. {{ $uploads['max_kb'] / 1024 }} MB)">Pilih berkas ({{ strtoupper(implode(', ', array_diff($uploads['mimes'], ['jpeg']))) }}, maks. {{ $uploads['max_kb'] / 1024 }} MB)</span>
                                <input type="file" name="files[]" multiple required accept=".{{ implode(',.', $uploads['mimes']) }}" class="sr-only" data-file-input>
                            </label>
                            <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="upload" class="size-4" /> Unggah</button>
                        </form>
                    @endif
                </div>
            </section>

            {{-- Diskusi (F-12) --}}
            <section id="diskusi" class="scroll-mt-20">
                <h2 class="ws-eyebrow mb-3">Diskusi ({{ $comments->count() }})</h2>

                <ol class="space-y-4">
                    @forelse ($comments as $comment)
                        <li class="flex gap-3">
                            @if ($comment['user']) <x-kms.avatar :user="$comment['user']" /> @endif
                            <div class="min-w-0 flex-1">
                                <p class="text-sm">
                                    <span class="font-semibold text-slate-900">{{ $comment['user']?->name ?? 'Pengguna' }}</span>
                                    <span class="text-xs text-slate-400" title="{{ $comment['time']->translatedFormat('d M Y H:i') }}">· {{ $comment['time']->diffForHumans() }}</span>
                                </p>
                                <div class="mt-1 text-sm leading-relaxed break-words text-slate-700">{!! app(\App\Services\Kms\TaskService::class)->renderComment($comment['body'], $task) !!}</div>
                            </div>
                        </li>
                    @empty
                        <li class="text-sm text-slate-400">Belum ada diskusi.</li>
                    @endforelse
                </ol>

                <form method="POST" action="{{ route('kms.personalisasi.tugas.komentar', $task['id']) }}" class="mt-5 flex gap-3">
                    @csrf
                    <x-kms.avatar :user="$me" class="hidden sm:inline-flex" />
                    <div class="min-w-0 flex-1">
                        <label for="comment-body" class="sr-only">Tulis komentar</label>
                        <textarea id="comment-body" name="body" rows="3" maxlength="2000" required data-mention-input
                                  placeholder="Tulis komentar… (@Nama untuk menyebut)" class="ws-input">{{ old('body') }}</textarea>
                        @error('body') <p class="mt-1 text-sm text-red-600">{{ $message }}</p> @enderror
                        <div class="mt-2 flex flex-wrap items-center gap-1.5 text-xs text-slate-500">
                            <span>Sebut:</span>
                            @foreach ($participants as $p)
                                <button type="button" data-mention="{{ $p->firstName() }}" class="cursor-pointer rounded-full bg-slate-100 px-2 py-0.5 font-medium text-slate-700 transition hover:bg-blue-50 hover:text-blue-700">{{ '@'.$p->firstName() }}</button>
                            @endforeach
                            <button type="submit" class="ws-btn ws-btn-primary ml-auto"><x-icon name="send" class="size-4" /> Kirim</button>
                        </div>
                    </div>
                </form>
            </section>
        </div>

        {{-- ===================== Riwayat ===================== --}}
        <aside class="space-y-6 xl:col-start-2 xl:row-start-2">
            {{-- Riwayat aktivitas (F-14, NF-05) --}}
            <section>
                <h2 class="ws-eyebrow mb-3">Riwayat Aktivitas</h2>
                <ol class="relative space-y-4 border-l border-slate-200 pl-5">
                    @foreach ($activities as $a)
                        <li class="relative text-sm">
                            <span class="absolute top-1.5 -left-[25px] size-2.5 rounded-full ring-4 ring-slate-100 {{ $a['to']?->dot() ?? 'bg-slate-300' }}"></span>
                            <p class="text-slate-700">
                                <span class="font-semibold text-slate-900">{{ $a['user']?->firstName() ?? 'Sistem' }}</span>
                                @if ($a['from'] && $a['to'])
                                    memindahkan <span class="font-medium">{{ $a['from']->label() }}</span> → <span class="font-medium">{{ $a['to']->label() }}</span>
                                @else
                                    {{ $a['note'] ?? 'memperbarui tugas' }}
                                @endif
                            </p>
                            @if ($a['from'] && $a['note'])
                                <p class="mt-1 rounded-md bg-slate-50 px-2 py-1 text-xs whitespace-pre-line text-slate-600">“{{ $a['note'] }}”</p>
                            @endif
                            <time class="text-xs text-slate-400" datetime="{{ $a['time']->toIso8601String() }}">{{ $a['time']->translatedFormat('d M Y, H:i') }}</time>
                        </li>
                    @endforeach
                </ol>
            </section>
        </aside>
    </div>
@endsection
