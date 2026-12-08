<?php

namespace App\Http\Controllers\Kms;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;

/**
 * Pintu masuk Modul KMS Strategi Kodifikasi (rute `kms.kodifikasi`, /kms-kodifikasi).
 *
 * Kartu "Portal Pengetahuan" di halaman pilih portal (dan tautan lain ke rute ini) langsung
 * diarahkan ke Beranda repositori. Beranda berada di balik ResolveRepositoryUser, jadi isi
 * dashboard otomatis sesuai peran (Admin vs Pegawai/Supervisor) dan akun yang belum terdaftar
 * di database repositori ditolak di sana. View lama `kms.kodifikasi.index` tidak lagi dilalui.
 */
class KodifikasiController extends Controller
{
    public function index(): RedirectResponse
    {
        return to_route('kms.kodifikasi.beranda');
    }
}
