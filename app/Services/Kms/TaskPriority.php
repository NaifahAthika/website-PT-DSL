<?php

namespace App\Services\Kms;

enum TaskPriority: string
{
    case Tinggi = 'tinggi';
    case Sedang = 'sedang';
    case Rendah = 'rendah';

    public function label(): string
    {
        return ucfirst($this->value);
    }

    public function badge(): string
    {
        return match ($this) {
            self::Tinggi => 'bg-red-50 text-red-700 ring-red-200',
            self::Sedang => 'bg-orange-50 text-orange-700 ring-orange-200',
            self::Rendah => 'bg-slate-50 text-slate-600 ring-slate-200',
        };
    }

    public function rank(): int
    {
        return match ($this) {
            self::Tinggi => 0,
            self::Sedang => 1,
            self::Rendah => 2,
        };
    }
}
