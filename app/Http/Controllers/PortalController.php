<?php

namespace App\Http\Controllers;

use Illuminate\Contracts\View\View;

/**
 * Halaman pilih portal setelah login: KMS Kodifikasi atau KMS Personalisasi.
 */
class PortalController extends Controller
{
    public function index(): View
    {
        return view('portal.index');
    }
}
