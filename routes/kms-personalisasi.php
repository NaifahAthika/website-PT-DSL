<?php

/*
|--------------------------------------------------------------------------
| Rute KMS Strategi Personalisasi (Bagian 3) — prefix /kms-personalisasi
|--------------------------------------------------------------------------
| Dimuat dari routes/web.php di dalam grup middleware 'auth'.
| Nama rute berawalan "kms.personalisasi." (Beranda = "kms.personalisasi").
*/

use App\Http\Controllers\Kms\Personalisasi\BerandaController;
use App\Http\Controllers\Kms\Personalisasi\CatatanController;
use App\Http\Controllers\Kms\Personalisasi\DiskusiController;
use App\Http\Controllers\Kms\Personalisasi\KalenderController;
use App\Http\Controllers\Kms\Personalisasi\KanbanController;
use App\Http\Controllers\Kms\Personalisasi\LampiranController;
use App\Http\Controllers\Kms\Personalisasi\LaporanController;
use App\Http\Controllers\Kms\Personalisasi\NotifikasiController;
use App\Http\Controllers\Kms\Personalisasi\PegawaiController;
use App\Http\Controllers\Kms\Personalisasi\TugasController;
use Illuminate\Support\Facades\Route;

Route::get('/', BerandaController::class);

Route::name('.')->whereNumber(['task', 'attachment', 'notification', 'user'])->group(function () {
    // Tampilan tugas (F-06, F-07, F-15)
    Route::get('/tugas-saya', [TugasController::class, 'index'])->name('tugas.index');
    Route::get('/papan', [KanbanController::class, 'index'])->name('papan');
    Route::get('/kalender', KalenderController::class)->name('kalender');

    // Kelola tugas — khusus Supervisor (F-03, F-04, F-05)
    Route::middleware('role:supervisor')->group(function () {
        Route::get('/tugas/baru', [TugasController::class, 'create'])->name('tugas.create');
        Route::post('/tugas', [TugasController::class, 'store'])->name('tugas.store');
        Route::get('/tugas/{task}/ubah', [TugasController::class, 'edit'])->name('tugas.edit');
        Route::put('/tugas/{task}', [TugasController::class, 'update'])->name('tugas.update');
        Route::delete('/tugas/{task}', [TugasController::class, 'destroy'])->name('tugas.destroy');
    });

    // Detail tugas & kolaborasi
    Route::get('/tugas/{task}', [TugasController::class, 'show'])->name('tugas.show');
    Route::patch('/tugas/{task}/status', [KanbanController::class, 'updateStatus'])->name('tugas.status');      // F-08, F-11
    Route::put('/tugas/{task}/catatan', [CatatanController::class, 'update'])->name('tugas.catatan');           // F-09
    Route::post('/tugas/{task}/komentar', [DiskusiController::class, 'store'])->name('tugas.komentar');         // F-12
    Route::post('/tugas/{task}/lampiran', [LampiranController::class, 'store'])->name('lampiran.store');        // F-10
    Route::get('/lampiran/{attachment}', [LampiranController::class, 'download'])->name('lampiran.download');
    Route::delete('/lampiran/{attachment}', [LampiranController::class, 'destroy'])->name('lampiran.destroy');

    // Notifikasi (F-13)
    Route::get('/notifikasi', [NotifikasiController::class, 'index'])->name('notifikasi.index');
    Route::get('/notifikasi/{notification}', [NotifikasiController::class, 'open'])->name('notifikasi.open');
    Route::post('/notifikasi/baca-semua', [NotifikasiController::class, 'readAll'])->name('notifikasi.read-all');

    Route::middleware('role:supervisor')->group(function () {
        // Data Pegawai (F-02)
        Route::get('/pegawai', [PegawaiController::class, 'index'])->name('pegawai.index');
        Route::get('/pegawai/baru', [PegawaiController::class, 'create'])->name('pegawai.create');
        Route::post('/pegawai', [PegawaiController::class, 'store'])->name('pegawai.store');
        Route::get('/pegawai/{user}/ubah', [PegawaiController::class, 'edit'])->name('pegawai.edit');
        Route::put('/pegawai/{user}', [PegawaiController::class, 'update'])->name('pegawai.update');
        Route::patch('/pegawai/{user}/status', [PegawaiController::class, 'toggle'])->name('pegawai.toggle');

        // Laporan rekapitulasi (F-16)
        Route::get('/laporan', [LaporanController::class, 'index'])->name('laporan');
        Route::get('/laporan/excel', [LaporanController::class, 'excel'])->name('laporan.excel');
        Route::get('/laporan/pdf', [LaporanController::class, 'pdf'])->name('laporan.pdf');
    });
});
