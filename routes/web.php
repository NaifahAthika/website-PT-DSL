<?php

use App\Http\Controllers\Auth\LoginController;
use App\Http\Controllers\CompanyProfileController;
use App\Http\Controllers\Kms\KodifikasiController;
use App\Http\Controllers\PortalController;
use Illuminate\Support\Facades\Route;

/*
|--------------------------------------------------------------------------
| 1. Company Profile (publik — customer & pegawai)
|--------------------------------------------------------------------------
*/
Route::get('/', [CompanyProfileController::class, 'index'])->name('home');

/*
|--------------------------------------------------------------------------
| Autentikasi pegawai
|--------------------------------------------------------------------------
*/
Route::middleware('guest')->group(function () {
    Route::get('/login', [LoginController::class, 'show'])->name('login');
    Route::post('/login', [LoginController::class, 'store'])->middleware('throttle:6,1')->name('login.store');
});

/*
|--------------------------------------------------------------------------
| Area internal (khusus pegawai yang sudah login)
|--------------------------------------------------------------------------
*/
Route::middleware('auth')->group(function () {
    Route::post('/logout', [LoginController::class, 'destroy'])->name('logout');

    // Pilih portal setelah login
    Route::get('/portal', [PortalController::class, 'index'])->name('portal');

    // 2. KMS Strategi Kodifikasi — prefix /kms-kodifikasi, nama kms.kodifikasi.*
    Route::prefix('kms-kodifikasi')->name('kms.kodifikasi')->group(function () {
        Route::get('/', [KodifikasiController::class, 'index']);
        // ->name('.sop.index'), '.artikel.*', '.glosarium.*' ditambahkan di tahap berikutnya
    });

    // 3. KMS Strategi Personalisasi — prefix /kms-personalisasi, nama kms.personalisasi.*
    //    (Penugasan Kerja, Kanban Progres, Diskusi Tugas) — rute lengkap di routes/kms-personalisasi.php
    Route::prefix('kms-personalisasi')->name('kms.personalisasi')->middleware('kms.deadline')
        ->group(base_path('routes/kms-personalisasi.php'));
});
