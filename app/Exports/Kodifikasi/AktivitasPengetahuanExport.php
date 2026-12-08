<?php

namespace App\Exports\Kodifikasi;

use App\Models\ActivityLog;
use App\Models\User;
use Illuminate\Database\Eloquent\Builder;
use Maatwebsite\Excel\Concerns\FromQuery;
use Maatwebsite\Excel\Concerns\ShouldAutoSize;
use Maatwebsite\Excel\Concerns\WithHeadings;
use Maatwebsite\Excel\Concerns\WithMapping;
use Maatwebsite\Excel\Concerns\WithStyles;
use Maatwebsite\Excel\Concerns\WithTitle;
use PhpOffice\PhpSpreadsheet\Worksheet\Worksheet;

/** Log aktivitas pengelolaan pengetahuan dalam periode (F-14, NF-06); dibaca bertahap (FromQuery). */
class AktivitasPengetahuanExport implements FromQuery, ShouldAutoSize, WithHeadings, WithMapping, WithStyles, WithTitle
{
    public function __construct(private readonly Builder $query, private readonly array $period) {}

    public function query(): Builder
    {
        return $this->query;
    }

    /** @param  ActivityLog  $log */
    public function map($log): array
    {
        return [
            $log->created_at->format('d/m/Y H:i'),
            $log->user?->name ?? '-',
            $log->user instanceof User ? $log->user->roleLabel() : '-',
            $log->actionLabel(),
            $log->description,
        ];
    }

    public function headings(): array
    {
        return ['Waktu', 'Pengguna', 'Peran', 'Aktivitas', 'Keterangan'];
    }

    public function styles(Worksheet $sheet): array
    {
        return [1 => ['font' => ['bold' => true]]];
    }

    public function title(): string
    {
        return 'Aktivitas '.$this->period['from']->format('d-m-Y').' sd '.$this->period['to']->format('d-m-Y');
    }
}
