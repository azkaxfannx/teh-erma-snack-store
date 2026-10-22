<?php

namespace App\Http\Middleware;

use App\Support\PerangkatPush;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Mencatat HP penerima push notification (App\Support\PerangkatPush) SESUDAH jawaban terkirim, jadi tidak menambah
 * waktu muat halaman. Dipasang di grup web dan di middleware panel Filament (panel tidak memakai grup web).
 */
final class CatatPerangkatPush
{
    public function handle(Request $request, Closure $next): Response
    {
        return $next($request);
    }

    public function terminate(Request $request, Response $response): void
    {
        // halaman yang dibuka saja; request Livewire dan form membawa cookie yang sama dan tidak menambah apa pun
        if ($request->isMethod('GET') && $response->isSuccessful()) {
            PerangkatPush::catat($request);
        }
    }
}
