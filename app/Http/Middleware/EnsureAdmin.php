<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Hanya akun dengan role "admin" yang boleh masuk ke halaman /admin. */
class EnsureAdmin
{
    public function handle(Request $request, Closure $next): Response
    {
        if ($request->user()?->role !== 'admin') {
            abort(403, 'Akun ini tidak memiliki akses admin.');
        }

        return $next($request);
    }
}
