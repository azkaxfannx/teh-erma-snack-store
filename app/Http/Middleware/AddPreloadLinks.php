<?php

namespace App\Http\Middleware;

use Closure;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Vite;
use Symfony\Component\HttpFoundation\Response;
use Throwable;

/**
 * Header Link preload untuk CSS dan JS dari Vite plus font Lexend latin. Browser memperlakukan header ini sama dengan
 * tag <link rel=preload>, dan Cloudflare Early Hints (setelan zona early_hints, scripts/cloudflare-zona.ps1 setelan)
 * menyimpannya lalu mengirimnya sebagai 103 Early Hints SEBELUM HTML selesai dirender. Origin di Finlandia butuh
 * sekitar 1 detik dari Indonesia sampai byte pertama (diukur 16 Okt 2026: PHP 0,25 detik, sisanya jarak), dan selama
 * itu browser sudah bisa mengunduh CSS, JS, dan font.
 */
class AddPreloadLinks
{
    public const FONT = 'node_modules/@fontsource-variable/lexend/files/lexend-latin-wght-normal.woff2';

    public function handle(Request $request, Closure $next): Response
    {
        $response = $next($request);

        if (! $request->isMethod('GET') || $response->getStatusCode() !== 200
            || ! str_contains((string) $response->headers->get('Content-Type'), 'text/html')) {
            return $response;
        }

        $links = [];
        foreach (Vite::preloadedAssets() as $url => $attributes) {
            $links[] = "<{$url}>; ".implode('; ', $attributes);
        }
        if ($links !== [] && ($font = self::fontUrl()) !== null) {
            $links[] = "<{$font}>; rel=\"preload\"; as=\"font\"; type=\"font/woff2\"; crossorigin";
        }
        if ($links !== []) {
            $response->headers->set('Link', implode(', ', $links), false);
        }

        return $response;
    }

    private static function fontUrl(): ?string
    {
        try {
            return Vite::asset(self::FONT);
        } catch (Throwable) {
            return null;
        }
    }
}
