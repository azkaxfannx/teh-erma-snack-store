<?php

namespace App\Support;

final class Phone
{
    /**
     * Normalisasi nomor HP Indonesia ke 628xxxxxxxx (format wa.me dan kunci pelanggan).
     * Null kalau isinya bukan nomor HP yang masuk akal.
     */
    public static function normalize(?string $raw): ?string
    {
        if ($raw === null) {
            return null;
        }

        $digits = preg_replace('/\D+/', '', $raw) ?? '';
        if ($digits === '') {
            return null;
        }

        if (str_starts_with($digits, '0')) {
            $digits = '62'.substr($digits, 1);
        } elseif (str_starts_with($digits, '8')) {
            $digits = '62'.$digits;
        }

        // 62 + 8xx, total 10 sampai 15 digit
        if (! preg_match('/^628\d{7,12}$/', $digits)) {
            return null;
        }

        return $digits;
    }

    /** Tampilan lokal: 0852-9281-2328. */
    public static function display(?string $normalized): string
    {
        if (! $normalized) {
            return '';
        }

        $local = str_starts_with($normalized, '62') ? '0'.substr($normalized, 2) : $normalized;

        return trim(implode('-', str_split($local, 4)), '-');
    }

    /** Link chat WhatsApp dengan pesan yang sudah terisi. */
    public static function waLink(?string $normalized, ?string $message = null): string
    {
        $url = 'https://wa.me/'.($normalized ?? '');

        return $message ? $url.'?text='.rawurlencode($message) : $url;
    }
}
