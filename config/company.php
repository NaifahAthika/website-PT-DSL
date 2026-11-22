<?php

/*
|--------------------------------------------------------------------------
| Konten Company Profile PT. Danatrans Service Logistics
|--------------------------------------------------------------------------
|
| Seluruh konten statis halaman Company Profile dipusatkan di sini agar
| mudah diperbarui tanpa menyentuh view. Ke depannya, data ini dapat
| dipindahkan ke database (mis. dikelola admin melalui modul KMS).
|
*/

return [

    'name' => 'PT. Danatrans Service Logistics',
    'short_name' => 'Danatrans',
    'tagline' => 'Moving Cargo. Connecting Business.',
    'subheadline' => 'Jasa Pengurusan Transportasi (PPJK) & International Freight Forwarding berbasis di Semarang, Indonesia.',

    'address' => 'Semarang Indah C-14 No.10, Tawangmas, Semarang Barat, Kota Semarang, Jawa Tengah - Indonesia',
    'fields' => ['PPJK', 'Export', 'Import', 'Trucking', 'Freight Forwarding'],

    'overview' => [
        'Bergerak di bidang jasa pengurusan kepabeanan (PPJK), transportasi, dan freight forwarding yang berorientasi pada kegiatan ekspor-impor di Kota Semarang.',
        'Mengintegrasikan koordinasi dokumen, cargo, trucking, dan komunikasi lintas pihak dengan mengedepankan ketepatan proses, komunikasi yang jelas, dan pelayanan yang aman.',
    ],

    'highlights' => [
        ['icon' => 'document', 'label' => 'Koordinasi Dokumen'],
        ['icon' => 'cube', 'label' => 'Penanganan Cargo'],
        ['icon' => 'truck', 'label' => 'Trucking'],
        ['icon' => 'chat', 'label' => 'Komunikasi Lintas Pihak'],
    ],

    'vision' => 'Menjadi mitra logistik yang profesional, responsif, dan terpercaya dalam mendukung perdagangan nasional dan internasional.',

    'missions' => [
        ['title' => 'Pelayanan', 'desc' => 'Memberikan layanan yang cepat dan komunikatif pada setiap tahap pengiriman.'],
        ['title' => 'Integritas', 'desc' => 'Menjalankan proses secara transparan, tertib, dan sesuai ketentuan.'],
        ['title' => 'Kolaborasi', 'desc' => 'Membangun koordinasi efektif dengan customer, carrier, pelabuhan, dan trucking.'],
        ['title' => 'Pertumbuhan', 'desc' => 'Mengembangkan kompetensi SDM dan memperluas jaringan kemitraan.'],
    ],

    'values' => [
        ['icon' => 'bolt', 'title' => 'Responsif', 'desc' => 'Tanggap terhadap kebutuhan dan pertanyaan pelanggan.'],
        ['icon' => 'link', 'title' => 'Terintegrasi', 'desc' => 'Dokumen, cargo, dan trucking dikoordinasikan dalam satu alur.'],
        ['icon' => 'chart', 'title' => 'Terukur', 'desc' => 'Setiap tahapan proses jelas, terpantau, dan dapat dilaporkan.'],
        ['icon' => 'adjust', 'title' => 'Fleksibel', 'desc' => 'Solusi menyesuaikan karakter cargo dan jadwal pelanggan.'],
    ],

    // Sorotan bidang usaha di bagian bawah hero
    'hero_highlights' => [
        ['title' => 'PPJK', 'label' => 'Pengurusan Kepabeanan'],
        ['title' => 'Ekspor', 'label' => 'Export Handling'],
        ['title' => 'Impor', 'label' => 'Import Handling'],
        ['title' => 'Trucking', 'label' => 'Kontainer & Cargo'],
    ],

    // Foto: public/images (sumber Unsplash, lisensi bebas pakai)
    'images' => [
        'hero' => 'images/hero-port.jpg',
        'about' => 'images/about-partnership.jpg',
        'login' => 'images/login-containers.jpg',
    ],

    'services' => [
        [
            'icon' => 'globe', 'image' => 'images/freight-forwarding.jpg',
            'title' => 'Freight Forwarding',
            'desc' => 'Koordinasi pengiriman internasional, carrier, shipment, dan dokumen.',
            'points' => ['Koordinasi carrier & pelayaran', 'Pengaturan jadwal shipment', 'Pengelolaan dokumen pengiriman'],
        ],
        [
            'icon' => 'arrow-up-right', 'image' => 'images/export.jpg',
            'title' => 'Export Handling',
            'desc' => 'Pengurusan proses ekspor, booking, dokumen, dan koordinasi pelabuhan.',
            'points' => ['Booking space kapal', 'Penyiapan dokumen ekspor', 'Koordinasi pelabuhan & stuffing'],
        ],
        [
            'icon' => 'arrow-down-left', 'image' => 'images/import.jpg',
            'title' => 'Import Handling',
            'desc' => 'Pengurusan proses impor, dokumen, clearance, dan delivery.',
            'points' => ['Pemeriksaan dokumen impor', 'Customs clearance', 'Pengantaran ke lokasi customer'],
        ],
        [
            'icon' => 'truck', 'image' => 'images/trucking.jpg',
            'title' => 'Trucking',
            'desc' => 'Pengangkutan kontainer/cargo dari dan menuju pelabuhan atau lokasi customer.',
            'points' => ['Angkutan kontainer & cargo', 'Rute pelabuhan ⇄ gudang customer', 'Penjadwalan armada'],
        ],
        [
            'icon' => 'document', 'image' => 'images/documentation.jpg',
            'title' => 'Documentation',
            'desc' => 'Pemeriksaan dan koordinasi dokumen perdagangan serta pengiriman.',
            'points' => ['Pemeriksaan kelengkapan dokumen', 'Koordinasi dokumen perdagangan', 'Arsip dokumen per shipment'],
        ],
        [
            'icon' => 'headset', 'image' => 'images/customer-service.jpg',
            'title' => 'Customer Service',
            'desc' => 'Komunikasi status shipment dan koordinasi kebutuhan pelanggan.',
            'points' => ['Update status shipment', 'Respon cepat pertanyaan pelanggan', 'Koordinasi kebutuhan khusus'],
        ],
    ],

    'flows' => [
        'ekspor' => [
            'label' => 'Alur Layanan Ekspor',
            'steps' => [
                ['title' => 'Customer Inquiry', 'desc' => 'Pelanggan menyampaikan kebutuhan pengiriman & detail cargo.'],
                ['title' => 'Quotation & Booking', 'desc' => 'Penawaran harga, konfirmasi, dan booking space ke carrier.'],
                ['title' => 'Dokumen & Cargo Ready', 'desc' => 'Persiapan dokumen ekspor dan kesiapan barang.'],
                ['title' => 'Trucking / Stuffing', 'desc' => 'Pengangkutan dan pemuatan cargo ke dalam kontainer.'],
                ['title' => 'Port / Customs Process', 'desc' => 'Pengurusan kepabeanan dan proses di pelabuhan.'],
                ['title' => 'Loading & Departure', 'desc' => 'Kontainer dimuat ke kapal dan berangkat ke tujuan.'],
            ],
        ],
        'impor' => [
            'label' => 'Alur Layanan Impor',
            'steps' => [
                ['title' => 'Pre-alert / Arrival Info', 'desc' => 'Informasi awal & jadwal kedatangan shipment.'],
                ['title' => 'Dokumen Impor', 'desc' => 'Pengumpulan dan pemeriksaan dokumen impor.'],
                ['title' => 'Clearance / Customs', 'desc' => 'Pengurusan pemberitahuan pabean dan clearance.'],
                ['title' => 'Release Cargo', 'desc' => 'Cargo dirilis dari pelabuhan setelah proses selesai.'],
                ['title' => 'Trucking / Delivery', 'desc' => 'Pengantaran cargo ke lokasi pelanggan.'],
                ['title' => 'Proof of Delivery', 'desc' => 'Bukti serah terima sebagai penutup proses.'],
            ],
        ],
    ],

    /*
    | Struktur organisasi (sumber: data perusahaan).
    | 'manager' => null berarti posisi Manager saat ini kosong → tidak ditampilkan di bagan.
    | Setiap anggota punya 'role' (Anggota / Operasional) agar perannya terbaca jelas.
    */
    'organization' => [
        'director' => ['role' => 'Direktur', 'name' => 'Slamet Rusman'],
        'manager' => null,
        'divisions' => [
            [
                'name' => 'Konsultasi & System',
                'icon' => 'cpu',
                'head' => 'Khodim',
                'members' => [],
                'duty' => 'Memberikan konsultasi kepabeanan serta mengelola sistem informasi dan data internal.',
            ],
            [
                'name' => 'Ekspor',
                'icon' => 'arrow-up-right',
                'head' => 'Musriyatul Khomsiyati',
                'members' => [
                    ['name' => 'Nurmanto', 'role' => 'Anggota / Operasional'],
                    ['name' => 'Suhono', 'role' => 'Anggota / Operasional'],
                    ['name' => 'Agung', 'role' => 'Anggota / Operasional'],
                ],
                'duty' => 'Mengelola booking, dokumen ekspor, stuffing, hingga koordinasi pelabuhan dan keberangkatan kapal.',
            ],
            [
                'name' => 'Impor',
                'icon' => 'arrow-down-left',
                'head' => 'Yudi Harto',
                'members' => [
                    ['name' => 'Nur Wandani', 'role' => 'Anggota / Operasional'],
                ],
                'duty' => 'Menangani dokumen impor, proses clearance kepabeanan, dan rilis cargo dari pelabuhan.',
            ],
            [
                'name' => 'Keuangan',
                'icon' => 'wallet',
                'head' => 'Nabila',
                'members' => [
                    ['name' => 'Peni', 'role' => 'Anggota'],
                    ['name' => 'Suwarto', 'role' => 'Operasional'],
                ],
                'duty' => 'Mengelola penagihan, pembayaran biaya operasional, dan pencatatan keuangan per shipment.',
            ],
            [
                'name' => 'Truck',
                'icon' => 'truck',
                'head' => 'Danang Agil',
                'members' => [
                    ['name' => 'Putri', 'role' => 'Anggota'],
                ],
                'duty' => 'Menjadwalkan armada dan memantau pengangkutan kontainer dari/ke pelabuhan dan lokasi customer.',
            ],
        ],
    ],

];
