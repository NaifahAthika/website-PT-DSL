<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\MorphTo;
use Illuminate\Support\Str;

/**
 * Log aktivitas repositori (NF-06). Hanya dicatat, tidak pernah diubah,
 * sehingga tidak memakai updated_at.
 */
#[Fillable(['user_id', 'action', 'subject_type', 'subject_id', 'description'])]
class ActivityLog extends Model
{
    public const UPDATED_AT = null;

    /** Label aktivitas untuk Beranda & laporan aktivitas (F-13, F-14) */
    public const ACTION_LABELS = [
        'category.created' => 'Menambah kategori',
        'category.updated' => 'Mengubah kategori',
        'category.deleted' => 'Menghapus kategori',
        'document.uploaded' => 'Mengunggah dokumen',
        'document.updated' => 'Mengubah dokumen',
        'document.version_added' => 'Mengunggah versi dokumen',
        'document.deleted' => 'Menghapus dokumen',
        'article.created' => 'Menulis artikel',
        'article.updated' => 'Mengubah artikel',
        'article.submitted' => 'Mengajukan artikel',
        'article.published' => 'Menerbitkan artikel',
        'article.revision_requested' => 'Meminta revisi artikel',
        'article.rejected' => 'Menolak artikel',
        'article.deleted' => 'Menghapus artikel',
        'glossary.created' => 'Menambah istilah glosarium',
        'glossary.updated' => 'Mengubah istilah glosarium',
        'glossary.deleted' => 'Menghapus istilah glosarium',
        'feedback.created' => 'Memberi umpan balik',
        'feedback.updated' => 'Memperbarui umpan balik',
    ];

    public function actionLabel(): string
    {
        return self::ACTION_LABELS[$this->action] ?? $this->action;
    }

    /** Catat satu aktivitas; $description menyimpan judul objek agar tetap terbaca setelah objek dihapus */
    public static function record(User $user, string $action, Model $subject, string $description): self
    {
        return self::create([
            'user_id' => $user->id,
            'action' => $action,
            'subject_type' => $subject->getMorphClass(),
            'subject_id' => $subject->getKey(),
            'description' => Str::limit($description, 250),
        ]);
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }

    /** Objek terkait (dokumen, artikel, dsb.); null bila objek sudah dihapus */
    public function subject(): MorphTo
    {
        return $this->morphTo();
    }
}
