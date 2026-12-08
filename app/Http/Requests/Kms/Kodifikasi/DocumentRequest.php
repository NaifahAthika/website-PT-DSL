<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Validasi Unggah Dokumen (POST, wajib berkas) dan Ubah Dokumen (PUT, metadata saja) — F-04, NF-05.
 * Berkas baru pada dokumen lama diunggah sebagai versi baru (DocumentVersionRequest).
 */
class DocumentRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    public function rules(): array
    {
        $uploads = config('kodifikasi.uploads');

        return [
            'title' => ['required', 'string', 'max:200'],
            'doc_type' => ['required', Rule::in(config('kodifikasi.doc_types'))],
            'category_id' => ['required', 'integer', Rule::exists('categories', 'id')],
            'description' => ['nullable', 'string', 'max:2000'],
            ...($this->isMethod('POST') ? [
                'file' => ['required', 'file', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
                'change_note' => ['nullable', 'string', 'max:500'],
            ] : []),
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul dokumen', 'doc_type' => 'jenis dokumen', 'category_id' => 'kategori',
            'description' => 'deskripsi', 'file' => 'berkas', 'change_note' => 'catatan versi',
        ];
    }
}
