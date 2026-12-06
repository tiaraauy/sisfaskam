<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Pembatasan akses berbasis peran (NF-04, Tabel 3.11).
 * Pengguna yang tidak berwenang dialihkan ke halaman miliknya (UJI-15).
 */
class CekPeran
{
    public function handle(Request $request, Closure $next, string ...$peran): Response
    {
        $user = $request->user();

        if (! $user || ! $user->punyaPeran(...$peran)) {
            if ($request->expectsJson()) {
                abort(403, 'Akses ditolak.');
            }

            return redirect()->route('beranda')->with('error', 'Akses ditolak: halaman tersebut bukan wewenang peran Anda.');
        }

        return $next($request);
    }
}
