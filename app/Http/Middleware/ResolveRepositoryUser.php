<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pengaman Modul Kodifikasi: hanya akun aktif pada tabel users yang boleh mengakses
 * repositori pengetahuan (uploaded_by/author_id selalu merujuk akun yang valid).
 */
class ResolveRepositoryUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        abort_unless(
            $user instanceof User && $user->is_active,
            403,
            'Akun Anda belum terdaftar atau tidak aktif di database repositori pengetahuan. Hubungi Admin.',
        );

        return $next($request);
    }
}
