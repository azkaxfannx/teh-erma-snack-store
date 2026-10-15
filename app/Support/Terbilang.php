<?php

namespace App\Support;

/** Angka ke kata Bahasa Indonesia untuk soundbox: 59000 -> "lima puluh sembilan ribu". */
final class Terbilang
{
    private const SATUAN = ['', 'satu', 'dua', 'tiga', 'empat', 'lima', 'enam', 'tujuh', 'delapan', 'sembilan', 'sepuluh', 'sebelas'];

    public static function make(int $n): string
    {
        if ($n === 0) {
            return 'nol';
        }

        if ($n < 0) {
            return 'minus '.self::make(-$n);
        }

        return trim(preg_replace('/\s+/', ' ', self::words($n)) ?? '');
    }

    private static function words(int $n): string
    {
        return match (true) {
            $n < 12 => self::SATUAN[$n],
            $n < 20 => self::words($n - 10).' belas',
            $n < 100 => self::words(intdiv($n, 10)).' puluh '.self::words($n % 10),
            $n < 200 => 'seratus '.self::words($n - 100),
            $n < 1000 => self::words(intdiv($n, 100)).' ratus '.self::words($n % 100),
            $n < 2000 => 'seribu '.self::words($n - 1000),
            $n < 1_000_000 => self::words(intdiv($n, 1000)).' ribu '.self::words($n % 1000),
            $n < 1_000_000_000 => self::words(intdiv($n, 1_000_000)).' juta '.self::words($n % 1_000_000),
            $n < 1_000_000_000_000 => self::words(intdiv($n, 1_000_000_000)).' miliar '.self::words($n % 1_000_000_000),
            default => self::words(intdiv($n, 1_000_000_000_000)).' triliun '.self::words($n % 1_000_000_000_000),
        };
    }
}
