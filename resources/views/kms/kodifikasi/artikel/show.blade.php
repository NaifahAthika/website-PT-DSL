@extends('layouts.repository')

@section('title', $article->title)

@section('content')
    @php
        $user = auth()->user();
        $mine = $article->author_id === $user->id;
        $backTab = match (true) {
            $article->status === 'terbit' => [],
            $mine => ['tab' => 'saya'],
            $user->isAdmin() && $article->status === 'menunggu_verifikasi' => ['tab' => 'verifikasi'],
            default => ['tab' => 'semua'],
        };
        // Di HP penulis langsung melihat catatan revisi/alasan penolakan (panel samping tampil lebih dulu);
        // selain itu isi artikel dibaca dulu, baru tindakan/verifikasi di bawahnya
        $actionsFirst = $mine && in_array($article->status, ['revisi', 'ditolak'], true) && $article->review_note;
        $stars = fn (int $n) => str_repeat('★', $n).str_repeat('☆', 5 - $n);
    @endphp

    <x-kms.back-link :href="route('kms.kodifikasi.artikel.index', $backTab)"
                     :label="($backTab['tab'] ?? null) === 'saya' ? 'Artikel Saya' : 'Artikel Pengetahuan'" />

    @if ($article->status === 'menunggu_verifikasi' && $article->author_id === $user->id && ! $user->isAdmin())
        <p class="mb-4 rounded-xl border border-amber-200 bg-amber-50 px-4 py-3 text-sm text-amber-800">
            Artikel ini sedang menunggu verifikasi Knowledge Manager dan belum dapat diubah.
        </p>
    @endif

    <div class="grid gap-4 lg:grid-cols-[1fr_20rem]">
        {{-- Isi artikel sesuai templat kodifikasi (Gbr 3.16) --}}
        <article class="ws-card min-w-0 p-5 sm:p-6">
            <p class="ws-eyebrow">{{ ($article->category->parent ? $article->category->parent->name.' › ' : '').$article->category->name }}</p>
            <h1 class="mt-1 text-xl font-extrabold tracking-tight break-words text-navy-950 sm:text-2xl">{{ $article->title }}</h1>
            <div class="mt-2 flex flex-wrap items-center gap-2">
                <span class="ws-badge bg-navy-50 text-navy-700 ring-navy-100">{{ $article->type }}</span>
                @include('kms.kodifikasi.artikel._status-badge')
                {{-- Tag → Pencarian dengan filter tag --}}
                @foreach ($article->tags as $tag)
                    <a href="{{ route('kms.kodifikasi.pencarian', ['tag' => $tag->name]) }}" class="ws-badge bg-slate-100 text-slate-600 ring-slate-200 hover:bg-slate-200">#{{ $tag->name }}</a>
                @endforeach
            </div>
            <p class="mt-2 text-xs text-slate-500">
                Penulis: {{ $article->author->name }}
                @if ($article->verifier && $article->status === 'terbit') · Diverifikasi: {{ $article->verifier->name }} @endif
                · Diperbarui {{ $article->updated_at->translatedFormat('d M Y') }}
                @if ($article->status === 'terbit') · {{ number_format($article->view_count, 0, ',', '.') }} kali dilihat @endif
            </p>

            @foreach (['summary' => 'Ringkasan', 'content' => 'Langkah Kerja', 'problem_solution' => 'Kendala dan Solusi'] as $field => $heading)
                @if (filled($article->{$field}))
                    <section class="mt-5">
                        <h2 class="font-bold text-navy-950">{{ $heading }}</h2>
                        <p class="mt-1 leading-relaxed whitespace-pre-line text-slate-700">{{ $article->{$field} }}</p>
                    </section>
                @endif
            @endforeach

            @if (! $article->isComplete())
                <p class="mt-5 rounded-lg bg-amber-50 px-3 py-2 text-sm text-amber-800">Ringkasan atau Isi/Langkah Kerja belum lengkap.</p>
            @endif

            <section class="mt-5">
                <h2 class="font-bold text-navy-950">Dokumen Terkait</h2>
                @forelse ($article->documents as $document)
                    <a href="{{ route('kms.kodifikasi.dokumen.show', $document) }}"
                       class="mt-2 mr-2 inline-flex max-w-full items-start gap-1.5 rounded-lg bg-slate-100 px-2.5 py-1 text-sm font-medium text-slate-800 hover:bg-slate-200">
                        <x-icon name="document" class="mt-0.5 size-4 shrink-0" /> <span class="break-words">{{ $document->title }} (v{{ $document->current_version }})</span>
                    </a>
                @empty
                    <p class="mt-1 text-sm text-slate-500">Tidak ada dokumen terkait.</p>
                @endforelse
            </section>

            @if ($article->status === 'terbit')
                <section class="mt-6 border-t border-slate-100 pt-5" aria-labelledby="ulasan">
                    <h2 id="ulasan" class="font-bold text-navy-950">Umpan Balik Pembaca</h2>
                    @forelse ($feedbacks as $feedback)
                        <div class="mt-3 border-b border-slate-100 pb-3 last:border-b-0">
                            <p class="text-sm">
                                <span class="font-semibold text-slate-900">{{ $feedback->user->name }}</span>
                                <span class="ml-1 text-amber-700" aria-label="{{ $feedback->rating }} dari 5">{{ $stars($feedback->rating) }}</span>
                                <span class="ml-1 text-xs text-slate-500">{{ $feedback->updated_at->translatedFormat('d M Y') }}</span>
                            </p>
                            @if ($feedback->comment)
                                <p class="mt-1 text-sm whitespace-pre-line text-slate-700">{{ $feedback->comment }}</p>
                            @endif
                        </div>
                    @empty
                        <p class="mt-1 text-sm text-slate-500">Belum ada umpan balik untuk artikel ini.</p>
                    @endforelse
                </section>
            @endif
        </article>

        <aside @class(['space-y-4', 'order-first lg:order-none' => $actionsFirst])>

            {{-- Umpan balik (F-11, Gbr 3.16) --}}
            @can('feedback', $article)
                <form method="POST" action="{{ route('kms.kodifikasi.artikel.umpan-balik', $article) }}" class="ws-card space-y-3 p-5">
                    @csrf
                    <div class="flex items-baseline justify-between gap-2">
                        <h2 class="text-sm font-semibold text-slate-500">Umpan Balik</h2>
                        <p class="text-sm text-slate-600">
                            @if ($article->feedbacks_count)
                                <span class="font-bold text-slate-900">{{ number_format((float) $article->feedbacks_avg_rating, 1, ',', '.') }}</span>/5
                                · {{ $article->feedbacks_count }} penilaian
                            @else
                                Belum ada penilaian
                            @endif
                        </p>
                    </div>
                    <fieldset>
                        <legend class="sr-only">Penilaian (1–5)</legend>
                        <div class="flex gap-1">
                            @for ($i = 1; $i <= 5; $i++)
                                <label class="cursor-pointer">
                                    <input type="radio" name="rating" value="{{ $i }}" class="peer sr-only" required
                                           @checked((int) old('rating', $myFeedback?->rating) === $i)>
                                    <span class="flex size-9 items-center justify-center rounded-lg border border-slate-200 text-sm font-bold text-slate-600 transition peer-checked:border-gold-500 peer-checked:bg-gold-400 peer-checked:text-navy-950 peer-focus-visible:ring-2 peer-focus-visible:ring-navy-400">
                                        {{ $i }}★
                                    </span>
                                </label>
                            @endfor
                        </div>
                    </fieldset>
                    <label for="comment" class="sr-only">Komentar</label>
                    <textarea id="comment" name="comment" rows="3" maxlength="1000" class="ws-input"
                              placeholder="Tulis komentar (opsional)…">{{ old('comment', $myFeedback?->comment) }}</textarea>
                    <button type="submit" class="ws-btn ws-btn-primary w-full">{{ $myFeedback ? 'Perbarui Umpan Balik' : 'Kirim Umpan Balik' }}</button>
                </form>
            @endcan

            @if ($article->review_note && in_array($article->status, ['revisi', 'ditolak'], true))
                <div class="ws-card border-rose-200 bg-rose-50/60 p-5">
                    <h2 class="text-sm font-semibold text-rose-800">{{ $article->status === 'revisi' ? 'Catatan Revisi' : 'Alasan Penolakan' }}</h2>
                    <p class="mt-1 text-sm whitespace-pre-line text-rose-900">{{ $article->review_note }}</p>
                </div>
            @endif

            {{-- Keputusan verifikasi (Gbr 3.23) --}}
            @can('verify', $article)
                <form method="POST" action="{{ route('kms.kodifikasi.artikel.verifikasi', $article) }}" class="ws-card space-y-2 p-5">
                    @csrf
                    <label for="review_note" class="text-sm font-semibold text-slate-500">Keputusan Verifikasi</label>
                    <textarea id="review_note" name="review_note" rows="4" maxlength="2000" class="ws-input"
                              placeholder="Catatan untuk penulis (wajib jika meminta revisi atau menolak)…">{{ old('review_note') }}</textarea>
                    <button type="submit" name="decision" value="terbit" class="ws-btn ws-btn-primary w-full">Terbitkan</button>
                    <button type="submit" name="decision" value="revisi" class="ws-btn ws-btn-secondary w-full">Minta Revisi</button>
                    <button type="submit" name="decision" value="ditolak" class="ws-btn ws-btn-danger w-full">Tolak</button>
                </form>
            @endcan

            @if ($user->can('submit', $article) || $user->can('publish', $article) || $user->can('update', $article) || $user->can('delete', $article))
                <div class="ws-card space-y-2 p-5">
                    <h2 class="text-sm font-semibold text-slate-500">Tindakan</h2>
                    @can('publish', $article)
                        <form method="POST" action="{{ route('kms.kodifikasi.artikel.terbitkan', $article) }}">
                            @csrf
                            <button type="submit" class="ws-btn ws-btn-primary w-full">Terbitkan Langsung</button>
                        </form>
                    @endcan
                    @can('submit', $article)
                        <form method="POST" action="{{ route('kms.kodifikasi.artikel.ajukan', $article) }}">
                            @csrf
                            <button type="submit" class="ws-btn ws-btn-secondary w-full">Ajukan Verifikasi</button>
                        </form>
                    @endcan
                    @can('update', $article)
                        <a href="{{ route('kms.kodifikasi.artikel.edit', $article) }}" class="ws-btn ws-btn-secondary w-full">
                            <x-icon name="pencil" class="size-4" /> Ubah
                        </a>
                    @endcan
                    @can('delete', $article)
                        <form method="POST" action="{{ route('kms.kodifikasi.artikel.destroy', $article) }}"
                              onsubmit="return confirm(@js('Hapus artikel "'.$article->title.'"?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ws-btn ws-btn-danger w-full"><x-icon name="trash" class="size-4" /> Hapus</button>
                        </form>
                    @endcan
                </div>
            @endif

        </aside>
    </div>
@endsection
