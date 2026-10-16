<?php

namespace App\Support;

/**
 * Logo asli kurir (diambil dari web resmi masing-masing, lihat docs/kurir-logo-sumber.md), dibuat satu warna ungu merek
 * seperti logo ritel di pita rujukan LesserEvil. Berkas: public/img/kurir/<kode>.webp, dibuat alat/rujukan/logo-satu-warna.py.
 * Kode tanpa berkas memulangkan null, dan pemanggil menampilkan nama kurir sebagai teks.
 */
final class LogoKurir
{
    /** @var array<string, array{url: string, w: int, h: int}|null> */
    private static array $cache = [];

    /** @return array{url: string, w: int, h: int}|null */
    public static function untuk(string $kode): ?array
    {
        $kode = strtolower(trim($kode));
        if (! preg_match('/^[a-z0-9]+$/', $kode)) {
            return null;
        }
        if (! array_key_exists($kode, self::$cache)) {
            $path = "img/kurir/{$kode}.webp";
            $ukuran = is_file(public_path($path)) ? @getimagesize(public_path($path)) : false;
            self::$cache[$kode] = $ukuran ? ['url' => Aset::url($path), 'w' => (int) $ukuran[0], 'h' => (int) $ukuran[1]] : null;
        }

        return self::$cache[$kode];
    }

    /**
     * Ukuran tampil yang seimbang secara optik untuk daftar logo berbeda bentuk (pilihan kurir checkout): luasnya sama,
     * dibatasi lebar dan tinggi maksimum. Tanpa ini logo lebar (TIKI 5,7:1) mengecil jadi 10 px di slot yang sama
     * dengan logo hampir persegi (POS 1,1:1, terukur 16 Okt 2026).
     *
     * @param  array{w: int, h: int}  $logo
     * @return array{w: int, h: int}
     */
    public static function ukuranOptik(array $logo, int $luas, int $maksW, int $maksH): array
    {
        $rasio = $logo['w'] / max(1, $logo['h']);
        $h = sqrt($luas / $rasio);
        $w = $h * $rasio;
        if ($w > $maksW) {
            [$w, $h] = [$maksW, $maksW / $rasio];
        }
        if ($h > $maksH) {
            [$w, $h] = [$maksH * $rasio, $maksH];
        }

        return ['w' => (int) round($w), 'h' => (int) round($h)];
    }
}
