<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use Illuminate\Foundation\Http\FormRequest;

/** Validasi Unggah Versi Baru (F-05): berkas revisi + catatan perubahan wajib (Gbr 3.10). */
class DocumentVersionRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    public function rules(): array
    {
        $uploads = config('kodifikasi.uploads');

        return [
            'file' => ['required', 'file', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
            'change_note' => ['required', 'string', 'max:500'],
        ];
    }

    public function attributes(): array
    {
        return ['file' => 'berkas', 'change_note' => 'catatan perubahan'];
    }
}
