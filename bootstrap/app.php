<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // Di Railway aplikasi berada di belakang proxy HTTPS.
        $middleware->trustProxies(at: '*');
        $middleware->alias([
            'peran' => \App\Http\Middleware\CekPeran::class,
            'harian' => \App\Http\Middleware\JalankanTugasHarian::class,
        ]);
        // Pengguna yang belum masuk dialihkan ke halaman masuk akun kampus (UJI-19).
        $middleware->redirectGuestsTo(fn () => route('login'));
        $middleware->redirectUsersTo(fn () => route('beranda'));
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        //
    })->create();
