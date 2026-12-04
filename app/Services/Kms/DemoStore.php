<?php

namespace App\Services\Kms;

use Illuminate\Support\Collection;
use RuntimeException;

/**
 * "Database placeholder" modul KMS Personalisasi: seluruh tabel disimpan
 * dalam satu berkas JSON. Struktur tabel mengikuti ERD (Tabel 3.9) sehingga
 * kelak mudah dipindahkan ke MySQL (Eloquent + migrasi).
 *
 * Setiap perubahan dijalankan di dalam transaction() yang memegang file lock,
 * jadi aman dipakai beberapa pengguna (Supervisor & Pegawai) bersamaan.
 */
class DemoStore
{
    public const TABLES = [
        'users', 'categories', 'sop_articles', 'tasks', 'task_assignees', 'task_blocks',
        'task_attachments', 'task_knowledge_links', 'task_comments', 'task_activities', 'notifications',
    ];

    /** Tabel pivot tanpa kolom id (sesuai ERD) */
    private const PIVOTS = ['task_assignees', 'task_knowledge_links'];

    private ?array $data = null;

    private int $depth = 0;

    public function __construct(private readonly string $path) {}

    public function path(): string
    {
        return $this->path;
    }

    /* ----------------------------------------------------------------- baca */

    public function table(string $table): Collection
    {
        return collect($this->load()[$table] ?? []);
    }

    public function find(string $table, int|string|null $id): ?array
    {
        if ($id === null) {
            return null;
        }

        return $this->table($table)->firstWhere('id', (int) $id);
    }

    /* ------------------------------------------------------------- tulis */

    /**
     * Jalankan perubahan secara atomik: kunci berkas, baca ulang data terbaru,
     * jalankan $callback, lalu simpan.
     */
    public function transaction(callable $callback): mixed
    {
        if ($this->depth > 0) {
            return $callback($this);
        }

        $this->ensureDirectory();
        $lock = fopen($this->path.'.lock', 'c');
        flock($lock, LOCK_EX);
        $this->depth++;

        try {
            $this->data = null;
            $this->load();
            $result = $callback($this);
            $this->write($this->data);

            return $result;
        } catch (\Throwable $e) {
            $this->data = null; // buang perubahan yang gagal

            throw $e;
        } finally {
            $this->depth--;
            flock($lock, LOCK_UN);
            fclose($lock);
        }
    }

    public function insert(string $table, array $row): array
    {
        return $this->transaction(function () use ($table, $row) {
            if (! in_array($table, self::PIVOTS, true)) {
                $next = ($this->data['_sequence'][$table] ?? 0) + 1;
                $this->data['_sequence'][$table] = $next;
                $row = ['id' => $next] + $row;
            }

            $this->data[$table][] = $row;

            return $row;
        });
    }

    public function update(string $table, int $id, array $changes): ?array
    {
        return $this->transaction(function () use ($table, $id, $changes) {
            foreach ($this->data[$table] ?? [] as $i => $row) {
                if ((int) $row['id'] === $id) {
                    return $this->data[$table][$i] = array_merge($row, $changes);
                }
            }

            return null;
        });
    }

    /** Hapus baris yang memenuhi $match(row) → jumlah baris terhapus */
    public function deleteWhere(string $table, callable $match): int
    {
        return $this->transaction(function () use ($table, $match) {
            $before = count($this->data[$table] ?? []);
            $this->data[$table] = array_values(array_filter($this->data[$table] ?? [], fn ($row) => ! $match($row)));

            return $before - count($this->data[$table]);
        });
    }

    public function delete(string $table, int $id): int
    {
        return $this->deleteWhere($table, fn ($row) => (int) $row['id'] === $id);
    }

    /** Ganti seluruh isi database dengan data awal dari config('kms.seed') */
    public function reset(): void
    {
        $this->ensureDirectory();
        $this->data = DemoSeeder::build();
        $this->write($this->data);
    }

    /* ----------------------------------------------------------- internal */

    private function load(): array
    {
        if ($this->data !== null) {
            return $this->data;
        }

        if (! is_file($this->path)) {
            $this->reset();

            return $this->data;
        }

        $decoded = json_decode((string) file_get_contents($this->path), true);

        if (! is_array($decoded)) {
            throw new RuntimeException("Berkas data KMS rusak: {$this->path}. Jalankan: php artisan kms:reset-demo");
        }

        foreach (self::TABLES as $table) {
            $decoded[$table] ??= [];
        }

        return $this->data = $decoded;
    }

    private function write(array $data): void
    {
        $json = json_encode($data, JSON_PRETTY_PRINT | JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES);
        file_put_contents($this->path, $json, LOCK_EX);
    }

    private function ensureDirectory(): void
    {
        if (! is_dir($dir = dirname($this->path))) {
            mkdir($dir, 0755, true);
        }
    }
}
