<?php

use Illuminate\Foundation\Application;
use Illuminate\Foundation\Configuration\Exceptions;
use Illuminate\Foundation\Configuration\Middleware;
use Illuminate\Http\Request;

return Application::configure(basePath: dirname(__DIR__))
    ->withRouting(
        web: __DIR__.'/../routes/web.php',
        api: __DIR__.'/../routes/api.php',
        commands: __DIR__.'/../routes/console.php',
        health: '/up',
    )
    ->withMiddleware(function (Middleware $middleware): void {
        // nginx (TLS) meneruskan ke Apache lewat loopback; tanpa ini URL dan cookie secure terbaca http
        $middleware->trustProxies(at: ['127.0.0.1', '::1']);

        $middleware->alias([
            'kasir' => \App\Http\Middleware\EnsureKasir::class,
            'kasir.web' => \App\Http\Middleware\KasirWebAktif::class,
        ]);

        // tamu di API tidak pernah di-redirect (handler menjawab 401 JSON); tanpa ini middleware auth menghitung
        // route('login') yang tidak ada dan /api/* tanpa header Accept JSON jadi 500. Tamu web lain ke login panel.
        $middleware->redirectGuestsTo(fn (Request $request): ?string => $request->is('api/*') ? null : url('/admin/login'));

        // X-Robots-Tag untuk keranjang, checkout, pesanan, kasir, soundbox, dan panel admin; header Link preload
        // (CSS, JS, font) yang juga dipakai Cloudflare Early Hints
        $middleware->web(append: [
            \App\Http\Middleware\NoIndexPrivatePaths::class,
            \App\Http\Middleware\AddPreloadLinks::class,
            \App\Http\Middleware\CatatPerangkatPush::class,
        ]);

        // token push FCM diset app Android di WebView-nya (App\Support\PerangkatPush), bukan oleh Laravel, jadi tidak
        // terenkripsi; tanpa pengecualian ini EncryptCookies membuangnya
        $middleware->encryptCookies(except: [\App\Support\PerangkatPush::COOKIE]);

        // webhook Midtrans dan API perangkat soundbox tidak membawa token CSRF
        $middleware->preventRequestForgery(except: [
            'payment/midtrans/notification',
            'soundbox/api/*',
        ]);
    })
    ->withExceptions(function (Exceptions $exceptions): void {
        $exceptions->shouldRenderJsonWhen(
            fn (Request $request) => $request->is('api/*') || $request->is('soundbox/api/*') || $request->expectsJson(),
        );
    })->create();
