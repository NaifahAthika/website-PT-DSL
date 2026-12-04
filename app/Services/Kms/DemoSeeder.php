<?php

namespace App\Services\Kms;

use Illuminate\Support\Facades\Hash;
use Illuminate\Support\Facades\Storage;

/**
 * Menyusun isi awal database placeholder dari config('kms.seed'):
 * akun (kata sandi di-hash), kategori, contoh SOP, tugas beserta riwayat,
 * catatan blok, komentar, lampiran contoh, dan notifikasi.
 */
class DemoSeeder
{
    public static function build(): array
    {
        $seed = config('kms.seed');
        $now = now();
        $at = fn (string $modify) => $now->copy()->modify($modify)->format('Y-m-d H:i:s');

        $data = array_fill_keys(DemoStore::TABLES, []);

        foreach ($seed['users'] as $user) {
            $data['users'][] = [
                ...$user,
                'password' => Hash::make($user['password']),
                'remember_token' => null,
                'created_at' => $at('-30 days'),
            ];
        }

        $data['categories'] = $seed['categories'];
        $data['sop_articles'] = $seed['sop_articles'];

        $supervisorId = collect($seed['users'])->firstWhere('role', 'supervisor')['id'];
        $flow = ['todo', 'in_progress', 'under_review', 'completed'];

        foreach ($seed['tasks'] as $i => $task) {
            $id = $i + 1;
            $created = $at('-'.(6 - $i).' days 09:00');

            $data['tasks'][] = [
                'id' => $id,
                'title' => $task['title'],
                'instruction' => $task['instruction'],
                'category_id' => $task['category_id'],
                'priority' => $task['priority'],
                'status' => $task['status'],
                'due_date' => $now->copy()->addDays($task['due'])->toDateString(),
                'created_by' => $supervisorId,
                'created_at' => $created,
                'updated_at' => $created,
            ];

            foreach ($task['assignees'] as $userId) {
                $data['task_assignees'][] = ['task_id' => $id, 'user_id' => $userId];
            }

            foreach ($task['sops'] as $articleId) {
                $data['task_knowledge_links'][] = ['task_id' => $id, 'article_id' => $articleId];
            }

            // Riwayat: dibuat → setiap langkah status hingga status saat ini
            $data['task_activities'][] = self::activity($supervisorId, $id, null, 'todo', 'membuat tugas', $created);
            $steps = array_search($task['status'], $flow, true);

            for ($s = 1; $s <= $steps; $s++) {
                $actor = $flow[$s] === 'completed' ? $supervisorId : $task['assignees'][0];
                $data['task_activities'][] = self::activity($actor, $id, $flow[$s - 1], $flow[$s], null, $at('-'.(6 - $i).' days '.(10 + $s).':00'));
            }
        }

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
            $data['task_blocks'][] = ['id' => $position + 1, 'task_id' => 1, 'user_id' => 2, ...$block, 'position' => $position];
        }

        $data['task_comments'] = [
            ['id' => 1, 'task_id' => 1, 'user_id' => $supervisorId, 'body' => '@Rina tolong pastikan berat bersih sama dengan invoice terbaru ya.', 'created_at' => $at('-1 days 13:20')],
            ['id' => 2, 'task_id' => 4, 'user_id' => 3, 'body' => 'Draft B/L sudah saya unggah sebagai bukti pengerjaan, mohon dicek @Budi.', 'created_at' => $at('-3 hours')],
        ];

        $data['task_attachments'][] = self::seedProofFile($supervisorId);

        $data['notifications'] = [
            self::notification(2, 'task_assigned', 2, $supervisorId, 'Budi memberikan tugas baru: Cek dokumen PEB order #EXP-112', $at('-2 hours')),
            self::notification(2, 'mentioned', 1, $supervisorId, 'Budi menyebut Anda pada tugas Revisi Packing List CV Jati', $at('-1 days 13:20')),
            self::notification(3, 'task_assigned', 3, $supervisorId, 'Budi memberikan tugas baru: Booking kapal tujuan Busan', $at('-3 days')),
            self::notification($supervisorId, 'status_changed', 4, 3, 'Dimas mengajukan review: Draft B/L konsolidasi LCL', $at('-3 hours')),
            self::notification($supervisorId, 'mentioned', 4, 3, 'Dimas menyebut Anda pada tugas Draft B/L konsolidasi LCL', $at('-3 hours')),
            self::notification(4, 'status_changed', 5, $supervisorId, 'Tugas Pengajuan PIB bahan baku tekstil disetujui (Completed)', $at('-1 days'), read: true),
        ];
        foreach (['task_activities', 'notifications'] as $table) {
            foreach ($data[$table] as $i => $row) {
                $data[$table][$i] = ['id' => $i + 1, ...$row];
            }
        }

        $data['_sequence'] = [];
        foreach (DemoStore::TABLES as $table) {
            $data['_sequence'][$table] = collect($data[$table])->max('id') ?? 0;
        }
        $data['_seeded_at'] = $now->format('Y-m-d H:i:s');

        return $data;
    }

    private static function activity(int $userId, int $taskId, ?string $from, ?string $to, ?string $note, string $at): array
    {
        return ['task_id' => $taskId, 'user_id' => $userId, 'from_status' => $from, 'to_status' => $to, 'note' => $note, 'created_at' => $at];
    }

    private static function notification(int $userId, string $type, int $taskId, int $actorId, string $message, string $at, bool $read = false): array
    {
        return [
            'user_id' => $userId,
            'type' => $type,
            'data' => ['task_id' => $taskId, 'actor_id' => $actorId, 'message' => $message],
            'read_at' => $read ? $at : null,
            'created_at' => $at,
        ];
    }

    /** Bukti pengerjaan contoh (PDF kecil) untuk tugas "Draft B/L konsolidasi LCL" */
    private static function seedProofFile(int $supervisorId): array
    {
        $disk = Storage::disk(config('kms.uploads.disk'));
        $dir = config('kms.uploads.directory');
        $disk->deleteDirectory($dir);

        $path = $dir.'/4/draft-bl-konsolidasi-lcl.pdf';
        $disk->put($path, self::minimalPdf('Draft B/L konsolidasi LCL - contoh bukti pengerjaan'));

        return ['id' => 1, 'task_id' => 4, 'uploaded_by' => 3, 'file_name' => 'Draft-BL-konsolidasi-LCL.pdf', 'file_path' => $path, 'kind' => 'proof', 'size' => $disk->size($path), 'created_at' => now()->subHours(3)->format('Y-m-d H:i:s')];
    }

    private static function minimalPdf(string $text): string
    {
        $stream = "BT /F1 16 Tf 60 760 Td ({$text}) Tj ET";
        $objects = [
            '<< /Type /Catalog /Pages 2 0 R >>',
            '<< /Type /Pages /Kids [3 0 R] /Count 1 >>',
            '<< /Type /Page /Parent 2 0 R /MediaBox [0 0 595 842] /Contents 4 0 R /Resources << /Font << /F1 5 0 R >> >> >>',
            '<< /Length '.strlen($stream)." >>\nstream\n{$stream}\nendstream",
            '<< /Type /Font /Subtype /Type1 /BaseFont /Helvetica >>',
        ];

        $pdf = "%PDF-1.4\n";
        $offsets = [];
        foreach ($objects as $i => $object) {
            $offsets[] = strlen($pdf);
            $pdf .= ($i + 1)." 0 obj\n{$object}\nendobj\n";
        }

        $xref = strlen($pdf);
        $pdf .= 'xref
0 '.(count($objects) + 1)."\n0000000000 65535 f \n";
        foreach ($offsets as $offset) {
            $pdf .= sprintf("%010d 00000 n \n", $offset);
        }

        return $pdf.'trailer << /Size '.(count($objects) + 1)." /Root 1 0 R >>\nstartxref\n{$xref}\n%%EOF";
    }
}
