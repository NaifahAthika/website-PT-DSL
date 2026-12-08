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

    <div class="ws-card overflow-x-auto">
        @if ($categories->isEmpty())
            <x-kms.empty icon="list" title="Belum ada kategori" text="Tambahkan kategori pertama, misalnya Ekspor atau Impor." />
        @else
            <table class="ws-table">
                <thead>
                    <tr>
                        <th>Nama Kategori</th>
                        <th class="text-center">Artikel</th>
                        <th class="text-center">Dokumen</th>
                        <th class="text-right">Aksi</th>
                    </tr>
                </thead>
                <tbody>
                    @foreach ($categories as $root)
                        @foreach ([$root, ...$root->children] as $category)
                            @php $isChild = $category->parent_id !== null; @endphp
                            <tr>
                                <td>
                                    <span @class(['font-bold text-navy-950' => ! $isChild, 'pl-6 text-slate-700' => $isChild])>
                                        @if ($isChild)<span class="text-slate-400" aria-hidden="true">└ </span>@endif{{ $category->name }}
                                    </span>
                                    @if ($category->description)
                                        <p @class(['mt-0.5 text-xs text-slate-500', 'pl-10' => $isChild])>{{ $category->description }}</p>
                                    @endif
                                </td>
                                <td class="text-center tabular-nums">{{ $category->articles_count }}</td>
                                <td class="text-center tabular-nums">{{ $category->documents_count }}</td>
                                <td>
                                    <div class="flex justify-end gap-1">
                                        <a href="{{ route('kms.kodifikasi.kategori.edit', $category) }}" class="ws-btn ws-btn-ghost">
                                            <x-icon name="pencil" class="size-4" /> Ubah
                                        </a>
                                        <form method="POST" action="{{ route('kms.kodifikasi.kategori.destroy', $category) }}"
                                              onsubmit="return confirm(@js('Hapus kategori "'.$category->name.'"?'))">
                                            @csrf
                                            @method('DELETE')
                                            <button type="submit" class="ws-btn ws-btn-ghost text-red-700 hover:bg-red-50">
                                                <x-icon name="trash" class="size-4" /> Hapus
                                            </button>
                                        </form>
                                    </div>
                                </td>
                            </tr>
                        @endforeach
                    @endforeach
                </tbody>
            </table>
        @endif
    </div>
@endsection
