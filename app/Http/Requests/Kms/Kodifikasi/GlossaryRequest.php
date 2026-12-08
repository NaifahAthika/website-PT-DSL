<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use App\Models\Glossary;
use Closure;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;

/**
 * Validasi istilah glosarium (F-10). Istilah dirapikan spasinya dan harus unik tanpa
 * membedakan huruf besar/kecil ("B/L" = "b/l"), sama di MySQL maupun SQLite.
 */
class GlossaryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'term' => Str::squish((string) $this->input('term')),
            'definition' => trim((string) $this->input('definition')),
        ]);
    }

    public function rules(): array
    {
        $current = $this->route('glossary');

        return [
            'term' => ['required', 'string', 'max:150', function (string $attribute, string $value, Closure $fail) use ($current) {
                $taken = Glossary::whereRaw('lower(term) = ?', [mb_strtolower($value)])
                    ->when($current, fn ($q) => $q->whereKeyNot($current->id))
                    ->exists();

                if ($taken) {
                    $fail('Istilah ini sudah ada di glosarium.');
                }
            }],
            'definition' => ['required', 'string', 'max:2000'],
        ];
    }

    public function attributes(): array
    {
        return ['term' => 'istilah', 'definition' => 'definisi'];
    }
}
