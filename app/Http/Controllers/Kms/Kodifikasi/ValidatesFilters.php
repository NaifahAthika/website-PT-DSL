<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use Illuminate\Http\Request;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Validator;

/**
 * Validasi parameter pencarian/filter (F-09) pada halaman GET: hanya parameter yang lolos
 * aturan yang dipakai; parameter tidak valid diabaikan tanpa mengalihkan halaman.
 */
trait ValidatesFilters
{
    protected function validFilters(Request $request, array $rules): array
    {
        $valid = Validator::make($request->query(), $rules)->valid();

        return array_filter(
            array_map(fn ($v) => is_string($v) ? trim($v) : $v, Arr::only($valid, array_keys($rules))),
            fn ($v) => is_string($v) && $v !== '',
        );
    }
}
