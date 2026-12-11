# CLAUDE.md — Website Terintegrasi PT. Danatrans Service Logistics

Website company profile + Knowledge Management System (KMS) untuk PT. Danatrans Service Logistics
(PPJK & International Freight Forwarding, Semarang). Proyek skripsi; bahasa UI: **Bahasa Indonesia**.

## Tiga bagian sistem

| # | Bagian | Rute | Status |
|---|--------|------|--------|
| 1 | Company Profile (landing publik) | `/` (`home`) | ✅ Selesai |
| – | Login pegawai | `/login` (`login`), `POST /logout` (`logout`) | ✅ Auth sesi Laravel, tabel `users` (MySQL) |
| – | Pilih portal (setelah login) | `/portal` (`portal`) | ✅ Selesai |
| 2 | KMS Strategi Kodifikasi — Repositori Dokumen, Artikel Pengetahuan, Glosarium | `/kms-kodifikasi` (`kms.kodifikasi.*`) | ✅ Dibangun (MySQL) |
| 3 | KMS Strategi Personalisasi — Penugasan Kerja, Kanban Progres, Diskusi Tugas | `/kms-personalisasi` (`kms.personalisasi.*`) | ✅ Dibangun (MySQL) |

**Aturan akses:** website publik (`/`) untuk siapa saja (customer & pegawai) dan **tidak boleh menampilkan
tautan ke portal KMS**. Portal KMS hanya dipilih dari `/portal` setelah login (middleware `auth`).

**Pembagian kerja:** Bagian 2 dikerjakan Irsyad (skripsi: F-01..F-14, NF-01..NF-06). Bagian 3 dikerjakan Naifah
(F-01..F-16, NF-01..NF-05, uji BB-01..BB-06). **Jangan mengubah logika modul rekan tanpa persetujuan pemiliknya.**
Tabel `users` & `categories` dipakai bersama. Integrasi kedua modul (F-12) lewat `task_knowledge_links`: tugas menautkan
artikel Terbit dari Kodifikasi sebagai panduan kerja.

## Database & data contoh

- **MySQL** `dsl_db` (lihat `.env`). Tes memakai SQLite in-memory (`phpunit.xml`).
- **Seluruh data contoh dibuat oleh seeder** (`database/seeders`): `UserSeeder` (akun uji) → `CategorySeeder`
  (kategori bersama) → `KodifikasiSeeder` (artikel, dokumen + berkas PDF, glosarium, umpan balik, log aktivitas) →
  `PersonalisasiSeeder` (tugas, riwayat, catatan blok, komentar, lampiran, notifikasi). Urutan menentukan id.
  Buat ulang / reset: `php artisan migrate:fresh --seed` (menghapus semua data di database).
- **Akun uji** (`UserSeeder::ACCOUNTS`, juga ditampilkan di halaman login bila bukan production):
  `budi@dsl.co.id` / `supervisor123` (Supervisor); `rina@`, `dimas@`, `andi@dsl.co.id` / `pegawai123` (Pegawai);
  `sari@dsl.co.id` nonaktif; `km.uji@dsl.co.id` / `ujikodifikasi123` (Admin / Knowledge Manager).
- **Peran** (`users.role`): `admin` (Knowledge Manager) | `supervisor` | `pegawai`; kolom `position`, `is_active`.
  Akun dinonaktifkan, tidak dihapus. Auth provider `active-eloquent` (`App\Auth\ActiveUserProvider`) menolak akun
  nonaktif saat login dan mengakhiri sesinya pada request berikutnya.

## Bagian 2 — KMS Kodifikasi (Repositori Pengetahuan)

- Kode: model `app/Models/*` (Category 2 tingkat, Document + DocumentVersion, KnowledgeArticle, Tag, Glossary, Feedback,
  ActivityLog), policy `app/Policies/*`, controller `app/Http/Controllers/Kms/Kodifikasi/*`, request
  `app/Http/Requests/Kms/Kodifikasi/*`, rute `routes/kms-kodifikasi.php`, view `resources/views/kms/kodifikasi/*`
  dengan layout `layouts/repository.blade.php`, ekspor laporan `app/Exports/Kodifikasi/*`.
- `/kms-kodifikasi` mengarah ke Beranda (`kms.kodifikasi.beranda`). Middleware `ResolveRepositoryUser` menolak akun nonaktif.
- **Tata letak** (`layouts/repository.blade.php`): sidebar tetap di `lg`, menu laci di HP (`resources/js/kms-kodifikasi.js`),
  bar atas berisi **satu kotak Pencarian Pengetahuan** (F-09) untuk semua halaman → `/pencarian` (filter lanjutan di sana).
  Halaman jelajah (Artikel, Dokumen, Glosarium) hanya punya filter kategori/jenis/huruf — jangan menambah kotak cari lagi.
- **Artikel Pengetahuan** = satu halaman bertab (`?tab=`): `terbit`, `saya` (pengganti Kontribusi Saya; `/kontribusi`
  dialihkan ke sini), dan khusus Admin `verifikasi` & `semua` (+ filter status). Daftar memakai baris bersama
  `artikel/_row` & `dokumen/_row` (tanpa tabel agar rapi di HP); jangan membuat halaman daftar artikel baru.
- **Status artikel**: Draf → Menunggu Verifikasi → Terbit / Revisi / Ditolak (final). Verifikator hanya Admin/KM;
  Admin boleh langsung menerbitkan artikelnya sendiri. Semua pengguna boleh berkontribusi; penulis mengubah Draf/Revisi miliknya.
- Umpan balik (rating 1–5) hanya pada artikel Terbit, satu per pengguna per artikel. Glosarium & kategori dikelola Admin.
  `view_count` +1 setiap detail artikel Terbit dibuka. Laporan (Excel/PDF) khusus Admin.
- `GET /kms-kodifikasi/panduan` (JSON): artikel Terbit + dokumen untuk dipilih sebagai panduan tugas (F-12 sisi Kodifikasi).
- Unggahan: disk `local` (privat), pdf/docx/xlsx/jpg/png maks 10 MB (`config/kodifikasi.php`, asumsi menunggu
  konfirmasi perusahaan). Catatan: `upload_max_filesize` PHP Herd bawaan 2 MB — naikkan agar sesuai.
- Tes: `tests/Feature/Kodifikasi/*`.

## Bagian 3 — KMS Personalisasi ("DSL Workspace")

- Tabel (migrasi `2026_12_11_100000_create_task_tables`): tasks, task_assignees, task_knowledge_links, task_blocks,
  task_attachments, task_comments, task_activities, notifications. Kategori tugas = kategori tingkat atas di `categories`.
- Akses data lewat `App\Services\Kms\KmsStore` (query builder, baris berupa array; kolom JSON `task_blocks.content` &
  `notifications.data` otomatis di-encode/decode). `Directory` menyediakan pengguna (`App\Models\User`), kategori,
  dan daftar artikel Terbit untuk "Panduan Kerja (SOP)".
- **Peran:** middleware `role:supervisor`. Pegawai hanya melihat tugas yang ditugaskan kepadanya. Akun Admin/KM tidak
  dikelola dari Data Pegawai.
- **Aturan status** di `TaskService::allowedTransitions()`: Pegawai (penerima) To-Do⇄In Progress→Under Review, tidak pernah
  → Completed; Supervisor Under Review → Completed / In Progress (wajib catatan revisi). Semua perubahan dicatat di task_activities.
- Kode: `app/Services/Kms/*` (KmsStore, TaskService, Directory, NotificationService, enum TaskStatus/TaskPriority),
  `app/Http/Controllers/Kms/Personalisasi/*`, rute `routes/kms-personalisasi.php`, view `resources/views/kms/personalisasi/*`
  dengan layout `layouts/workspace.blade.php` + komponen `<x-kms.*>`; JS `resources/js/kms-personalisasi.js`
  (SortableJS kanban, Editor.js catatan blok + "Kendala"), CSS kelas `.ws-*` di `app.css`. Laporan: Laravel Excel + DomPDF.
- Lampiran: disk `local` (privat), tipe pdf/jpg/png/docx/xlsx maks 5 MB (`config/kms.php`).
- Tes: `tests/Feature/KmsPersonalisasiTest.php` (RefreshDatabase + seeder). `tests/TestCase.php` memalsukan disk `local`
  dan menyediakan `actingAsDemo($email)` untuk login sebagai akun seeder.

## Tech stack

- **Laravel 13** (PHP 8.4 via Laravel Herd) — monolit full-stack, Blade server-side rendering.
- **Tailwind CSS v4** via `@tailwindcss/vite` (tanpa `tailwind.config.js`; tema di `resources/css/app.css` → `@theme`).
- **Vite** (`laravel-vite-plugin`), font via `@fonts` (bunny, di `vite.config.js`): Inter (teks) +
  Plus Jakarta Sans (`font-display`, otomatis untuk h1–h3).
- JavaScript vanilla (`resources/js/app.js`): menu mobile, tab ARIA, scrollspy navbar, animasi reveal, tombol kembali ke atas.
  Modul Personalisasi memakai SortableJS & Editor.js. Belum ada Alpine/Livewire.
- Database: MySQL (XAMPP) lewat `.env`; tes memakai SQLite in-memory.

## Menjalankan

PHP di PATH (`C:\xampp\php`) adalah 8.2 — **terlalu lama untuk Laravel 13**. Gunakan PHP Herd
(`%USERPROFILE%\.config\herd\bin\php84\php.exe`, mis. `C:\Users\<nama>\.config\herd\bin\php84\php.exe`):

```sh
php84\php.exe artisan migrate:fresh --seed   # pertama kali / reset data contoh (MySQL harus menyala)
php84\php.exe artisan serve                  # http://127.0.0.1:8000
npm run dev     # Vite dev server (hot reload), atau
npm run build   # build aset produksi ke public/build
php84\php.exe artisan test
```

Composer: `php84\php.exe %USERPROFILE%\.config\herd\bin\composer.phar <cmd>`.

## Arsitektur & konvensi

```
app/Http/Controllers/
  CompanyProfileController.php        # Bagian 1
  Auth/LoginController.php            # login/logout pegawai (Auth::attempt, throttle 6/menit)
  PortalController.php                # halaman pilih portal setelah login
  Kms/KodifikasiController.php        # /kms-kodifikasi → redirect ke Beranda Kodifikasi
  Kms/Kodifikasi/*                    # Bagian 2 (Beranda, Kategori, Dokumen, Versi, Artikel, Status, Kontribusi, Pencarian, Glosarium, Umpan Balik, Laporan, Panduan)
  Kms/Personalisasi/*                 # Bagian 3 (Beranda, Tugas, Kanban, Kalender, Catatan, Diskusi, Lampiran, Notifikasi, Pegawai, Laporan)
app/Auth/ActiveUserProvider.php       # provider login: tabel users, hanya akun aktif
app/Models/                           # User + model Kodifikasi
app/Services/Kms/                     # layanan Personalisasi
config/company.php                    # SELURUH konten company profile (layanan, alur, organisasi, dsb.)
config/kodifikasi.php | config/kms.php  # pengaturan unggahan & jenis dokumen/artikel | lampiran & pengingat tenggat
database/migrations | database/seeders  # skema (ERD Gabungan) | seluruh data contoh
resources/views/
  layouts/app.blade.php               # layout publik (navbar + footer); @section('transparent_header', true) untuk hero foto
  layouts/internal.blade.php          # layout area pegawai (header + nama user + Keluar) — portal
  layouts/repository.blade.php        # layout Kodifikasi
  layouts/workspace.blade.php         # layout Personalisasi
  partials/head.blade.php             # <head> bersama (meta, @fonts, @vite)
  partials/navbar.blade.php           # navbar publik + menu mobile (tanpa tautan portal KMS)
  partials/footer.blade.php           # CTA lokasi, alamat, navigasi (#kontak)
  components/icon.blade.php           # <x-icon name="..."/> ikon SVG outline (tambah path di array)
  components/logo.blade.php           # <x-logo [light]/>
  components/placeholder-page.blade.php
  company-profile/index.blade.php     # merangkai section
  company-profile/sections/*.blade.php  # hero, overview (Tentang + Visi/Misi/Nilai), services, flow, organization
  kms/kodifikasi/                     # view modul KMS Kodifikasi
  kms/personalisasi/                  # view modul KMS Personalisasi
  auth/login.blade.php                # halaman login mandiri (split foto + form)
  portal/index.blade.php              # 2 kartu besar: Portal Pengetahuan & Portal Penugasan
public/images/                        # foto (Unsplash, unduhan lokal) — path dirujuk dari config/company.php
routes/web.php                        # publik | guest (login) | auth (portal) + require kms-kodifikasi.php & kms-personalisasi.php
```

- **Konten** company profile diubah di `config/company.php`, bukan di view. Kelak bisa dipindah ke DB.
- **Desain**: korporat modern & tegas — tipografi besar (`.section-title` s/d `lg:text-5xl`, hero s/d `text-8xl`),
  kartu besar berfoto, putih/slate dengan navy (`navy-50…950`) dan aksen emas hemat (`gold-300…600`, untuk CTA
  `.btn-gold`, angka/ikon saat hover, teks `.text-gradient-gold`). Kelas komponen: `.container-page`, `.section`,
  `.eyebrow` (dengan garis emas), `.section-title`, `.section-lead`, `.btn` + `.btn-primary|.btn-gold|.btn-outline|.btn-ghost-light`,
  `.card`, `.icon-box`, `.form-input`. Jangan menampilkan angka statistik karangan — hanya data nyata dari perusahaan.
- **Navbar**: `fixed`, tinggi 72px. Di beranda mulai transparan di atas hero (`data-transparent`, teks putih, strip emas)
  lalu solid putih setelah scroll (teks navy, strip navy). Halaman tanpa hero otomatis diberi `pt-[72px]`.
  Aturan navbar ditulis di CSS (`@layer components`), jadi jangan menambah utility warna yang bertabrakan di markup.
- **Interaksi**: kartu berubah ke navy saat hover (pola `group` + `group-hover:*`). Varian `hover` didefinisikan ulang
  (`@custom-variant hover` di `app.css`) = `:hover` di perangkat berkursor **atau** kelas `.is-active`. Di HP/tablet,
  `app.js` memberi `.is-active` pada `main .group` yang berada di tengah layar / diketuk → semua efek hover juga
  tampil di HP. Jadi cukup tulis `hover:`/`group-hover:` seperti biasa; jangan pakai `.is-active` untuk keperluan lain. Elemen yang muncul saat
  di-scroll diberi kelas `.reveal` (opsional `style="--reveal-delay: 80ms"`); reveal memakai `animation`,
  bukan `transition`, agar tidak menimpa transisi hover. Jangan pasang `.reveal` pada panel tab.
- **Scrollspy**: section halaman diberi `data-section` + `id`; link navbar `data-nav-link="<id>"` otomatis
  mendapat `aria-current="true"` (teks navy + strip bawah, kelas `.nav-link`). Visi & Misi berada di dalam `#tentang`.
- Selalu pakai `route('nama')` untuk tautan, jangan hardcode URL.
- Responsif mobile-first; navbar collapse di bawah `lg`, bar portal tersembunyi di bawah `md` (pindah ke menu mobile).

## Konvensi modul KMS

- **Nama tabel** mengikuti ERD Gabungan skripsi (tanpa awalan `kms_`). Perubahan skema = migrasi baru (jangan mengubah
  migrasi lama), lalu perbarui seeder terkait agar `migrate:fresh --seed` tetap jalan dan tes tetap lulus.
- **Data contoh baru** ditambahkan ke seeder, bukan ke config atau dibuat manual di database.
- **Rute** modul ada di `routes/kms-kodifikasi.php` & `routes/kms-personalisasi.php` (di dalam grup middleware `auth`).
- Divisi (Konsultasi & System, Ekspor, Impor, Keuangan, Truck) beserta kepala & anggotanya sudah ada di `config/company.php`
  → kandidat tabel master `divisions` yang dipakai bersama kedua modul KMS.
