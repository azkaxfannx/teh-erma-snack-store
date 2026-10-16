<?php

namespace App\Support;

/**
 * URL aset bernama tetap di public/ (gambar desain, logo) dengan penanda versi ?v=<isi>, plus srcset dari varian
 * lebar <nama>-<lebar>.webp (dibuat alat/gambar/varian-responsif.py). Versi berubah begitu filenya berubah, jadi
 * browser boleh menyimpannya lama (public/.htaccess) tanpa pernah menampilkan gambar basi sesudah deploy. Aset ber-hash
 * dari Vite tidak lewat sini.
 */
final class Aset
{
    /** @var array<string, string> */
    private static array $versi = [];

    public static function url(string $path): string
    {
        $path = ltrim($path, '/');
        $versi = self::$versi[$path] ??= self::versi($path);

        return asset($path).($versi !== '' ? '?v='.$versi : '');
    }

    /**
     * srcset varian yang ADA di disk ditambah file aslinya, misalnya ('img/desain/kartu-keripik.webp', [600], 1000)
     * menjadi ".../kartu-keripik-600.webp?v=... 600w, .../kartu-keripik.webp?v=... 1000w".
     *
     * @param  list<int>  $widths  lebar varian
     * @param  int  $originalWidth  lebar asli file
     */
    public static function srcset(string $path, array $widths, int $originalWidth): string
    {
        $path = ltrim($path, '/');
        $base = preg_replace('/\.webp$/', '', $path);
        $out = [];
        foreach ($widths as $w) {
            if (is_file(public_path("{$base}-{$w}.webp"))) {
                $out[] = self::url("{$base}-{$w}.webp")." {$w}w";
            }
        }
        $out[] = self::url($path)." {$originalWidth}w";

        return implode(', ', $out);
    }

    private static function versi(string $path): string
    {
        $file = public_path($path);

        return is_file($file) ? substr(md5(filemtime($file).'|'.filesize($file)), 0, 8) : '';
    }
}
