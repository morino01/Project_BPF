<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/** Halaman yang boleh dibuka admin DAN kasir (mis. monitoring stok). */
class EnsureStaff
{
    public function handle(Request $request, Closure $next): Response
    {
        if (! in_array($request->user()?->role, ['kasir', 'admin'], true)) {
            abort(403, 'Akun ini tidak memiliki akses.');
        }

        return $next($request);
    }
}
