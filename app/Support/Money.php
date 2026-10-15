<?php

namespace App\Support;

final class Money
{
    /** "Rp10.000": Rp menempel ke angka, titik ribuan (PUEBI, sama dengan stitch/DESIGN.md). */
    public static function rupiah(int|float|null $amount): string
    {
        $amount = (int) round((float) $amount);
        $sign = $amount < 0 ? '-' : '';

        return $sign.'Rp'.number_format(abs($amount), 0, ',', '.');
    }
}
