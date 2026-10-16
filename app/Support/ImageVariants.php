<?php

namespace App\Support;

use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Varian lebar kecil foto produk di disk public: produk/abc.jpg menjadi produk/abc-600.webp. Kartu produk, keranjang,
 * dan checkout menampilkan foto 170 sampai 400 px, jadi foto 1200 sampai 1600 px dari panel cukup dikirim dalam versi
 * 600 px (Lighthouse 16 Okt 2026: 77 sampai 122 KB terbuang per kartu). Dibuat sekali saat produk disimpan (GD,
 * WebP q80) dan bisa diisi ulang dengan `php artisan toko:varian-gambar`. Foto asli tetap dipakai untuk halaman
 * produk, data terstruktur, sitemap, dan feed Merchant Center.
 */
final class ImageVariants
{
    public const WIDTH = 600;

    /**
     * Lebar varian yang dibuat untuk tiap foto. 800 untuk foto utama halaman produk: di HP 412 px DPR 1,75 foto tampil
     * 364 px (perlu 637 px), jadi tanpa 800 browser loncat dari 600 ke foto asli 1200 px (Lighthouse 16 Okt 2026 malam:
     * foto itu jadi LCP sesudah galeri tampil lebih dulu di HP seperti rujukan, 100 KB terbuang).
     */
    public const WIDTHS = [600, 800];

    /** @var array<string, ?int> */
    private static array $widths = [];

    public static function path(string $path, int $width = self::WIDTH): string
    {
        $info = pathinfo($path);
        $dir = ($info['dirname'] ?? '.') === '.' ? '' : $info['dirname'].'/';

        return $dir.$info['filename'].'-'.$width.'.webp';
    }

    /** URL varian kalau ada, kalau belum ada URL foto aslinya. */
    public static function url(?string $path, int $width = self::WIDTH): ?string
    {
        if (blank($path)) {
            return null;
        }
        $disk = Storage::disk('public');
        $variant = self::path($path, $width);

        return $disk->url($disk->exists($variant) ? $variant : $path);
    }

    /** srcset "varian 600w, asli 1200w" untuk kartu; null kalau varian belum ada atau lebar asli tidak terbaca. */
    public static function srcset(?string $path, int $width = self::WIDTH): ?string
    {
        if (blank($path)) {
            return null;
        }
        $disk = Storage::disk('public');
        $variant = self::path($path, $width);
        $original = self::originalWidth($path);
        if (! $disk->exists($variant) || $original === null || $original <= $width) {
            return null;
        }

        return $disk->url($variant)." {$width}w, ".$disk->url($path)." {$original}w";
    }

    /**
     * srcset beberapa lebar varian yang ADA (dan lebih kecil dari foto asli) ditambah foto aslinya, misalnya
     * "abc-600.webp 600w, abc-800.webp 800w, abc.webp 1200w"; null kalau tidak ada satu pun varian.
     *
     * @param  list<int>  $widths
     */
    public static function srcsetFor(?string $path, array $widths): ?string
    {
        if (blank($path)) {
            return null;
        }
        $disk = Storage::disk('public');
        $original = self::originalWidth($path);
        if ($original === null) {
            return null;
        }
        $out = [];
        foreach ($widths as $width) {
            $variant = self::path($path, $width);
            if ($width < $original && $disk->exists($variant)) {
                $out[] = $disk->url($variant)." {$width}w";
            }
        }
        if ($out === []) {
            return null;
        }
        $out[] = $disk->url($path)." {$original}w";

        return implode(', ', $out);
    }

    /** Buat varian kalau belum ada. Foto yang lebarnya tidak lebih besar dari varian tidak perlu dibuatkan. */
    public static function ensure(string $path, int $width = self::WIDTH): bool
    {
        $disk = Storage::disk('public');
        $variant = self::path($path, $width);
        if ($disk->exists($variant)) {
            return true;
        }
        if (! $disk->exists($path) || ! function_exists('imagewebp')) {
            return false;
        }

        try {
            $src = @imagecreatefromstring((string) $disk->get($path));
            if ($src === false) {
                return false;
            }
            $w = imagesx($src);
            $h = imagesy($src);
            if ($w <= $width) {
                return false;
            }
            $height = (int) round($h * $width / $w);
            $dst = imagecreatetruecolor($width, $height);
            imagealphablending($dst, false);
            imagesavealpha($dst, true);
            imagecopyresampled($dst, $src, 0, 0, 0, 0, $width, $height, $w, $h);
            ob_start();
            imagewebp($dst, null, 80);
            $data = (string) ob_get_clean();

            // tanpa imagedestroy(): sejak PHP 8 objek GdImage dibebaskan otomatis, dan fungsinya deprecated di PHP 8.5
            return $data !== '' && $disk->put($variant, $data);
        } catch (Throwable $e) {
            report($e);

            return false;
        }
    }

    private static function originalWidth(string $path): ?int
    {
        if (! array_key_exists($path, self::$widths)) {
            $size = @getimagesize(Storage::disk('public')->path($path));
            self::$widths[$path] = $size ? (int) $size[0] : null;
        }

        return self::$widths[$path];
    }
}
