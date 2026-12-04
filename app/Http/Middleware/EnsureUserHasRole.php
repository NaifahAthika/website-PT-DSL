<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Otorisasi berbasis peran (NF-01). Contoh: ->middleware('role:supervisor')
 */
class EnsureUserHasRole
{
    public function handle(Request $request, Closure $next, string ...$roles): Response
    {
        abort_unless(
            $request->user() && in_array($request->user()->role ?? null, $roles, true),
            403,
            'Halaman ini hanya untuk '.implode(' / ', array_map('ucfirst', $roles)).'.',
        );

        return $next($request);
    }
}
