<?php

namespace App\Exports\Kodifikasi;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStrictNullComparison;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/**
 * Rekap dokumen & artikel per kategori induk (F-14). WithStrictNullComparison agar angka 0
 * tetap ditulis 0 (bukan sel kosong).
 */
class RekapPengetahuanExport implements FromArray, ShouldAutoSize, WithHeadings, WithStrictNullComparison, WithStyles, WithTitle
{
    public function __construct(private readonly array $recap, private readonly array $period) {}

    public function array(): array
    {
        $rows = array_map(fn ($r) => [$r['category'], $r['dokumen_baru'], $r['revisi_dokumen'], $r['artikel_terbit'], $r['kontribusi_pegawai']], $this->recap['rows']);
        $t = $this->recap['totals'];

        return [...$rows, ['Total', $t['dokumen_baru'], $t['revisi_dokumen'], $t['artikel_terbit'], $t['kontribusi_pegawai']]];
    }

    public function headings(): array
    {
        return ['Kategori', 'Dokumen Baru', 'Revisi Dokumen', 'Artikel Terbit', 'Kontribusi Pegawai'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]], count($this->recap['rows']) + 2 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Rekap '.$this->period['from']->format('d-m-Y').' sd '.$this->period['to']->format('d-m-Y');
    }
}
