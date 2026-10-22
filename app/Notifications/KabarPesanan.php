<?php

namespace App\Notifications;

use App\Jobs\KirimPush;
use App\Models\Order;
use App\Support\Settings;

/**
 * Kabar status pesanan untuk pembeli lewat dua kanal: email (EmailPesanan, bila pembeli mengisi email) dan push
 * notification ke app belanja di HP yang pernah membuka halaman pesanan itu (App\Support\PerangkatPush).
 */
final class KabarPesanan
{
    public static function kirim(Order $order, string $jenis): void
    {
        EmailPesanan::kirim($order, $jenis);

        $isi = self::isiPush($order, $jenis);
        if ($isi !== null) {
            KirimPush::ke($order->pushDevices()->where('app', 'belanja')->getQuery(), $isi[0], $isi[1], $order->statusUrl());
        }
    }

    /** @return array{0: string, 1: string}|null judul dan isi; null = tidak dikirim lewat push */
    public static function isiPush(Order $order, string $jenis): ?array
    {
        return match ($jenis) {
            EmailPesanan::DIBAYAR => ["Pembayaran {$order->code} diterima", 'Pesananmu sedang kami siapkan.'],
            EmailPesanan::DIKIRIM => [
                "Pesanan {$order->code} dikirim",
                filled($order->tracking_number)
                    ? trim(($order->courier_name ? $order->courier_name.', ' : '').'nomor resi '.$order->tracking_number.'.')
                    : 'Paketmu sudah dalam perjalanan.',
            ],
            EmailPesanan::SELESAI => ["Pesanan {$order->code} selesai", 'Terima kasih sudah belanja di '.Settings::storeName().'.'],
            EmailPesanan::DIBATALKAN => ["Pesanan {$order->code} dibatalkan", 'Buka pesanan untuk melihat detailnya.'],
            // TERCATAT: pembelinya sedang di halaman pesanan itu sendiri
            default => null,
        };
    }
}
