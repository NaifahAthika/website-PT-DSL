<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Attributes\Scope;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Model;

/** Istilah ekspor-impor (F-10). */
#[Fillable(['term', 'definition'])]
class Glossary extends Model
{
    /** Pencarian pada istilah dan definisi (F-09) */
    #[Scope]
    protected function search(Builder $query, ?string $term): void
    {
        $query->when($term, function ($q, $term) {
            $like = '%'.addcslashes($term, '%_\\').'%';
            $q->where(fn ($w) => $w->where('term', 'like', $like)->orWhere('definition', 'like', $like));
        });
    }

    /** Penelusuran berdasarkan huruf awal (Gbr 3.20) */
    #[Scope]
    protected function startingWith(Builder $query, ?string $letter): void
    {
        $query->when($letter, fn ($q, $letter) => $q->where('term', 'like', $letter.'%'));
    }
}
