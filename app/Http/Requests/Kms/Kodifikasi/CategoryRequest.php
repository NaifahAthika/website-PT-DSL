<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use App\Models\Category;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Support\Str;
use Illuminate\Validation\Rule;
use Illuminate\Validation\Validator;

/**
 * Validasi Kelola Kategori (F-03). Struktur maksimal dua tingkat:
 * induk harus kategori akar, dan kategori yang sudah punya sub-kategori tidak boleh
 * dijadikan sub-kategori. Dengan aturan ini siklus parent tidak mungkin terjadi.
 * Slug dibuat otomatis dari nama dan harus unik.
 */
class CategoryRequest extends FormRequest
{
    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    protected function prepareForValidation(): void
    {
        $this->merge(['slug' => Str::slug((string) $this->input('name'))]);
    }

    public function rules(): array
    {
        $category = $this->route('category');

        return [
            'name' => ['required', 'string', 'max:100'],
            'slug' => ['required', 'max:120', Rule::unique('categories', 'slug')->ignore($category)],
            'parent_id' => [
                'nullable', 'integer',
                Rule::exists('categories', 'id')->whereNull('parent_id'),
                ...($category ? [Rule::notIn([$category->id])] : []),
            ],
            'description' => ['nullable', 'string', 'max:500'],
        ];
    }

    public function after(): array
    {
        return [function (Validator $validator) {
            $category = $this->route('category');

            if ($category instanceof Category && $this->filled('parent_id') && $category->children()->exists()) {
                $validator->errors()->add('parent_id', 'Kategori yang memiliki sub-kategori tidak dapat dijadikan sub-kategori (maksimal dua tingkat).');
            }
        }];
    }

    public function messages(): array
    {
        return [
            'slug.unique' => 'Nama kategori sudah digunakan.',
            'slug.required' => 'Nama kategori harus mengandung huruf atau angka.',
            'parent_id.exists' => 'Kategori induk harus kategori tingkat pertama (maksimal dua tingkat).',
            'parent_id.not_in' => 'Kategori tidak dapat menjadi induk dirinya sendiri.',
        ];
    }

    public function attributes(): array
    {
        return ['name' => 'nama kategori', 'parent_id' => 'kategori induk', 'description' => 'deskripsi'];
    }
}
