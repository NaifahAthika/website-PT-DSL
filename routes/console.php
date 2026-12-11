<?php

use Illuminate\Foundation\Inspiring;
use Illuminate\Support\Facades\Artisan;

Artisan::command('inspire', function () {
    $this->comment(Inspiring::quote());
})->purpose('Display an inspiring quote');

// Data contoh KMS (akun, repositori, tugas) dibuat oleh database/seeders: php artisan migrate:fresh --seed
