<?php

/*
|--------------------------------------------------------------------------
| Rute KMS Strategi Kodifikasi (Bagian 2) — prefix /kms-kodifikasi
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php di dalam grup middleware 'auth'.
| Nama rute berawalan "kms.kodifikasi." (halaman depan = "kms.kodifikasi").
|
| ResolveRepositoryUser memetakan akun login ke tabel users MySQL lewat email
| (selama login masih memakai akun placeholder JSON). Halaman depan (/kms-kodifikasi)
| hanya mengarahkan ke Beranda; pemeriksaan akun repositori terjadi di Beranda.
*/

use App\Http\Controllers\Kms\Kodifikasi\ArtikelController;
use App\Http\Controllers\Kms\Kodifikasi\BerandaController;
use App\Http\Controllers\Kms\Kodifikasi\DokumenController;
use App\Http\Controllers\Kms\Kodifikasi\GlosariumController;
use App\Http\Controllers\Kms\Kodifikasi\KategoriController;
use App\Http\Controllers\Kms\Kodifikasi\KontribusiController;
use App\Http\Controllers\Kms\Kodifikasi\LaporanController;
use App\Http\Controllers\Kms\Kodifikasi\PanduanController;
use App\Http\Controllers\Kms\Kodifikasi\PencarianController;
use App\Http\Controllers\Kms\Kodifikasi\StatusArtikelController;
use App\Http\Controllers\Kms\Kodifikasi\UmpanBalikController;
use App\Http\Controllers\Kms\Kodifikasi\VersiDokumenController;
use App\Http\Controllers\Kms\KodifikasiController;
use App\Http\Middleware\ResolveRepositoryUser;
use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\Glossary;
use App\Models\KnowledgeArticle;
use Illuminate\Support\Facades\Route;

Route::get('/', [KodifikasiController::class, 'index']);

Route::name('.')->middleware(ResolveRepositoryUser::class)->whereNumber(['category', 'document', 'version', 'article', 'glossary'])->group(function () {
    // Beranda / Dashboard (F-13) — isi disesuaikan peran
    Route::get('/beranda', BerandaController::class)->name('beranda');

    // Laporan rekapitulasi (F-14) — khusus Admin
    Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan.index')->can('viewAny', ActivityLog::class);
    Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel')->can('viewAny', ActivityLog::class);
    Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf')->can('viewAny', ActivityLog::class);

    // Kelola Kategori (F-03) — khusus Admin
    Route::get('/kategori', [KategoriController::class, 'index'])->name('kategori.index')->can('viewAny', Category::class);
    Route::get('/kategori/baru', [KategoriController::class, 'create'])->name('kategori.create')->can('create', Category::class);
    Route::post('/kategori', [KategoriController::class, 'store'])->name('kategori.store')->can('create', Category::class);
    Route::get('/kategori/{category}/ubah', [KategoriController::class, 'edit'])->name('kategori.edit')->can('update', 'category');
    Route::put('/kategori/{category}', [KategoriController::class, 'update'])->name('kategori.update')->can('update', 'category');
    Route::delete('/kategori/{category}', [KategoriController::class, 'destroy'])->name('kategori.destroy')->can('delete', 'category');

    // Arsip Dokumen (F-04) — lihat: semua pengguna aktif; kelola: Admin
    Route::get('/dokumen', [DokumenController::class, 'index'])->name('dokumen.index')->can('viewAny', Document::class);
    Route::get('/dokumen/baru', [DokumenController::class, 'create'])->name('dokumen.create')->can('create', Document::class);
    Route::post('/dokumen', [DokumenController::class, 'store'])->name('dokumen.store')->can('create', Document::class);
    Route::get('/dokumen/{document}', [DokumenController::class, 'show'])->name('dokumen.show')->can('view', 'document');
    Route::get('/dokumen/{document}/ubah', [DokumenController::class, 'edit'])->name('dokumen.edit')->can('update', 'document');
    Route::put('/dokumen/{document}', [DokumenController::class, 'update'])->name('dokumen.update')->can('update', 'document');
    Route::delete('/dokumen/{document}', [DokumenController::class, 'destroy'])->name('dokumen.destroy')->can('delete', 'document');

    // Versi Dokumen (F-05)
    Route::get('/dokumen/{document}/versi/baru', [VersiDokumenController::class, 'create'])->name('dokumen.versi.create')->can('update', 'document');
    Route::post('/dokumen/{document}/versi', [VersiDokumenController::class, 'store'])->name('dokumen.versi.store')->can('update', 'document');

    // {version} harus milik {document} (scoped binding) — mencegah unduh versi dokumen lain
    Route::scopeBindings()->group(function () {
        Route::get('/dokumen/{document}/versi/{version}/unduh', [VersiDokumenController::class, 'download'])->name('dokumen.versi.unduh')->can('view', 'document');
        Route::get('/dokumen/{document}/versi/{version}/pratinjau', [VersiDokumenController::class, 'preview'])->name('dokumen.versi.pratinjau')->can('view', 'document');
    });

    // Artikel Pengetahuan (F-06) — baca: Terbit untuk semua; kelola & verifikasi: Admin
    Route::get('/artikel', [ArtikelController::class, 'index'])->name('artikel.index')->can('viewAny', KnowledgeArticle::class);
    Route::get('/artikel/baru', [ArtikelController::class, 'create'])->name('artikel.create')->can('create', KnowledgeArticle::class);
    Route::post('/artikel', [ArtikelController::class, 'store'])->name('artikel.store')->can('create', KnowledgeArticle::class);
    Route::get('/artikel/{article}', [ArtikelController::class, 'show'])->name('artikel.show')->can('view', 'article');
    Route::get('/artikel/{article}/ubah', [ArtikelController::class, 'edit'])->name('artikel.edit')->can('update', 'article');
    Route::put('/artikel/{article}', [ArtikelController::class, 'update'])->name('artikel.update')->can('update', 'article');
    Route::delete('/artikel/{article}', [ArtikelController::class, 'destroy'])->name('artikel.destroy')->can('delete', 'article');

    // Alur status & verifikasi (F-07, F-08)
    Route::post('/artikel/{article}/ajukan', [StatusArtikelController::class, 'submit'])->name('artikel.ajukan')->can('submit', 'article');
    Route::post('/artikel/{article}/terbitkan', [StatusArtikelController::class, 'publish'])->name('artikel.terbitkan')->can('publish', 'article');
    Route::post('/artikel/{article}/verifikasi', [StatusArtikelController::class, 'verify'])->name('artikel.verifikasi')->can('verify', 'article');

    // Umpan balik artikel Terbit (F-11)
    Route::post('/artikel/{article}/umpan-balik', [UmpanBalikController::class, 'store'])->name('artikel.umpan-balik')->can('feedback', 'article');

    // Kontribusi Saya (F-07) — artikel milik pengguna yang login
    Route::get('/kontribusi', [KontribusiController::class, 'index'])->name('kontribusi.index');

    // Pencarian Pengetahuan (F-09) — artikel Terbit, dokumen, glosarium
    Route::get('/pencarian', PencarianController::class)->name('pencarian');

    // Penyedia panduan untuk penautan ke penugasan (sisi Kodifikasi F-12) — JSON, hanya artikel Terbit & dokumen
    Route::get('/panduan', PanduanController::class)->name('panduan');

    // Glosarium (F-10) — baca: semua; kelola: Admin
    Route::get('/glosarium', [GlosariumController::class, 'index'])->name('glosarium.index')->can('viewAny', Glossary::class);
    Route::get('/glosarium/baru', [GlosariumController::class, 'create'])->name('glosarium.create')->can('create', Glossary::class);
    Route::post('/glosarium', [GlosariumController::class, 'store'])->name('glosarium.store')->can('create', Glossary::class);
    Route::get('/glosarium/{glossary}/ubah', [GlosariumController::class, 'edit'])->name('glosarium.edit')->can('update', 'glossary');
    Route::put('/glosarium/{glossary}', [GlosariumController::class, 'update'])->name('glosarium.update')->can('update', 'glossary');
    Route::delete('/glosarium/{glossary}', [GlosariumController::class, 'destroy'])->name('glosarium.destroy')->can('delete', 'glossary');
});
