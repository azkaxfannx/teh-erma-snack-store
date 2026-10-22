<?php

namespace App\Support;

use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim email TANPA pernah menggagalkan aksi utamanya (skill laravel-email-gagal-jangan-500): checkout, webhook
 * Midtrans, dan aksi admin tetap selesai walau SMTP menolak atau antrean tidak bisa ditulis. Kegagalan dicatat di log.
 */
final class EmailAman
{
    public static function kirim(callable $kirim, string $konteks = 'email'): bool
    {
        try {
            $kirim();

            return true;
        } catch (Throwable $e) {
            Log::warning('Email gagal dikirim', ['konteks' => $konteks, 'error' => $e::class, 'message' => mb_substr($e->getMessage(), 0, 300)]);

            return false;
        }
    }
}
