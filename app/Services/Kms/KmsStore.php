<?php

namespace App\Services\Kms;

use Illuminate\Support\Collection;
use Illuminate\Support\Facades\DB;

/**
 * Akses tabel modul KMS Personalisasi (MySQL) dengan baris berupa array.
 *
 * Pengganti database placeholder JSON (DemoStore): API-nya sengaja dibuat sama
 * (table, find, insert, update, delete, deleteWhere, transaction) sehingga
 * TaskService, NotificationService, dan view tidak perlu ditulis ulang.
 * Kolom JSON (task_blocks.content, notifications.data) otomatis di-encode/decode.
 */
class KmsStore
{
    /** Tabel pivot tanpa kolom id */
    private const PIVOTS = ['task_assignees', 'task_knowledge_links'];

    private const JSON_COLUMNS = [
        'task_blocks' => ['content'],
        'notifications' => ['data'],
    ];

    /* ----------------------------------------------------------------- baca */

    public function table(string $table): Collection
    {
        $query = DB::table($table);

        if (! $this->isPivot($table)) {
            $query->orderBy('id');
        }

        return $query->get()->map(fn ($row) => $this->decode($table, (array) $row));
    }

    public function find(string $table, int|string|null $id): ?array
    {
        if ($id === null) {
            return null;
        }

        $row = DB::table($table)->where('id', (int) $id)->first();

        return $row ? $this->decode($table, (array) $row) : null;
    }

    /* ------------------------------------------------------------- tulis */

    /** Jalankan perubahan secara atomik (transaksi database) */
    public function transaction(callable $callback): mixed
    {
        return DB::transaction(fn () => $callback($this));
    }

    public function insert(string $table, array $row): array
    {
        if ($this->isPivot($table)) {
            DB::table($table)->insert($this->encode($table, $row));

            return $row;
        }

        $id = DB::table($table)->insertGetId($this->encode($table, $row));

        return ['id' => $id] + $row;
    }

    public function update(string $table, int $id, array $changes): ?array
    {
        DB::table($table)->where('id', $id)->update($this->encode($table, $changes));

        return $this->find($table, $id);
    }

    /** Hapus baris yang memenuhi $match(row) → jumlah baris terhapus */
    public function deleteWhere(string $table, callable $match): int
    {
        $rows = $this->table($table)->filter(fn ($row) => $match($row));

        if ($rows->isEmpty()) {
            return 0;
        }

        if (! $this->isPivot($table)) {
            return DB::table($table)->whereIn('id', $rows->pluck('id'))->delete();
        }

        return $rows->sum(fn ($row) => DB::table($table)->where($row)->delete());
    }

    public function delete(string $table, int $id): int
    {
        return DB::table($table)->where('id', $id)->delete();
    }

    /* ----------------------------------------------------------- internal */

    private function isPivot(string $table): bool
    {
        return in_array($table, self::PIVOTS, true);
    }

    private function encode(string $table, array $row): array
    {
        foreach (self::JSON_COLUMNS[$table] ?? [] as $column) {
            if (array_key_exists($column, $row) && ! is_string($row[$column])) {
                $row[$column] = json_encode($row[$column], JSON_UNESCAPED_UNICODE);
            }
        }

        return $row;
    }

    private function decode(string $table, array $row): array
    {
        foreach (self::JSON_COLUMNS[$table] ?? [] as $column) {
            if (isset($row[$column]) && is_string($row[$column])) {
                $row[$column] = json_decode($row[$column], true);
            }
        }

        return $row;
    }
}
