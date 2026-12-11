<?php

namespace Database\Seeders;

use App\Models\User;
use Illuminate\Database\Seeder;

/**
 * Akun uji bersama kedua modul KMS. Kata sandi ditulis polos HANYA di sini sebagai
 * referensi (juga ditampilkan di halaman login bila bukan production); di database
 * tersimpan dalam bentuk hash. Urutan menentukan id: Budi 1, Rina 2, Dimas 3, Andi 4, Sari 5, Admin KM 6.
 */
class UserSeeder extends Seeder
{
    public const ACCOUNTS = [
        ['name' => 'Budi Santoso', 'email' => 'budi@dsl.co.id', 'password' => 'supervisor123', 'role' => User::ROLE_SUPERVISOR, 'position' => 'Supervisor Operasional', 'is_active' => true],
        ['name' => 'Rina Lestari', 'email' => 'rina@dsl.co.id', 'password' => 'pegawai123', 'role' => User::ROLE_PEGAWAI, 'position' => 'Staf Dokumen', 'is_active' => true],
        ['name' => 'Dimas Pratama', 'email' => 'dimas@dsl.co.id', 'password' => 'pegawai123', 'role' => User::ROLE_PEGAWAI, 'position' => 'Staf Operasional', 'is_active' => true],
        ['name' => 'Andi Saputra', 'email' => 'andi@dsl.co.id', 'password' => 'pegawai123', 'role' => User::ROLE_PEGAWAI, 'position' => 'Staf Customs', 'is_active' => true],
        ['name' => 'Sari Wulandari', 'email' => 'sari@dsl.co.id', 'password' => 'pegawai123', 'role' => User::ROLE_PEGAWAI, 'position' => 'Staf Administrasi', 'is_active' => false],
        ['name' => 'Admin KM', 'email' => 'km.uji@dsl.co.id', 'password' => 'ujikodifikasi123', 'role' => User::ROLE_ADMIN, 'position' => 'Knowledge Manager', 'is_active' => true],
    ];

    public function run(): void
    {
        foreach (self::ACCOUNTS as $account) {
            User::updateOrCreate(['email' => $account['email']], $account + ['email_verified_at' => now()->subDays(30)]);
        }
    }
}
