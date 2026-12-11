@extends('layouts.repository')

@section('title', 'Kelola Kategori')

@section('content')
    <x-kms.page-header title="Kelola Kategori" eyebrow="Administrasi" description="Kategori pengetahuan bertingkat (maksimal dua tingkat) untuk dokumen dan artikel.">
        <x-slot:actions>
            <a href="{{ route('kms.kodifikasi.kategori.create') }}" class="ws-btn ws-btn-primary">
                <x-icon name="plus" class="size-4" /> Tambah Kategori
            </a>
        </x-slot:actions>
    </x-kms.page-header>

    <div class="ws-card divide-y divide-slate-100 overflow-hidden">
        @forelse ($categories as $root)
            @foreach ([$root, ...$root->children] as $category)
                @php $isChild = $category->parent_id !== null; @endphp
                <div @class(['flex items-start gap-3 py-3 pr-4 sm:pr-5', 'pl-4 sm:pl-5' => ! $isChild, 'bg-slate-50/50 pl-9 sm:pl-11' => $isChild])>
                    <div class="min-w-0 flex-1">
                        <p @class(['break-words', 'font-bold text-navy-950' => ! $isChild, 'font-medium text-slate-800' => $isChild])>
                            @if ($isChild)<span class="text-slate-400" aria-hidden="true">└ </span>@endif{{ $category->name }}
                        </p>
                        @if ($category->description)
                            <p class="mt-0.5 text-xs text-slate-500">{{ $category->description }}</p>
                        @endif
                        <p class="mt-1 text-xs text-slate-500 tabular-nums">{{ $category->articles_count }} artikel · {{ $category->documents_count }} dokumen</p>
                    </div>
                    <div class="flex shrink-0 gap-1">
                        <a href="{{ route('kms.kodifikasi.kategori.edit', $category) }}" class="ws-btn ws-btn-ghost" title="Ubah {{ $category->name }}">
                            <x-icon name="pencil" class="size-4" /><span class="hidden sm:inline">Ubah</span>
                        </a>
                        <form method="POST" action="{{ route('kms.kodifikasi.kategori.destroy', $category) }}"
                              onsubmit="return confirm(@js('Hapus kategori "'.$category->name.'"?'))">
                            @csrf
                            @method('DELETE')
                            <button type="submit" class="ws-btn ws-btn-ghost text-red-700 hover:bg-red-50" title="Hapus {{ $category->name }}">
                                <x-icon name="trash" class="size-4" /><span class="hidden sm:inline">Hapus</span>
                            </button>
                        </form>
                    </div>
                </div>
            @endforeach
        @empty
            <x-kms.empty icon="list" title="Belum ada kategori" text="Tambahkan kategori pertama, misalnya Ekspor atau Impor." />
        @endforelse
    </div>
@endsection
