<?php

/*
|--------------------------------------------------------------------------
| KMS Strategi Kodifikasi — pengaturan repositori dokumen
|--------------------------------------------------------------------------
|
| Nilai di bawah adalah ASUMSI KERJA yang masih menunggu konfirmasi perusahaan
| (NF-05 "batas ukuran ditetapkan bersama perusahaan", B-09, B-13).
| Ubah di sini atau lewat .env tanpa menyentuh kode.
|
*/

return [

    // Unggahan dokumen (F-04, F-05, NF-02, NF-05). Disk 'local' = storage/app/private (tidak publik).
    'uploads' => [
        'disk' => 'local',
        'directory' => 'kodifikasi/dokumen',
        'mimes' => ['pdf', 'docx', 'xlsx', 'jpg', 'jpeg', 'png'],
        'max_kb' => (int) env('KODIFIKASI_UPLOAD_MAX_KB', 10240), // 10 MB (mockup Gbr 3.19)
    ],

    // Format yang boleh ditampilkan langsung di peramban (B-08); lainnya hanya diunduh.
    'preview_mimes' => ['application/pdf', 'image/jpeg', 'image/png'],

    // Jenis dokumen (B-13, dari mockup Arsip Dokumen — menunggu konfirmasi perusahaan)
    'doc_types' => ['SOP', 'Formulir', 'Regulasi', 'Panduan'],

    // Jenis pengetahuan artikel (draft Tabel 3.4 & 3.5 — menunggu konfirmasi perusahaan)
    'article_types' => ['SOP', 'Panduan Kerja', 'Troubleshooting', 'FAQ'],

];
