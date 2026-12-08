<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Table;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/**
 * Umpan balik artikel (F-11): satu per pengguna per artikel (unik), rating 1–5.
 * Nama tabel ditulis eksplisit karena Laravel menganggap "feedback" tidak berbentuk jamak.
 */
#[Table('feedbacks')]
#[Fillable(['article_id', 'user_id', 'rating', 'comment'])]
class Feedback extends Model
{
    protected function casts(): array
    {
        return ['rating' => 'integer'];
    }

    public function article(): BelongsTo
    {
        return $this->belongsTo(KnowledgeArticle::class, 'article_id');
    }

    public function user(): BelongsTo
    {
        return $this->belongsTo(User::class);
    }
}
