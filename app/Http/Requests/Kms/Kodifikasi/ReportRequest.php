<?php

namespace App\Http\Requests\Kms\Kodifikasi;

use Carbon\CarbonImmutable;
use Illuminate\Foundation\Http\FormRequest;
use Illuminate\Validation\Rule;

/**
 * Parameter laporan rekapitulasi (F-14, Gbr 3.26): jenis laporan dan periode.
 * Default: bulan berjalan. Tanggal awal tidak boleh melewati tanggal akhir.
 */
class ReportRequest extends FormRequest
{
    public const TYPES = [
        'rekap' => 'Rekap Dokumen dan Artikel',
        'aktivitas' => 'Aktivitas Pengelolaan Pengetahuan',
    ];

    /** Bila tidak valid, kembali ke halaman Laporan (bukan ke URL ekspor) */
    protected $redirectRoute = 'kms.kodifikasi.laporan.index';

    public function authorize(): bool
    {
        return true; // dicek oleh policy pada rute
    }

    protected function prepareForValidation(): void
    {
        $this->merge([
            'jenis' => $this->query('jenis', 'rekap'),
            'dari' => $this->query('dari', now()->startOfMonth()->toDateString()),
            'sampai' => $this->query('sampai', now()->endOfMonth()->toDateString()),
        ]);
    }

    public function rules(): array
    {
        return [
            'jenis' => ['required', Rule::in(array_keys(self::TYPES))],
            'dari' => ['required', 'date_format:Y-m-d'],
            'sampai' => ['required', 'date_format:Y-m-d', 'after_or_equal:dari'],
        ];
    }

    public function messages(): array
    {
        return ['sampai.after_or_equal' => 'Tanggal akhir harus sama dengan atau setelah tanggal awal.'];
    }

    public function attributes(): array
    {
        return ['jenis' => 'jenis laporan', 'dari' => 'dari tanggal', 'sampai' => 'sampai tanggal'];
    }

    /** @return array{type: string, from: CarbonImmutable, to: CarbonImmutable} */
    public function period(): array
    {
        return [
            'type' => $this->validated('jenis'),
            'from' => CarbonImmutable::createFromFormat('Y-m-d', $this->validated('dari'))->startOfDay(),
            'to' => CarbonImmutable::createFromFormat('Y-m-d', $this->validated('sampai'))->endOfDay(),
        ];
    }
}
