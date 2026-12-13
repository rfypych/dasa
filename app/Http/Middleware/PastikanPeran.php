<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

class PastikanPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $pengguna = $request->user();
        if (! $pengguna || ! in_array($pengguna->peran, $peran, true)) {
            abort(403, 'Halaman ini tidak dapat dibuka dengan peran Anda.');
        }

        return $next($request);
    }
}
