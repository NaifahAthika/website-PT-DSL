<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Console\Seeds\WithoutModelEvents;
use Illuminate\Database\Seeder;

class DatabaseSeeder extends Seeder
{
    use WithoutModelEvents;

    /**
     * Akun demo pegawai untuk mengakses portal KMS (khusus pengembangan).
     * Ganti kata sandi sebelum dipakai di server sungguhan.
     */
    public function run(): void
    {
        User::updateOrCreate(
            ['email' => 'admin@danatrans.test'],
            ['name' => 'Admin Danatrans', 'password' => 'password'],
        );
    }
}
