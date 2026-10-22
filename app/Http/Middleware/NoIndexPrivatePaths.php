<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Symfony\Component\HttpFoundation\Response;

/**
 * Header X-Robots-Tag untuk alamat yang tidak boleh masuk indeks mesin pencari. Meta robots di HTML hanya dibaca dari
 * halaman HTML; header ini juga menutup respons JSON (status pesanan, ongkir), struk kasir, dan halaman panel admin.
 * Keranjang, checkout, dan cek pesanan sengaja TIDAK di-Disallow di robots.txt (semuanya ditautkan dari tiap halaman),
 * jadi perayap memang membacanya dan menemukan header ini (SeoController::robots()).
 */
class NoIndexPrivatePaths
{
    /** Halaman toko yang ditautkan dari halaman publik: jangan diindeks, tautannya boleh diikuti. */
    public const SHOP = ['keranjang', 'checkout', 'cek-pesanan', 'lainnya'];

    /**
     * Area privat: pesanan bertoken dan daftar pesanan perangkat ini, API, kasir, soundbox, panel admin, endpoint dan
     * file app Android.
     */
    public const PRIVATE = [
        'pesanan/*', 'pesanan-saya', 'pesanan-saya/*', 'ongkir/*', 'payment/*', 'kasir', 'kasir/*', 'soundbox', 'soundbox/*',
        'admin', 'admin/*', 'app/*', 'unduh/*',
    ];

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if ($request->is(...self::PRIVATE)) {
            $response->headers->set('X-Robots-Tag', 'noindex, nofollow');
        } elseif ($request->is(...self::SHOP)) {
            $response->headers->set('X-Robots-Tag', 'noindex');
        }

        return $response;
    }
}
