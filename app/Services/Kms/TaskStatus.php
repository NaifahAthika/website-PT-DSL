<?php

namespace App\Services\Kms;

/**
 * Status tugas sesuai alur skripsi:
 * To-Do → In Progress → Under Review → Completed (Under Review → In Progress bila dikembalikan).
 */
enum TaskStatus: string
{
    case Todo = 'todo';
    case InProgress = 'in_progress';
    case UnderReview = 'under_review';
    case Completed = 'completed';

    public function label(): string
    {
        return match ($this) {
            self::Todo => 'To-Do',
            self::InProgress => 'In Progress',
            self::UnderReview => 'Under Review',
            self::Completed => 'Completed',
        };
    }

    /** Kelas badge: To-Do abu-abu, In Progress biru, Under Review kuning, Completed hijau */
    public function badge(): string
    {
        return match ($this) {
            self::Todo => 'bg-slate-100 text-slate-700 ring-slate-200',
            self::InProgress => 'bg-blue-50 text-blue-700 ring-blue-200',
            self::UnderReview => 'bg-amber-50 text-amber-800 ring-amber-200',
            self::Completed => 'bg-emerald-50 text-emerald-700 ring-emerald-200',
        };
    }

    public function dot(): string
    {
        return match ($this) {
            self::Todo => 'bg-slate-400',
            self::InProgress => 'bg-blue-500',
            self::UnderReview => 'bg-amber-500',
            self::Completed => 'bg-emerald-500',
        };
    }

    public function icon(): string
    {
        return match ($this) {
            self::Todo => 'clipboard',
            self::InProgress => 'play',
            self::UnderReview => 'eye',
            self::Completed => 'check-circle',
        };
    }

    /** Kotak ikon berwarna (kartu ringkasan) */
    public function iconBox(): string
    {
        return match ($this) {
            self::Todo => 'bg-slate-100 text-slate-600',
            self::InProgress => 'bg-blue-50 text-blue-600',
            self::UnderReview => 'bg-amber-50 text-amber-600',
            self::Completed => 'bg-emerald-50 text-emerald-600',
        };
    }

    /** Garis atas kolom kanban */
    public function accent(): string
    {
        return match ($this) {
            self::Todo => 'border-t-slate-400',
            self::InProgress => 'border-t-blue-500',
            self::UnderReview => 'border-t-amber-500',
            self::Completed => 'border-t-emerald-500',
        };
    }

    /** Warna blok di kalender */
    public function chip(): string
    {
        return match ($this) {
            self::Todo => 'bg-slate-100 text-slate-700 border-slate-300',
            self::InProgress => 'bg-blue-50 text-blue-800 border-blue-400',
            self::UnderReview => 'bg-amber-50 text-amber-900 border-amber-400',
            self::Completed => 'bg-emerald-50 text-emerald-800 border-emerald-400',
        };
    }
}
