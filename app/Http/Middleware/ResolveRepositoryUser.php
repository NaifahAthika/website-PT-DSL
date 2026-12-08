<?php

namespace App\Http\Middleware;

use App\Models\User;
use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Auth;
use Symfony\Component\HttpFoundation\Response;

/**
 * Jembatan identitas Modul Kodifikasi selama login masih memakai akun placeholder JSON (kms-demo).
 *
 * ID akun JSON tidak sama dengan ID tabel users MySQL, sehingga tidak boleh dipakai sebagai
 * foreign key. Middleware ini mencari akun MySQL dengan EMAIL yang sama (email unik di kedua
 * sumber) lalu memakainya untuk request ini, sehingga uploaded_by/author_id selalu valid.
 * Akun yang belum terdaftar atau nonaktif ditolak (403).
 *
 * Setelah autentikasi pindah ke Eloquent, middleware ini hanya memeriksa is_active.
 */
class ResolveRepositoryUser
{
    public function handle(Request $request, Closure $next): Response
    {
        $user = $request->user();

        if ($user && ! $user instanceof User) {
            $user = User::where('email', mb_strtolower(trim((string) $user->email)))->first();
        }

        abort_unless(
            $user instanceof User && $user->is_active,
            403,
            'Akun Anda belum terdaftar atau tidak aktif di database repositori pengetahuan. Hubungi Admin.',
        );

        Auth::setUser($user);

        return $next($request);
    }
}
