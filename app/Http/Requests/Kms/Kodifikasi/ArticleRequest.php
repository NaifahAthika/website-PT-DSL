<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;

/**
 * Validasi templat kodifikasi artikel (F-06, draft Tabel 3.5).
 * Isi boleh belum lengkap selama Draf; kelengkapan dicek saat diajukan/diterbitkan.
 * Penulis, verifikator, status, dan tanggal terbit TIDAK diterima dari request.
 */
class ArticleRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    /** "PEB, HS,  peb" → ['PEB', 'HS'] (rapikan spasi, buang duplikat tanpa membedakan huruf besar/kecil) */
    protected function prepareForValidation(): void
    {
        $tags = $this->input('tags');
        $tags = is_array($tags) ? $tags : explode(',', (string) $tags);

        $this->merge([
            'tags' => collect($tags)
                ->map(fn ($tag) => Str::squish((string) $tag))
                ->filter()
                ->unique(fn ($tag) => mb_strtolower($tag))
                ->values()
                ->all(),
        ]);
    }

    public function rules(): array
    {
        return [
            'title' => ['required', 'string', 'max:200'],
            'type' => ['required', Rule::in(config('kodifikasi.article_types'))],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'summary' => ['nullable', 'string', 'max:1000'],
            'content' => ['nullable', 'string', 'max:20000'],
            'problem_solution' => ['nullable', 'string', 'max:10000'],
            'tags' => ['array', 'max:10'],
            'tags.*' => ['string', 'max:50'],
            'document_ids' => ['nullable', 'array', 'max:10'],
            'document_ids.*' => ['integer', 'distinct', Rule::exists('documents', 'id')],
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'type' => 'jenis pengetahuan', 'category_id' => 'kategori',
            'summary' => 'ringkasan', 'content' => 'isi/langkah kerja', 'problem_solution' => 'kendala dan solusi',
            'tags' => 'tag', 'tags.*' => 'tag', 'document_ids' => 'dokumen terkait', 'document_ids.*' => 'dokumen terkait',
        ];
    }
}
