<?php

namespace Database\Seeders;

use App\Models\ActivityLog;
use App\Models\Category;
use App\Models\Document;
use App\Models\Feedback;
use App\Models\Glossary;
use App\Models\KnowledgeArticle as Article;
use App\Models\Tag;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;

/**
 * Data contoh repositori pengetahuan (KMS Kodifikasi): artikel di setiap status,
 * dokumen beserta versi berkasnya, glosarium, umpan balik, dan log aktivitas.
 * Lima artikel SOP pertama (id 1–5) juga dipakai sebagai panduan kerja di modul Personalisasi.
 * Jalankan pada database kosong: php artisan migrate:fresh --seed
 */
class KodifikasiSeeder extends Seeder
{
    private const ARTICLES = [
        [
            'title' => 'Penyiapan Dokumen PEB', 'type' => 'SOP', 'category' => 'dokumen-ekspor', 'author' => 'km.uji@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 34, 'days' => 25, 'tags' => ['PEB', 'ekspor'], 'documents' => ['SOP Pengurusan PEB'],
            'summary' => 'Langkah menyiapkan dan mengajukan Pemberitahuan Ekspor Barang (PEB) hingga Nota Pelayanan Ekspor (NPE) terbit.',
            'content' => "1. Terima invoice, packing list, dan shipping instruction dari eksportir.\n2. Periksa kesesuaian uraian barang, jumlah koli, berat, dan nilai pada ketiga dokumen.\n3. Input data PEB pada aplikasi kepabeanan.\n4. Kirim PEB dan pantau responsnya hingga NPE terbit.\n5. Simpan PEB dan NPE pada folder order.",
            'problem_solution' => 'Data invoice dan packing list berbeda: konfirmasi ke eksportir dan minta dokumen revisi sebelum PEB dikirim.',
        ],
        [
            'title' => 'Pengajuan PIB & Customs Clearance', 'type' => 'SOP', 'category' => 'dokumen-impor', 'author' => 'km.uji@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 27, 'days' => 24, 'tags' => ['PIB', 'impor'], 'documents' => [],
            'summary' => 'Alur pengajuan Pemberitahuan Impor Barang (PIB) sampai Surat Persetujuan Pengeluaran Barang (SPPB) terbit.',
            'content' => "1. Kumpulkan invoice, packing list, B/L, dan dokumen pendukung dari importir.\n2. Tentukan kode HS dan hitung bea masuk serta pajak impor.\n3. Input dan kirim PIB, lalu lakukan pembayaran.\n4. Pantau penetapan jalur dan tindak lanjuti bila ada pemeriksaan.\n5. Setelah SPPB terbit, serahkan ke bagian trucking untuk pengeluaran barang.",
            'problem_solution' => null,
        ],
        [
            'title' => 'Penerbitan Bill of Lading (B/L)', 'type' => 'SOP', 'category' => 'dokumen-ekspor', 'author' => 'km.uji@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 19, 'days' => 22, 'tags' => ['B/L', 'ekspor'], 'documents' => [],
            'summary' => 'Cara menyusun draft B/L dari shipping instruction dan memastikan datanya disetujui sebelum B/L final terbit.',
            'content' => "1. Susun draft B/L berdasarkan shipping instruction.\n2. Kirim draft ke shipper untuk dikonfirmasi.\n3. Ajukan draft yang sudah disetujui ke pelayaran.\n4. Terima B/L final dan cocokkan kembali dengan draft.",
            'problem_solution' => null,
        ],
        [
            'title' => 'Booking Kapal & Stuffing Kontainer', 'type' => 'SOP', 'category' => 'booking-stuffing', 'author' => 'km.uji@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 15, 'days' => 20, 'tags' => ['booking', 'stuffing'], 'documents' => ['Formulir Shipping Instruction'],
            'summary' => 'Langkah melakukan booking space kapal dan mengatur stuffing kontainer sesuai jadwal closing.',
            'content' => "1. Minta jadwal kapal dan lakukan booking space ke pelayaran.\n2. Konfirmasi jadwal closing kepada customer.\n3. Atur pengambilan kontainer kosong dari depo.\n4. Laksanakan stuffing dan catat nomor kontainer serta segel.",
            'problem_solution' => null,
        ],
        [
            'title' => 'Penjadwalan Trucking Kontainer', 'type' => 'SOP', 'category' => 'trucking', 'author' => 'km.uji@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 11, 'days' => 18, 'tags' => ['trucking'], 'documents' => [],
            'summary' => 'Cara menjadwalkan armada truk untuk pengiriman kontainer dari pelabuhan ke gudang customer.',
            'content' => "1. Pastikan dokumen pengeluaran barang (SPPB) sudah terbit.\n2. Cek ketersediaan armada dan sopir.\n3. Konfirmasi jam bongkar dengan gudang customer.\n4. Kirim jadwal dan nomor kontainer ke sopir.",
            'problem_solution' => null,
        ],
        [
            'title' => 'Koordinasi Jadwal Stuffing dengan Depo', 'type' => 'Panduan Kerja', 'category' => 'booking-stuffing', 'author' => 'rina@dsl.co.id',
            'status' => Article::STATUS_TERBIT, 'views' => 22, 'days' => 10, 'tags' => ['depo', 'stuffing'], 'documents' => [],
            'summary' => 'Cara berkoordinasi dengan depo agar stuffing kontainer tidak terlambat.',
            'content' => "1. Hubungi depo H-1 untuk memastikan ketersediaan kontainer.\n2. Kirim daftar nomor booking dan jumlah kontainer.\n3. Konfirmasi ulang pada pagi hari pelaksanaan.",
            'problem_solution' => 'Depo utama penuh: alihkan pengambilan kontainer ke depo cadangan dan informasikan perubahan ke customer.',
        ],
        [
            'title' => 'Penanganan PEB Ditolak', 'type' => 'Troubleshooting', 'category' => 'dokumen-ekspor', 'author' => 'dimas@dsl.co.id',
            'status' => Article::STATUS_MENUNGGU, 'views' => 0, 'days' => 3, 'tags' => ['PEB', 'HS'], 'documents' => [],
            'summary' => 'Penyebab umum PEB ditolak dan cara memperbaikinya.',
            'content' => "1. Baca pesan penolakan pada respons PEB.\n2. Periksa kode HS dan uraian barang.\n3. Perbaiki data lalu kirim ulang PEB.",
            'problem_solution' => null,
        ],
        [
            'title' => 'FAQ Penentuan Kode HS', 'type' => 'FAQ', 'category' => 'pemeriksaan-barang', 'author' => 'andi@dsl.co.id',
            'status' => Article::STATUS_REVISI, 'views' => 0, 'days' => 5, 'tags' => ['HS'], 'documents' => [],
            'summary' => 'Pertanyaan yang sering muncul saat menentukan kode HS barang.',
            'content' => "T: Dari mana menentukan kode HS?\nJ: Dari uraian dan spesifikasi barang pada invoice, dicocokkan dengan buku tarif.",
            'problem_solution' => null, 'review_note' => 'Lengkapi contoh kasus.',
        ],
        [
            'title' => 'Koordinasi Depo', 'type' => 'Panduan Kerja', 'category' => 'ekspor', 'author' => 'rina@dsl.co.id',
            'status' => Article::STATUS_DRAF, 'views' => 0, 'days' => 1, 'tags' => [], 'documents' => [],
            'summary' => null, 'content' => null, 'problem_solution' => null,
        ],
    ];

    /** judul => [jenis, slug kategori, email pengunggah, deskripsi, [catatan per versi]] */
    private const DOCUMENTS = [
        'SOP Pengurusan PEB' => ['SOP', 'dokumen-ekspor', 'km.uji@dsl.co.id', 'Dokumen SOP resmi pengurusan PEB.', ['Versi awal.', 'Penyesuaian format lampiran.']],
        'Formulir Shipping Instruction' => ['Formulir', 'booking-stuffing', 'budi@dsl.co.id', 'Formulir isian shipping instruction dari shipper.', ['Versi awal.']],
        'Panduan Pemeriksaan Fisik Barang' => ['Panduan', 'pemeriksaan-barang', 'km.uji@dsl.co.id', null, ['Versi awal.']],
    ];

    private const GLOSSARY = [
        'Bill of Lading (B/L)' => 'Dokumen pengangkutan laut yang diterbitkan pengangkut sebagai tanda terima barang dan bukti kontrak pengangkutan.',
        'FCL' => 'Full Container Load: satu kontainer penuh berisi muatan satu pengirim.',
        'Kode HS' => 'Kode klasifikasi barang (Harmonized System) yang dipakai dalam perdagangan internasional dan penetapan tarif.',
        'LCL' => 'Less than Container Load: muatan beberapa pengirim digabung dalam satu kontainer.',
        'NPE' => 'Nota Pelayanan Ekspor: persetujuan Bea Cukai atas PEB sehingga barang dapat dimuat ke kapal.',
        'PEB' => 'Pemberitahuan Ekspor Barang: dokumen pabean untuk memberitahukan pelaksanaan ekspor.',
        'PIB' => 'Pemberitahuan Impor Barang: dokumen pabean untuk memberitahukan pelaksanaan impor.',
        'SPPB' => 'Surat Persetujuan Pengeluaran Barang: izin mengeluarkan barang impor dari kawasan pabean.',
    ];

    /** [judul artikel, email, rating, komentar] */
    private const FEEDBACK = [
        ['Penyiapan Dokumen PEB', 'rina@dsl.co.id', 5, 'Sangat membantu.'],
        ['Penyiapan Dokumen PEB', 'budi@dsl.co.id', 3, null],
        ['Koordinasi Jadwal Stuffing dengan Depo', 'dimas@dsl.co.id', 4, 'Contoh depo cadangannya berguna.'],
    ];

    public function run(): void
    {
        $users = User::all()->keyBy('email');
        $categories = Category::pluck('id', 'slug');
        $admin = $users['km.uji@dsl.co.id'];

        foreach (self::GLOSSARY as $term => $definition) {
            $glossary = Glossary::create(['term' => $term, 'definition' => $definition, 'created_at' => now()->subDays(28)]);
            $this->log($admin, 'glossary.created', $glossary, "Menambah istilah \"{$term}\"", 28);
        }

        $documents = [];
        foreach (self::DOCUMENTS as $title => [$type, $category, $email, $description, $notes]) {
            $documents[$title] = $this->document($title, $type, $categories[$category], $users[$email], $description, $notes);
        }

        foreach (self::ARTICLES as $data) {
            $author = $users[$data['author']];
            $published = $data['status'] === Article::STATUS_TERBIT;
            $reviewed = in_array($data['status'], [Article::STATUS_TERBIT, Article::STATUS_REVISI], true);

            $article = Article::create([
                'category_id' => $categories[$data['category']],
                'author_id' => $author->id,
                'verified_by' => $reviewed ? $admin->id : null,
                'title' => $data['title'],
                'type' => $data['type'],
                'summary' => $data['summary'],
                'content' => $data['content'],
                'problem_solution' => $data['problem_solution'],
                'status' => $data['status'],
                'review_note' => $data['review_note'] ?? null,
                'view_count' => $data['views'],
                'published_at' => $published ? now()->subDays($data['days'] - 1) : null,
                'created_at' => now()->subDays($data['days']),
            ]);

            $article->tags()->sync(collect($data['tags'])->map(fn ($name) => Tag::firstOrCreate(['name' => $name])->id));
            $article->documents()->sync(collect($data['documents'])->map(fn ($title) => $documents[$title]->id));

            $this->log($author, 'article.created', $article, "Menulis artikel \"{$article->title}\"", $data['days']);

            if ($data['status'] !== Article::STATUS_DRAF && $author->isNot($admin)) {
                $this->log($author, 'article.submitted', $article, "Mengajukan artikel \"{$article->title}\"", $data['days']);
            }

            if ($published) {
                $this->log($admin, 'article.published', $article, "Menerbitkan artikel \"{$article->title}\"", $data['days'] - 1);
            } elseif ($data['status'] === Article::STATUS_REVISI) {
                $this->log($admin, 'article.revision_requested', $article, "Meminta revisi artikel \"{$article->title}\"", $data['days'] - 1);
            }
        }

        foreach (self::FEEDBACK as [$title, $email, $rating, $comment]) {
            $article = Article::where('title', $title)->firstOrFail();
            $feedback = Feedback::create(['article_id' => $article->id, 'user_id' => $users[$email]->id, 'rating' => $rating, 'comment' => $comment]);
            $this->log($users[$email], 'feedback.created', $feedback, "Memberi umpan balik pada \"{$title}\"", 2);
        }
    }

    private function document(string $title, string $type, int $categoryId, User $by, ?string $description, array $notes): Document
    {
        $days = 26;
        $document = Document::create([
            'category_id' => $categoryId, 'uploaded_by' => $by->id, 'title' => $title, 'doc_type' => $type,
            'description' => $description, 'current_version' => count($notes), 'created_at' => now()->subDays($days),
        ]);

        $disk = Storage::disk(config('kodifikasi.uploads.disk'));
        $slug = Str::slug($title);

        foreach ($notes as $i => $note) {
            $number = $i + 1;
            $path = config('kodifikasi.uploads.directory')."/{$document->id}/{$slug}-v{$number}.pdf";
            $disk->put($path, SampleFile::pdf("{$title} - versi {$number} (contoh)"));

            $document->versions()->create([
                'uploaded_by' => $by->id, 'version_number' => $number, 'file_path' => $path,
                'original_name' => "{$slug}.pdf", 'mime_type' => 'application/pdf', 'size' => $disk->size($path),
                'change_note' => $note, 'created_at' => now()->subDays($days - $i * 7),
            ]);
        }

        $this->log($by, 'document.uploaded', $document, "Mengunggah dokumen \"{$title}\"", $days);

        if (count($notes) > 1) {
            $this->log($by, 'document.version_added', $document, "Mengunggah versi {$document->current_version} dokumen \"{$title}\"", $days - 7);
        }

        return $document;
    }

    private function log(User $user, string $action, $subject, string $description, int $daysAgo): void
    {
        ActivityLog::record($user, $action, $subject, $description)
            ->forceFill(['created_at' => now()->subDays($daysAgo)])
            ->save();
    }
}
