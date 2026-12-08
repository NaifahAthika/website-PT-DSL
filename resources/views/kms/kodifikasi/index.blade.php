@extends('layouts.internal')

@section('title', 'Portal KMS Kodifikasi')

@section('content')
    <x-placeholder-page
        title="Portal KMS Kodifikasi - Dalam Pengembangan"
        module="Portal Pengetahuan · Strategi Kodifikasi"
        icon="book"
        :features="['Arsip & Versi Dokumen', 'Kategori Pengetahuan', 'Artikel Pengetahuan', 'Glosarium']"
    >
        <div class="mt-10 flex flex-wrap justify-center gap-3">
            <a href="{{ route('kms.kodifikasi.beranda') }}" class="btn btn-gold">
                <x-icon name="home" class="size-4" /> Masuk ke Beranda
            </a>
            <a href="{{ route('kms.kodifikasi.artikel.index') }}" class="btn btn-outline">
                <x-icon name="book" class="size-4" /> Artikel Pengetahuan
            </a>
        </div>
        <p class="mt-3 max-w-md text-sm text-slate-500">
            Fitur yang sudah tersedia: Beranda, Artikel Pengetahuan, Kontribusi, Pencarian, Arsip &amp; Versi Dokumen, Glosarium,
            Umpan Balik, serta Kelola Kategori dan Laporan (Admin).
            Akses memerlukan akun yang terdaftar di database repositori.
        </p>
    </x-placeholder-page>
@endsection
