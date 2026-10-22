<?php

namespace App\Http\Middleware;

use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Layar kasir web (/kasir) hanya hidup kalau Pengaturan Toko "Kasir lewat web" dinyalakan. Owner 22 Okt 2026: kasir
 * nantinya lewat app saja, route web dimatikan tanpa menghapus code-nya. Mati = 404, sama dengan halaman yang tidak ada.
 */
class KasirWebAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        abort_unless((bool) Settings::get('kasir.web_enabled', false), 404);

        return $next($request);
    }
}
