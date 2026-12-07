<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya akun dengan role "kasir" yang boleh masuk ke halaman /kasir. */
class EnsureKasir
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'kasir') {
            abort(403, 'Akun ini tidak memiliki akses kasir.');
        }

        return $next($request);
    }
}
