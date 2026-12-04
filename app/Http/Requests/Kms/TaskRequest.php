<?php

namespace App\Http\Requests\Kms;

use App\Services\Kms\Directory;
use App\Services\Kms\TaskPriority;
use App\Services\Kms\TaskService;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/** Validasi form Tugas Baru / Ubah Tugas (F-03, F-04, F-05, NF-04). */
class TaskRequest extends FormRequest
{
    public function authorize(): bool
    {
        return (bool) $this->user()?->isSupervisor();
    }

    public function rules(): array
    {
        $directory = app(Directory::class);
        $uploads = config('kms.uploads');

        // Penerima yang sudah ada tetap sah saat mengubah tugas walau akunnya kini nonaktif
        $assignable = $directory->assignablePegawai()->pluck('id')
            ->merge($this->route('task') ? (app(TaskService::class)->find((int) $this->route('task'))['assignee_ids'] ?? []) : [])
            ->all();

        return [
            'title' => ['required', 'string', 'max:150'],
            'instruction' => ['nullable', 'string', 'max:5000'],
            'category_id' => ['required', Rule::in($directory->categories()->pluck('id')->all())],
            'priority' => ['required', Rule::enum(TaskPriority::class)],
            'due_date' => ['required', 'date_format:Y-m-d', ...($this->isMethod('POST') ? ['after_or_equal:today'] : [])],
            'assignees' => ['required', 'array', 'min:1'],
            'assignees.*' => ['integer', Rule::in($assignable)],
            'sop_ids' => ['nullable', 'array'],
            'sop_ids.*' => ['integer', Rule::in($directory->sopArticles()->pluck('id')->all())],
            'files' => ['nullable', 'array', 'max:5'],
            'files.*' => ['file', 'mimes:'.implode(',', $uploads['mimes']), 'max:'.$uploads['max_kb']],
        ];
    }

    public function messages(): array
    {
        return [
            'title.required' => 'Judul wajib diisi.',
            'assignees.required' => 'Pilih minimal satu penerima tugas.',
            'due_date.after_or_equal' => 'Tenggat tidak boleh sebelum hari ini.',
        ];
    }

    public function attributes(): array
    {
        return [
            'title' => 'judul', 'instruction' => 'instruksi', 'category_id' => 'kategori', 'priority' => 'prioritas',
            'due_date' => 'tenggat', 'assignees' => 'penerima tugas', 'assignees.*' => 'penerima tugas',
            'sop_ids.*' => 'panduan kerja (SOP)', 'files' => 'berkas acuan', 'files.*' => 'berkas acuan',
        ];
    }
}
