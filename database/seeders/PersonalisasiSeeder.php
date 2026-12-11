<?php

namespace Database\Seeders;

use App\Models\KnowledgeArticle;
use App\Models\User;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;

/**
 * Data contoh Penugasan Kerja (KMS Personalisasi) — pindahan dari database placeholder JSON
 * (dulu config('kms.seed') + App\Services\Kms\DemoSeeder). Tugas dari mockup skripsi beserta
 * riwayat status, catatan blok, komentar, lampiran bukti, dan notifikasi.
 * Tenggat relatif terhadap hari seeding ('due' = jumlah hari dari hari ini) agar kalender
 * & pengingat tenggat selalu relevan saat demo.
 * Jalankan pada database kosong: php artisan migrate:fresh --seed
 */
class PersonalisasiSeeder extends Seeder
{
    /** category = slug kategori tingkat atas, assignees = email, sops = judul artikel Terbit (Kodifikasi) */
    private const TASKS = [
        [
            'title' => 'Revisi Packing List CV Jati', 'category' => 'ekspor', 'priority' => 'tinggi', 'status' => 'in_progress', 'due' => 1,
            'assignees' => ['rina@dsl.co.id'], 'sops' => ['Penyiapan Dokumen PEB'],
            'instruction' => 'Sesuaikan jumlah koli dan berat bersih pada packing list CV Jati dengan invoice terbaru, lalu unggah versi revisinya.',
        ],
        [
            'title' => 'Cek dokumen PEB order #EXP-112', 'category' => 'ekspor', 'priority' => 'tinggi', 'status' => 'todo', 'due' => 2,
            'assignees' => ['rina@dsl.co.id'], 'sops' => ['Penyiapan Dokumen PEB'],
            'instruction' => 'Periksa kelengkapan dan kesesuaian data PEB order #EXP-112 sebelum diajukan.',
        ],
        [
            'title' => 'Booking kapal tujuan Busan', 'category' => 'ekspor', 'priority' => 'sedang', 'status' => 'todo', 'due' => 4,
            'assignees' => ['dimas@dsl.co.id'], 'sops' => ['Booking Kapal & Stuffing Kontainer'],
            'instruction' => 'Lakukan booking space kapal tujuan Busan untuk 2x40HC, konfirmasi jadwal closing ke customer.',
        ],
        [
            'title' => 'Draft B/L konsolidasi LCL', 'category' => 'ekspor', 'priority' => 'tinggi', 'status' => 'under_review', 'due' => 0,
            'assignees' => ['dimas@dsl.co.id'], 'sops' => ['Penerbitan Bill of Lading (B/L)'],
            'instruction' => 'Buat draft B/L untuk pengiriman konsolidasi LCL dan cocokkan dengan shipping instruction.',
        ],
        [
            'title' => 'Pengajuan PIB bahan baku tekstil', 'category' => 'customs-clearance', 'priority' => 'sedang', 'status' => 'completed', 'due' => -3,
            'assignees' => ['andi@dsl.co.id'], 'sops' => ['Pengajuan PIB & Customs Clearance'],
            'instruction' => 'Ajukan PIB untuk bahan baku tekstil dan pantau hingga SPPB terbit.',
        ],
        [
            'title' => 'Trucking Tj. Emas', 'category' => 'impor', 'priority' => 'sedang', 'status' => 'todo', 'due' => 3,
            'assignees' => ['dimas@dsl.co.id', 'andi@dsl.co.id'], 'sops' => ['Penjadwalan Trucking Kontainer'],
            'instruction' => 'Jadwalkan trucking kontainer impor dari Pelabuhan Tanjung Emas ke gudang customer.',
        ],
    ];

    private const FLOW = ['todo', 'in_progress', 'under_review', 'completed'];

    public function run(): void
    {
        $now = now();
        $at = fn (string $modify) => $now->copy()->modify($modify)->format('Y-m-d H:i:s');
        $user = User::pluck('id', 'email');
        $category = DB::table('categories')->whereNull('parent_id')->pluck('id', 'slug');
        $article = KnowledgeArticle::pluck('id', 'title');

        $supervisor = $user['budi@dsl.co.id'];
        [$rina, $dimas, $andi] = [$user['rina@dsl.co.id'], $user['dimas@dsl.co.id'], $user['andi@dsl.co.id']];
        $taskIds = [];

        foreach (self::TASKS as $i => $task) {
            $created = $at('-'.(6 - $i).' days 09:00');
            $assignees = array_map(fn ($email) => $user[$email], $task['assignees']);

            $id = $taskIds[$task['title']] = DB::table('tasks')->insertGetId([
                'title' => $task['title'],
                'instruction' => $task['instruction'],
                'category_id' => $category[$task['category']],
                'priority' => $task['priority'],
                'status' => $task['status'],
                'due_date' => $now->copy()->addDays($task['due'])->toDateString(),
                'created_by' => $supervisor,
                'created_at' => $created,
                'updated_at' => $created,
            ]);

            DB::table('task_assignees')->insert(array_map(fn ($userId) => ['task_id' => $id, 'user_id' => $userId], $assignees));
            DB::table('task_knowledge_links')->insert(array_map(fn ($title) => ['task_id' => $id, 'article_id' => $article[$title]], $task['sops']));

            // Riwayat: dibuat → setiap langkah status hingga status saat ini
            $this->activity($id, $supervisor, null, 'todo', 'membuat tugas', $created);
            $steps = array_search($task['status'], self::FLOW, true);

            for ($s = 1; $s <= $steps; $s++) {
                $actor = self::FLOW[$s] === 'completed' ? $supervisor : $assignees[0];
                $this->activity($id, $actor, self::FLOW[$s - 1], self::FLOW[$s], null, $at('-'.(6 - $i).' days '.(10 + $s).':00'));
            }
        }

        $packingList = $taskIds['Revisi Packing List CV Jati'];
        $peb = $taskIds['Cek dokumen PEB order #EXP-112'];
        $busan = $taskIds['Booking kapal tujuan Busan'];
        $draftBl = $taskIds['Draft B/L konsolidasi LCL'];
        $pib = $taskIds['Pengajuan PIB bahan baku tekstil'];

        // Catatan blok (Editor.js) pada tugas "Revisi Packing List CV Jati"
        $blocks = [
            ['type' => 'header', 'content' => ['text' => 'Langkah pengerjaan', 'level' => 3]],
            ['type' => 'checklist', 'content' => ['items' => [
                ['text' => 'Cocokkan jumlah koli dengan invoice', 'checked' => true],
                ['text' => 'Perbarui berat bersih per item', 'checked' => false],
                ['text' => 'Kirim draft ke customer untuk konfirmasi', 'checked' => false],
            ]]],
            ['type' => 'warning', 'content' => ['title' => 'Kendala', 'message' => 'Invoice revisi dari CV Jati belum diterima, menunggu konfirmasi email.']],
        ];

        foreach ($blocks as $position => $block) {
            DB::table('task_blocks')->insert([
                'task_id' => $packingList, 'user_id' => $rina, 'type' => $block['type'],
                'content' => json_encode($block['content'], JSON_UNESCAPED_UNICODE), 'position' => $position,
            ]);
        }

        DB::table('task_comments')->insert([
            ['task_id' => $packingList, 'user_id' => $supervisor, 'body' => '@Rina tolong pastikan berat bersih sama dengan invoice terbaru ya.', 'created_at' => $at('-1 days 13:20')],
            ['task_id' => $draftBl, 'user_id' => $dimas, 'body' => 'Draft B/L sudah saya unggah sebagai bukti pengerjaan, mohon dicek @Budi.', 'created_at' => $at('-3 hours')],
        ]);

        // Bukti pengerjaan contoh (PDF kecil) untuk tugas "Draft B/L konsolidasi LCL"
        $disk = Storage::disk(config('kms.uploads.disk'));
        $path = config('kms.uploads.directory')."/{$draftBl}/draft-bl-konsolidasi-lcl.pdf";
        $disk->put($path, SampleFile::pdf('Draft B/L konsolidasi LCL - contoh bukti pengerjaan'));

        DB::table('task_attachments')->insert([
            'task_id' => $draftBl, 'uploaded_by' => $dimas, 'file_name' => 'Draft-BL-konsolidasi-LCL.pdf',
            'file_path' => $path, 'kind' => 'proof', 'size' => $disk->size($path), 'created_at' => $at('-3 hours'),
        ]);

        $this->notification($rina, 'task_assigned', $peb, $supervisor, 'Budi memberikan tugas baru: Cek dokumen PEB order #EXP-112', $at('-2 hours'));
        $this->notification($rina, 'mentioned', $packingList, $supervisor, 'Budi menyebut Anda pada tugas Revisi Packing List CV Jati', $at('-1 days 13:20'));
        $this->notification($dimas, 'task_assigned', $busan, $supervisor, 'Budi memberikan tugas baru: Booking kapal tujuan Busan', $at('-3 days'));
        $this->notification($supervisor, 'status_changed', $draftBl, $dimas, 'Dimas mengajukan review: Draft B/L konsolidasi LCL', $at('-3 hours'));
        $this->notification($supervisor, 'mentioned', $draftBl, $dimas, 'Dimas menyebut Anda pada tugas Draft B/L konsolidasi LCL', $at('-3 hours'));
        $this->notification($andi, 'status_changed', $pib, $supervisor, 'Tugas Pengajuan PIB bahan baku tekstil disetujui (Completed)', $at('-1 days'), read: true);
    }

    private function activity(int $taskId, int $userId, ?string $from, ?string $to, ?string $note, string $at): void
    {
        DB::table('task_activities')->insert([
            'task_id' => $taskId, 'user_id' => $userId, 'from_status' => $from, 'to_status' => $to, 'note' => $note, 'created_at' => $at,
        ]);
    }

    private function notification(int $userId, string $type, int $taskId, int $actorId, string $message, string $at, bool $read = false): void
    {
        DB::table('notifications')->insert([
            'user_id' => $userId,
            'type' => $type,
            'data' => json_encode(['task_id' => $taskId, 'actor_id' => $actorId, 'message' => $message], JSON_UNESCAPED_UNICODE),
            'read_at' => $read ? $at : null,
            'created_at' => $at,
        ]);
    }
}
