<?php

namespace Database\Seeders;

use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

/**
 * Seluruh data contoh KMS (khusus pengembangan & demo). Jalankan pada database kosong:
 *   php artisan migrate:fresh --seed
 * Urutan penting: akun → kategori bersama → repositori Kodifikasi → tugas Personalisasi.
 * Ganti kata sandi akun uji sebelum dipakai di server sungguhan.
 */
class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    public function run(): void
    {
        $this->call([
            UserSeeder::class,
            CategorySeeder::class,
            KodifikasiSeeder::class,
            PersonalisasiSeeder::class,
        ]);
    }
}
