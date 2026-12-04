# CLAUDE.md — Website Terintegrasi PT. Danatrans Service Logistics

Website company profile + Knowledge Management System (KMS) untuk PT. Danatrans Service Logistics
(PPJK & International Freight Forwarding, Semarang). Proyek skripsi; bahasa UI: **Bahasa Indonesia**.

## Tiga bagian sistem

| # | Bagian | Rute | Status |
|---|--------|------|--------|
| 1 | Company Profile (landing publik) | `/` (`home`) | ✅ Selesai |
| – | Login pegawai | `/login` (`login`), `POST /logout` (`logout`) | ✅ Auth sesi Laravel (akun placeholder) |
| – | Pilih portal (setelah login) | `/portal` (`portal`) | ✅ Selesai |
| 2 | KMS Strategi Kodifikasi — Repositori SOP, Artikel Pengetahuan, Glosarium | `/kms-kodifikasi` (`kms.kodifikasi`) | ⏳ Placeholder (auth) |
| 3 | KMS Strategi Personalisasi — Penugasan Kerja, Kanban Progres, Diskusi Tugas | `/kms-personalisasi` (`kms.personalisasi.*`) | ✅ Dibangun (data placeholder JSON) |

**Aturan akses:** website publik (`/`) untuk siapa saja (customer & pegawai) dan **tidak boleh menampilkan
tautan ke portal KMS**. Portal KMS hanya dipilih dari `/portal` setelah login (middleware `auth`).
**Pembagian kerja:** Bagian 3 dikerjakan Naifah (skripsi: spesifikasi F-01..F-16, NF-01..NF-05, uji BB-01..BB-06).
Bagian 2 dikerjakan rekan tim — **jangan membangun Bagian 2**; Bagian 3 hanya menautkan SOP (contoh SOP di `config/kms.php`).

## Bagian 3 — KMS Personalisasi ("DSL Workspace")

- **Belum ada database.** Login & data memakai *database placeholder* JSON (`storage/app/kms-demo/store.json`,
  `App\Services\Kms\DemoStore`, tabel meniru ERD skripsi: users, categories, tasks, task_assignees, task_blocks,
  task_attachments, task_knowledge_links, task_comments, task_activities, notifications). Isi awal dari `config/kms.php`
  (`seed`); reset: `php artisan kms:reset-demo`. Auth provider `kms-demo` (`App\Auth\DemoUserProvider`, `DemoUser`),
  dipilih lewat `AUTH_USER_DRIVER` (default `kms-demo`; ganti `eloquent` saat DB siap).
- **Akun uji:** `budi@dsl.co.id` / `supervisor123` (Supervisor); `rina@`, `dimas@`, `andi@dsl.co.id` / `pegawai123` (Pegawai);
  `sari@dsl.co.id` nonaktif. Ditampilkan di halaman login bila bukan production.
- **Peran:** `supervisor` | `pegawai` — middleware `role:supervisor`. Pegawai hanya melihat tugas yang ditugaskan kepadanya.
- **Aturan status** di `TaskService::allowedTransitions()`: Pegawai (penerima) To-Do⇄In Progress→Under Review, tidak pernah
  → Completed; Supervisor Under Review → Completed / In Progress (wajib catatan revisi). Semua perubahan dicatat di task_activities.
- Kode: `app/Services/Kms/*` (DemoStore, TaskService, Directory, NotificationService, enum TaskStatus/TaskPriority),
  `app/Http/Controllers/Kms/Personalisasi/*`, rute `routes/kms-personalisasi.php`, view `resources/views/kms/personalisasi/*`
  dengan layout `layouts/workspace.blade.php` + komponen `<x-kms.*>`; JS `resources/js/kms-personalisasi.js`
  (SortableJS kanban, Editor.js catatan blok + "Kendala"), CSS kelas `.ws-*` di `app.css`. Laporan: Laravel Excel + DomPDF.
- Lampiran: disk `local` (privat), tipe pdf/jpg/png/docx/xlsx maks 5 MB (`config/kms.php`).
- Tes: `tests/Feature/KmsPersonalisasiTest.php`; `tests/TestCase.php` memakai store JSON & disk terpisah (data demo aman).

## Tech stack

- **Laravel 13** (PHP 8.4 via Laravel Herd) — monolit full-stack, Blade server-side rendering.
- **Tailwind CSS v4** via `@tailwindcss/vite` (tanpa `tailwind.config.js`; tema di `resources/css/app.css` → `@theme`).
- **Vite** (`laravel-vite-plugin`), font via `@fonts` (bunny, di `vite.config.js`): Inter (teks) +
  Plus Jakarta Sans (`font-display`, otomatis untuk h1–h3).
- JavaScript vanilla (`resources/js/app.js`): menu mobile, tab ARIA, scrollspy navbar, animasi reveal, tombol kembali ke atas. Belum ada Alpine/Livewire;
  untuk fitur interaktif KMS (kanban, diskusi) pertimbangkan **Livewire** atau Alpine.js.
- Database default: SQLite (`database/database.sqlite`). Bisa dipindah ke MySQL (XAMPP tersedia) lewat `.env`.

## Menjalankan

PHP di PATH (`C:\xampp\php`) adalah 8.2 — **terlalu lama untuk Laravel 13**. Gunakan PHP Herd:

```sh
# PHP 8.4 Herd
C:\Users\ASUS\.config\herd\bin\php84\php.exe artisan serve      # http://127.0.0.1:8000
npm run dev     # Vite dev server (hot reload), atau
npm run build   # build aset produksi ke public/build
C:\Users\ASUS\.config\herd\bin\php84\php.exe artisan test
```

Composer: `php84\php.exe C:\Users\ASUS\.config\herd\bin\composer.phar <cmd>`.

## Arsitektur & konvensi

```
app/Http/Controllers/
  CompanyProfileController.php        # Bagian 1
  Auth/LoginController.php            # login/logout pegawai (Auth::attempt, throttle 6/menit)
  PortalController.php                # halaman pilih portal setelah login
  Kms/KodifikasiController.php        # Bagian 2 (placeholder)
  Kms/Personalisasi/*                 # Bagian 3 (Beranda, Tugas, Kanban, Kalender, Catatan, Diskusi, Lampiran, Notifikasi, Pegawai, Laporan)
config/company.php                    # SELURUH konten company profile (layanan, alur, organisasi, dsb.)
resources/views/
  layouts/app.blade.php               # layout publik (navbar + footer); @section('transparent_header', true) untuk hero foto
  layouts/internal.blade.php          # layout area pegawai (header + nama user + Keluar) — portal & modul KMS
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
routes/web.php                        # publik | guest (login) | auth (portal, kms-*)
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

## Rencana perluasan modul KMS

Saat membangun Bagian 2 & 3, ikuti pola yang sudah disiapkan:

- **Rute**: tambahkan di dalam grup `Route::prefix('kms-kodifikasi')->name('kms.kodifikasi')` /
  `kms-personalisasi` di `routes/web.php` (sudah di dalam grup middleware `auth`).
  Bila rute membesar, pecah ke `routes/kms-kodifikasi.php` & `routes/kms-personalisasi.php`.
- **Controller**: `app/Http/Controllers/Kms/Kodifikasi/*` (SopController, ArtikelController, GlosariumController)
  dan `app/Http/Controllers/Kms/Personalisasi/*` (TugasController, KanbanController, DiskusiController).
- **Model**: `app/Models/Kms/...` dengan migrasi berawalan tabel `kms_` (mis. `kms_sops`, `kms_articles`,
  `kms_glossaries`, `kms_tasks`, `kms_task_comments`).
- **View**: `resources/views/kms/kodifikasi/...`, `resources/views/kms/personalisasi/...`, memakai
  `layouts/internal.blade.php` (bisa ditambah sidebar) — layout publik `layouts/app.blade.php` tetap untuk Bagian 1.
- **Autentikasi & peran**: login sesi sudah ada (tabel `users`). Berikutnya tambahkan kolom peran/divisi pada `users`. Peran mengikuti struktur
  organisasi (Direktur, Manager, Kepala Divisi, Operasional) untuk hak akses penugasan & persetujuan SOP.
- Divisi (Konsultasi & System, Ekspor, Impor, Keuangan, Truck) beserta kepala & anggotanya sudah ada di `config/company.php`
  → kandidat tabel master `divisions` yang dipakai bersama kedua modul KMS.
