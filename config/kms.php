<?php

/*
|--------------------------------------------------------------------------
| KMS Strategi Personalisasi — data placeholder (sementara, tanpa database)
|--------------------------------------------------------------------------
|
| Selama database belum dibuat, modul Penugasan Kerja memakai "database
| placeholder" berupa satu berkas JSON (lihat App\Services\Kms\DemoStore).
| Struktur tabelnya meniru ERD skripsi (Tabel 3.9): users, categories,
| tasks, task_assignees, task_blocks, task_attachments, task_knowledge_links,
| task_comments, task_activities, notifications.
|
| Isi awal berkas JSON diambil dari 'seed' di bawah. Kata sandi ditulis
| polos HANYA di sini sebagai referensi akun uji; di berkas JSON disimpan
| dalam bentuk hash (bcrypt). Reset data: php artisan kms:reset-demo
|
| Setelah database siap, ganti AUTH_USER_DRIVER=eloquent di .env dan
| pindahkan seed ini ke migrasi + seeder.
|
*/

return [

    // Lokasi berkas JSON database placeholder (otomatis dibuat bila belum ada)
    'store_path' => env('KMS_DEMO_STORE', storage_path('app/kms-demo/store.json')),

    // Lampiran (berkas acuan & bukti pengerjaan) — NF-04
    'uploads' => [
        'disk' => 'local',            // storage/app/private (tidak dapat diakses publik)
        'directory' => 'kms-demo/lampiran',
        'mimes' => ['pdf', 'jpg', 'jpeg', 'png', 'docx', 'xlsx'],
        'max_kb' => 5120,             // 5 MB per berkas
    ],

    // Pengingat tenggat dibuat bila tenggat ≤ N hari lagi (F-13)
    'deadline_reminder_days' => 1,

    'seed' => [

        /*
        | Akun placeholder untuk login (email + kata sandi).
        | role: supervisor | pegawai
        */
        'users' => [
            ['id' => 1, 'name' => 'Budi Santoso', 'email' => 'budi@dsl.co.id', 'password' => 'supervisor123', 'role' => 'supervisor', 'position' => 'Supervisor Operasional', 'is_active' => true],
            ['id' => 2, 'name' => 'Rina Lestari', 'email' => 'rina@dsl.co.id', 'password' => 'pegawai123', 'role' => 'pegawai', 'position' => 'Staf Dokumen', 'is_active' => true],
            ['id' => 3, 'name' => 'Dimas Pratama', 'email' => 'dimas@dsl.co.id', 'password' => 'pegawai123', 'role' => 'pegawai', 'position' => 'Staf Operasional', 'is_active' => true],
            ['id' => 4, 'name' => 'Andi Saputra', 'email' => 'andi@dsl.co.id', 'password' => 'pegawai123', 'role' => 'pegawai', 'position' => 'Staf Customs', 'is_active' => true],
            ['id' => 5, 'name' => 'Sari Wulandari', 'email' => 'sari@dsl.co.id', 'password' => 'pegawai123', 'role' => 'pegawai', 'position' => 'Staf Administrasi', 'is_active' => false],
        ],

        'categories' => [
            ['id' => 1, 'name' => 'Ekspor'],
            ['id' => 2, 'name' => 'Impor'],
            ['id' => 3, 'name' => 'Customs Clearance'],
        ],

        /*
        | CONTOH artikel/SOP dari modul KMS Kodifikasi (Bagian 2, dikerjakan tim lain).
        | Dipakai hanya agar field "Panduan Kerja (SOP)" di form tugas bisa diuji.
        | Setelah modul Kodifikasi jadi, daftar ini diganti data repositori aslinya.
        */
        'sop_articles' => [
            ['id' => 1, 'code' => 'SOP-EXP-01', 'title' => 'Penyiapan Dokumen PEB'],
            ['id' => 2, 'code' => 'SOP-IMP-01', 'title' => 'Pengajuan PIB & Customs Clearance'],
            ['id' => 3, 'code' => 'SOP-DOC-02', 'title' => 'Penerbitan Bill of Lading (B/L)'],
            ['id' => 4, 'code' => 'SOP-EXP-03', 'title' => 'Booking Kapal & Stuffing Kontainer'],
            ['id' => 5, 'code' => 'SOP-TRK-01', 'title' => 'Penjadwalan Trucking Kontainer'],
        ],

        /*
        | Tugas contoh (dari mockup skripsi). Tenggat ditulis relatif terhadap
        | tanggal reset ('due' = jumlah hari dari hari ini) agar kalender &
        | pengingat tenggat selalu relevan saat demo.
        */
        'tasks' => [
            [
                'title' => 'Revisi Packing List CV Jati', 'category_id' => 1, 'priority' => 'tinggi', 'status' => 'in_progress', 'due' => 1,
                'assignees' => [2], 'sops' => [1],
                'instruction' => 'Sesuaikan jumlah koli dan berat bersih pada packing list CV Jati dengan invoice terbaru, lalu unggah versi revisinya.',
            ],
            [
                'title' => 'Cek dokumen PEB order #EXP-112', 'category_id' => 1, 'priority' => 'tinggi', 'status' => 'todo', 'due' => 2,
                'assignees' => [2], 'sops' => [1],
                'instruction' => 'Periksa kelengkapan dan kesesuaian data PEB order #EXP-112 sebelum diajukan.',
            ],
            [
                'title' => 'Booking kapal tujuan Busan', 'category_id' => 1, 'priority' => 'sedang', 'status' => 'todo', 'due' => 4,
                'assignees' => [3], 'sops' => [4],
                'instruction' => 'Lakukan booking space kapal tujuan Busan untuk 2x40HC, konfirmasi jadwal closing ke customer.',
            ],
            [
                'title' => 'Draft B/L konsolidasi LCL', 'category_id' => 1, 'priority' => 'tinggi', 'status' => 'under_review', 'due' => 0,
                'assignees' => [3], 'sops' => [3],
                'instruction' => 'Buat draft B/L untuk pengiriman konsolidasi LCL dan cocokkan dengan shipping instruction.',
            ],
            [
                'title' => 'Pengajuan PIB bahan baku tekstil', 'category_id' => 3, 'priority' => 'sedang', 'status' => 'completed', 'due' => -3,
                'assignees' => [4], 'sops' => [2],
                'instruction' => 'Ajukan PIB untuk bahan baku tekstil dan pantau hingga SPPB terbit.',
            ],
            [
                'title' => 'Trucking Tj. Emas', 'category_id' => 2, 'priority' => 'sedang', 'status' => 'todo', 'due' => 3,
                'assignees' => [3, 4], 'sops' => [5],
                'instruction' => 'Jadwalkan trucking kontainer impor dari Pelabuhan Tanjung Emas ke gudang customer.',
            ],
        ],
    ],
];
