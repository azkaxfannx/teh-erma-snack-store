<?php

namespace App\Support;

/**
 * Warna pill kategori, diambil dari warna rasa LesserEvil (kuning, aqua, oranye, pink, lavender) supaya pill dan
 * label kategori di seluruh toko konsisten. Kategori baru dari panel mendapat warna berikutnya secara bergilir.
 * Teks di atas warna-warna ini memakai ungu tua (kelas button-warna-rasa dan .tag), satu warna untuk semua pill.
 */
final class CategoryColor
{
    /** @var array<string, array{hex:string, tag:string}> */
    private const BY_SLUG = [
        'keripik' => ['hex' => '#f0b323', 'tag' => 'tag-kuning'],
        'kerupuk' => ['hex' => '#ff6a39', 'tag' => 'tag-oranye'],
        'aneka-snack' => ['hex' => '#c98bdb', 'tag' => 'tag-lavender'],
    ];

    private const ROTATION = [
        ['hex' => '#3bbfad', 'tag' => 'tag-aqua'],
        ['hex' => '#ffb55c', 'tag' => 'tag-kuning'],
        ['hex' => '#f0b323', 'tag' => 'tag-kuning'],
        ['hex' => '#c98bdb', 'tag' => 'tag-lavender'],
    ];

    /** @return array{hex:string, tag:string} */
    public static function for(?string $slug, int $index = 0): array
    {
        if ($slug !== null && isset(self::BY_SLUG[$slug])) {
            return self::BY_SLUG[$slug];
        }

        return self::ROTATION[$index % count(self::ROTATION)];
    }
}
