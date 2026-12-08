@extends('layouts.repository')

@section('title', 'Kontribusi Saya')

@section('content')
    <x-kms.page-header title="Kontribusi Saya" eyebrow="Repositori Pengetahuan"
                       description="Artikel yang Anda tulis beserta status verifikasinya.">
        <x-slot:actions>
            <a href="{{ route('kms.kodifikasi.artikel.create') }}" class="ws-btn ws-btn-primary">
                <x-icon name="plus" class="size-4" /> Tulis Artikel
            </a>
        </x-slot:actions>
    </x-kms.page-header>

    <form method="GET" action="{{ route('kms.kodifikasi.kontribusi.index') }}" class="mb-4 flex flex-col gap-2 sm:flex-row" role="search">
        <label for="q" class="sr-only">Cari artikel</label>
        <input id="q" name="q" type="search" value="{{ $filters['q'] ?? '' }}" placeholder="Cari artikel…" class="ws-input sm:flex-1">

        <label for="status" class="sr-only">Status</label>
        <select id="status" name="status" class="ws-input sm:w-52">
            <option value="">Semua status</option>
            @foreach (\App\Models\KnowledgeArticle::STATUS_LABELS as $value => $label)
                <option value="{{ $value }}" @selected(($filters['status'] ?? null) === $value)>{{ $label }}</option>
            @endforeach
        </select>

        <button type="submit" class="ws-btn ws-btn-secondary"><x-icon name="search" class="size-4" /> Cari</button>
    </form>

    <div class="ws-card overflow-x-auto">
        @if ($articles->isEmpty())
            <x-kms.empty icon="pencil" title="Belum ada kontribusi"
                         :text="$filters ? 'Tidak ada artikel yang cocok dengan pencarian atau filter.' : 'Bagikan pengalaman Anda menyelesaikan pekerjaan atau kendala dengan menulis artikel pertama.'" />
        @else
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Judul Artikel</th>
                        <th>Jenis</th>
                        <th>Status</th>
                        <th>Diperbarui</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($articles as $article)
                        <tr>
                            <td>
                                <a href="{{ route('kms.kodifikasi.artikel.show', $article) }}" class="font-semibold text-navy-950 hover:underline">{{ $article->title }}</a>
                                @if ($article->review_note && in_array($article->status, ['revisi', 'ditolak'], true))
                                    <p class="mt-0.5 text-xs text-rose-700">
                                        {{ $article->status === 'revisi' ? 'Catatan' : 'Alasan' }}: {{ \Illuminate\Support\Str::limit($article->review_note, 120) }}
                                    </p>
                                @endif
                            </td>
                            <td>{{ $article->type }}</td>
                            <td>@include('kms.kodifikasi.artikel._status-badge')</td>
                            <td class="whitespace-nowrap">{{ $article->updated_at->translatedFormat('d M Y') }}</td>
                        </tr>
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>

    <div class="mt-4">{{ $articles->links() }}</div>
@endsection
