<?php

namespace App\Http\Middleware;

use App\Support\Aplikasi;
use App\Support\Settings;
use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Layar kasir (/kasir) di BROWSER hanya hidup kalau Pengaturan Toko "Kasir lewat web" dinyalakan. Owner 22 Okt 2026:
 * kasir lewat app saja, route web dimatikan tanpa menghapus code-nya. App kasir Android (penanda User-Agent
 * `TehErmaApp/... (kasir)`, App\Support\Aplikasi) selalu lewat. Mati = 404, sama dengan halaman yang tidak ada.
 *
 * Penanda User-Agent bisa dipalsukan; itu disengaja dan aman: ini pilihan tampilan owner, bukan pagar keamanan. Layar
 * kasir tetap menuntut login akun berperan kasir (middleware `kasir`).
 */
class KasirWebAktif
{
    public function handle(Request $request, Closure $next): Response
    {
        $dariAppKasir = Aplikasi::jenis($request) === 'kasir';
        abort_unless($dariAppKasir || (bool) Settings::get('kasir.web_enabled', false), 404);

        return $next($request);
    }
}
