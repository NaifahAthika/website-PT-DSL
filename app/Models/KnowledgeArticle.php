<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\BelongsToMany;
use Illuminate\Database\Eloquent\Relations\HasMany;
use Illuminate\Validation\Rule;

/**
 * Artikel pengetahuan dengan templat kodifikasi (F-06) dan alur verifikasi (F-07, F-08).
 * Status mengikuti draft skripsi §3.5.3: Draf, Menunggu Verifikasi, Revisi, Terbit, Ditolak.
 */
#[Fillable([
    'category_id', 'author_id', 'verified_by', 'title', 'type', 'summary', 'content',
    'problem_solution', 'status', 'review_note', 'view_count', 'published_at',
])]
class KnowledgeArticle extends Model
{
    public const STATUS_DRAF = 'draf';

    public const STATUS_MENUNGGU = 'menunggu_verifikasi';

    public const STATUS_REVISI = 'revisi';

    public const STATUS_TERBIT = 'terbit';

    public const STATUS_DITOLAK = 'ditolak';

    public const STATUS_LABELS = [
        self::STATUS_DRAF => 'Draf',
        self::STATUS_MENUNGGU => 'Menunggu Verifikasi',
        self::STATUS_REVISI => 'Revisi',
        self::STATUS_TERBIT => 'Terbit',
        self::STATUS_DITOLAK => 'Ditolak',
    ];

    protected $attributes = [
        'status' => self::STATUS_DRAF,
        'view_count' => 0,
    ];

    protected function casts(): array
    {
        return [
            'view_count' => 'integer',
            'published_at' => 'datetime',
        ];
    }

    public function statusLabel(): string
    {
        return self::STATUS_LABELS[$this->status] ?? $this->status;
    }

    /** Ringkasan dan Isi/Langkah Kerja wajib terisi sebelum diajukan atau diterbitkan */
    public function isComplete(): bool
    {
        return filled($this->summary) && filled($this->content);
    }

    /** Hanya artikel berstatus Terbit (yang boleh dibaca semua pegawai dan ditautkan ke tugas) */
    #[Scope]
    protected function published(Builder $query): void
    {
        $query->where('status', self::STATUS_TERBIT);
    }

    /** Aturan parameter pencarian & filter (F-09); parameter yang tidak valid diabaikan */
    public static function filterRules(): array
    {
        return [
            'q' => ['nullable', 'string', 'max:100'],
            'kategori' => ['nullable', 'integer'],
            'jenis' => ['nullable', Rule::in(config('kodifikasi.article_types'))],
            'tag' => ['nullable', 'string', 'max:50'],
            'status' => ['nullable', Rule::in(array_keys(self::STATUS_LABELS))],
            'dari' => ['nullable', 'date_format:Y-m-d'],
            'sampai' => ['nullable', 'date_format:Y-m-d'],
        ];
    }

    /**
     * Pencarian & filter (F-09): kata kunci pada judul, templat, dan tag; kategori (termasuk
     * sub-kategori); jenis; tag; status; rentang tanggal pembaruan. Semua lewat query binding.
     */
    #[Scope]
    protected function filter(Builder $query, array $filters): void
    {
        $query
            ->when($filters['q'] ?? null, function ($q, $term) {
                $like = '%'.addcslashes($term, '%_\\').'%';
                $q->where(fn ($w) => $w->where('title', 'like', $like)
                    ->orWhere('summary', 'like', $like)
                    ->orWhere('content', 'like', $like)
                    ->orWhere('problem_solution', 'like', $like)
                    ->orWhereHas('tags', fn ($t) => $t->where('name', 'like', $like)));
            })
            ->when($filters['kategori'] ?? null, fn ($q, $id) => $q->whereIn('category_id', fn ($sub) => $sub
                ->select('id')->from('categories')->where('id', $id)->orWhere('parent_id', $id)))
            ->when($filters['jenis'] ?? null, fn ($q, $type) => $q->where('type', $type))
            ->when($filters['tag'] ?? null, fn ($q, $tag) => $q->whereHas('tags', fn ($t) => $t->whereRaw('lower(name) = ?', [mb_strtolower($tag)])))
            ->when($filters['status'] ?? null, fn ($q, $status) => $q->where('status', $status))
            ->when($filters['dari'] ?? null, fn ($q, $date) => $q->whereDate('updated_at', '>=', $date))
            ->when($filters['sampai'] ?? null, fn ($q, $date) => $q->whereDate('updated_at', '<=', $date));
    }

    public function category(): BelongsTo
    {
        return $this->belongsTo(Category::class);
    }

    public function author(): BelongsTo
    {
        return $this->belongsTo(User::class, 'author_id');
    }

    public function verifier(): BelongsTo
    {
        return $this->belongsTo(User::class, 'verified_by');
    }

    public function tags(): BelongsToMany
    {
        return $this->belongsToMany(Tag::class, 'article_tag', 'article_id', 'tag_id');
    }

    /** Dokumen Terkait dari arsip */
    public function documents(): BelongsToMany
    {
        return $this->belongsToMany(Document::class, 'article_document', 'article_id', 'document_id');
    }

    public function feedbacks(): HasMany
    {
        return $this->hasMany(Feedback::class, 'article_id');
    }
}
