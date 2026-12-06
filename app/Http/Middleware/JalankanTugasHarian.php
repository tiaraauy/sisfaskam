<?php

namespace App\Http\Middleware;

use App\Services\PemeliharaanHarian;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Menjalankan pembangkitan tugas preventif & pengingat secara malas (lazy),
 * sehingga fitur F-08/F-04 tetap berjalan meski scheduler/cron tidak diaktifkan.
 */
class JalankanTugasHarian
{
    public function __construct(private PemeliharaanHarian $harian) {}

    public function handle(Request $request, Closure $next): Response
    {
        try {
            $this->harian->jalankanBilaPerlu();
        } catch (\Throwable $e) {
            report($e);
        }

        return $next($request);
    }
}
