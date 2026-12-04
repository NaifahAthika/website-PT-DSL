<?php

use App\Services\Kms\DemoStore;
use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Kembalikan database placeholder KMS Personalisasi ke data awal (config/kms.php)
Artisan::command('kms:reset-demo', function (DemoStore $store) {
    $store->reset();
    $this->info('Data placeholder KMS direset: '.$store->path());
    $this->table(['Nama', 'Email', 'Kata sandi', 'Peran', 'Status'], collect(config('kms.seed.users'))->map(fn ($u) => [
        $u['name'], $u['email'], $u['password'], ucfirst($u['role']), $u['is_active'] ? 'Aktif' : 'Nonaktif',
    ]));
})->purpose('Reset data placeholder KMS Personalisasi (akun, tugas, notifikasi)');
