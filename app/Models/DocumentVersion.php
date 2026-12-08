<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;

/** Satu versi berkas dokumen (F-05). Versi lama tidak diubah. */
#[Fillable(['document_id', 'uploaded_by', 'version_number', 'file_path', 'original_name', 'mime_type', 'size', 'change_note'])]
class DocumentVersion extends Model
{
    protected function casts(): array
    {
        return [
            'version_number' => 'integer',
            'size' => 'integer',
        ];
    }

    public function document(): BelongsTo
    {
        return $this->belongsTo(Document::class);
    }

    public function uploader(): BelongsTo
    {
        return $this->belongsTo(User::class, 'uploaded_by');
    }
}
