<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use App\Models\KnowledgeArticle;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Keputusan verifikasi (F-08, Gbr 3.23): catatan wajib bila meminta revisi atau menolak. */
class ArticleVerificationRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    public function rules(): array
    {
        return [
            'decision' => ['required', Rule::in([
                KnowledgeArticle::STATUS_TERBIT, KnowledgeArticle::STATUS_REVISI, KnowledgeArticle::STATUS_DITOLAK,
            ])],
            'review_note' => [
                Rule::requiredIf(fn () => $this->input('decision') !== KnowledgeArticle::STATUS_TERBIT),
                'nullable', 'string', 'max:2000',
            ],
        ];
    }

    public function messages(): array
    {
        return ['review_note.required' => 'Catatan wajib diisi jika meminta revisi atau menolak artikel.'];
    }

    public function attributes(): array
    {
        return ['decision' => 'keputusan verifikasi', 'review_note' => 'catatan verifikasi'];
    }
}
