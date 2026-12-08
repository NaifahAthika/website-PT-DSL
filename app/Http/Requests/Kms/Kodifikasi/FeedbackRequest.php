<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use Illuminate\Foundation\Http\FormRequest;

/** Umpan balik artikel (F-11): penilaian 1–5 wajib, komentar opsional. Pengguna diambil dari login. */
class FeedbackRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    public function rules(): array
    {
        return [
            'rating' => ['required', 'integer', 'between:1,5'],
            'comment' => ['nullable', 'string', 'max:1000'],
        ];
    }

    public function attributes(): array
    {
        return ['rating' => 'penilaian', 'comment' => 'komentar'];
    }
}
