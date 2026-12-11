<?php

/*
|--------------------------------------------------------------------------
| KMS Strategi Personalisasi — pengaturan modul Penugasan Kerja
|--------------------------------------------------------------------------
|
| Data tugas tersimpan di MySQL (migrasi 2026_12_11_100000_create_task_tables).
| Akun & data contoh dibuat oleh database/seeders (UserSeeder, PersonalisasiSeeder);
| reset data: php artisan migrate:fresh --seed
|
*/

return [

    // Lampiran (berkas acuan & bukti pengerjaan) — NF-04
    'uploads' => [
        'disk' => 'local',            // storage/app/private (tidak dapat diakses publik)
        'directory' => 'kms-demo/lampiran',
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx'],
        'max_kb' => 5120,             // 5 MB per berkas
    ],

    // Pengingat tenggat dibuat bila tenggat ≤ N hari lagi (F-13)
    'deadline_reminder_days' => 1,

];
