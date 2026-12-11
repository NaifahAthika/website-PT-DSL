<?php

namespace App\Http\Controllers\Kms\Kodifikasi;

use App\Http\Controllers\Controller;
use Illuminate\Http\RedirectResponse;
use Illuminate\Http\Request;
use Illuminate\Support\Arr;

/**
 * Kontribusi Saya (F-07, UC-05, Gbr 3.21) kini menjadi tab "Artikel Saya" di halaman Artikel Pengetahuan
 * (ArtikelController@index). URL lama tetap berlaku dan dialihkan beserta filternya.
 */
class KontribusiController extends Controller
{
    public function index(Request $request): RedirectResponse
    {
        return to_route('kms.kodifikasi.artikel.index', ['tab' => 'saya', ...Arr::only($request->query(), ['q', 'status'])]);
    }
}
