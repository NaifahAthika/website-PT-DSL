<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Database\Eloquent\Relations\HasOne;
use Illuminate\Http\UploadedFile;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Storage;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Throwable;

/** Dokumen acuan pada arsip (F-04); berkasnya ada di versi-versinya (F-05). */
#[Fillable(['category_id', 'uploaded_by', 'title', 'doc_type', 'description', 'current_version'])]
class Document extends Model
{
    protected function casts(): array
    {
        return ['current_version' => 'integer'];
    }

    /** Aturan parameter pencarian & filter dokumen (F-09); parameter yang tidak valid diabaikan */
    public static function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'jenis' => ['nullable', Rule::in(config('kodifikasi.doc_types'))],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /** Kata kunci (judul, deskripsi), kategori termasuk sub-kategori, jenis, rentang tanggal pembaruan */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)->orWhere('description', 'like', $like));
            })
            ->when($filters['kategori'] ?? null, fn ($q, $id) => $q->whereIn('category_id', fn ($sub) => $sub
                ->select('id')->from('categories')->where('id', $id)->orWhere('parent_id', $id)))
            ->when($filters['jenis'] ?? null, fn ($q, $type) => $q->where('doc_type', $type))
            ->when($filters['dari'] ?? null, fn ($q, $date) => $q->whereDate('updated_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn ($q, $date) => $q->whereDate('updated_at', '<=', $date));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }

    public function versions(): HasMany
    {
        return $this->hasMany(DocumentVersion::class);
    }

    /**
     * Simpan berkas sebagai versi baru (F-05): versi 1 untuk dokumen baru, berikutnya +1.
     * Versi lama tidak disentuh. Bila penyimpanan ke database gagal, berkas yang sudah
     * terunggah dihapus lagi agar tidak ada berkas yatim.
     */
    public function addVersion(UploadedFile $file, User $by, ?string $note = null): DocumentVersion
    {
        $disk = config('kodifikasi.uploads.disk');
        $path = $file->store(config('kodifikasi.uploads.directory').'/'.$this->id, $disk);

        try {
            return DB::transaction(function () use ($file, $by, $note, $path) {
                static::whereKey($this->id)->lockForUpdate()->first(); // cegah dua unggahan bersamaan mendapat nomor sama
                $number = (int) $this->versions()->max('version_number') + 1;

                $version = $this->versions()->create([
                    'uploaded_by' => $by->id,
                    'version_number' => $number,
                    'file_path' => $path,
                    'original_name' => Str::limit(basename(str_replace('\\', '/', $file->getClientOriginalName())), 250, ''),
                    'mime_type' => (string) $file->getMimeType(),
                    'size' => (int) $file->getSize(),
                    'change_note' => $note,
                ]);

                $this->update(['current_version' => $number]);

                return $version;
            });
        } catch (Throwable $e) {
            Storage::disk($disk)->delete($path);

            throw $e;
        }
    }

    /** Versi aktif = versi dengan nomor terbesar */
    public function currentVersion(): HasOne
    {
        return $this->hasOne(DocumentVersion::class)->latestOfMany('version_number');
    }

    /** Artikel yang mencantumkan dokumen ini sebagai Dokumen Terkait */
    public function articles(): BelongsToMany
    {
        return $this->belongsToMany(KnowledgeArticle::class, 'article_document', 'document_id', 'article_id');
    }
}
