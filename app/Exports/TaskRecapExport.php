<?php

namespace App\Exports;

use Maatwebsite\Excel\Concerns\FromArray;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Rekap tugas per periode untuk diunduh Supervisor (F-16) */
class TaskRecapExport implements FromArray, ShouldAutoSize, WithHeadings, WithStyles, WithTitle
{
    public function __construct(private readonly array $report) {}

    public function array(): array
    {
        return $this->report['tasks']->values()->map(fn ($t, $i) => [
            $i + 1,
            $t['title'],
            $t['category'],
            $t['assignees']->pluck('name')->implode(', '),
            $t['priority']->label(),
            $t['status']->label(),
            $t['due']?->format('d/m/Y'),
            $t['is_overdue'] ? 'Terlambat' : '',
            $t['creator']?->name,
        ])->all();
    }

    public function headings(): array
    {
        return ['No', 'Judul', 'Kategori', 'Penerima', 'Prioritas', 'Status', 'Tenggat', 'Keterangan', 'Dibuat oleh'];
    }

    public function styles(Worksheet $sheet): ?array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Rekap '.$this->report['from']->format('d-m-Y').' sd '.$this->report['to']->format('d-m-Y');
    }
}
