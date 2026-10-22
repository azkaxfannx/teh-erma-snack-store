<?php

namespace App\Notifications;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\UserRole;
use App\Jobs\KirimPush;
use App\Models\Order;
use App\Models\Payment;
use App\Models\ProductReview;
use App\Models\ResellerApplication;
use App\Models\User;
use App\Support\Money;
use App\Support\ShippingSchedule;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Notifikasi lonceng di panel ERP untuk pemilik dan admin. Kegagalan kirim notifikasi tidak boleh menggagalkan
 * proses pembayaran, jadi semuanya dibungkus try/catch dan cukup dicatat di log.
 */
final class AdminAlert
{
    public static function orderPaid(Order $order, Payment $payment): void
    {
        // jadwal kirim (owner 22 Okt 2026): lunas sebelum jam cut-off dikirim hari itu juga
        $kirim = match (true) {
            $order->fulfillment === Fulfillment::Pickup => ' Ambil sendiri: pembeli konfirmasi waktu ambil lewat WhatsApp.',
            $order->paid_at !== null => ' Jadwal kirim: '.ShippingSchedule::dispatchDate($order->paid_at)->locale('id')->translatedFormat('l, j F').'.',
            default => '',
        };

        self::send(
            Notification::make()
                ->title('Pesanan '.$order->code.' dibayar')
                ->body($order->customer_name.' membayar '.Money::rupiah($payment->amount).' lewat '.$payment->channelLabel().'.'.($order->channel === OrderChannel::Pos ? '' : $kirim))
                ->icon('heroicon-o-banknotes')
                ->success()
                ->actions([
                    Action::make('lihat')->label('Lihat pesanan')->url(url('/admin/orders/'.$order->id)),
                ]),
            // penjualan kasir tidak dikirim ke email toko supaya inbox tidak banjir; loncengnya tetap
            email: $order->channel !== OrderChannel::Pos,
        );
    }

    public static function resellerApplied(ResellerApplication $application): void
    {
        self::send(
            Notification::make()
                ->title('Pendaftar reseller baru')
                ->body($application->name.' dari '.$application->city.' mendaftar jadi reseller.')
                ->icon('heroicon-o-user-plus')
                ->info()
                ->actions([
                    Action::make('lihat')->label('Lihat pendaftar')->url(url('/admin/reseller-applications/'.$application->id)),
                ]),
        );
    }

    public static function reviewSubmitted(ProductReview $review): void
    {
        self::send(
            Notification::make()
                ->title('Ulasan baru menunggu dicek')
                ->body($review->author_name.' memberi '.$review->rating.' bintang untuk '.($review->product?->name ?? 'produk').'.')
                ->icon('heroicon-o-star')
                ->info()
                ->actions([
                    Action::make('lihat')->label('Cek ulasan')->url(url('/admin/product-reviews/'.$review->id)),
                ]),
        );
    }

    public static function stockNegative(Order $order): void
    {
        self::send(
            Notification::make()
                ->title('Stok minus karena pesanan '.$order->code)
                ->body('Pembayaran masuk saat stok sudah habis. Cek stok fisik dan hubungi pembeli.')
                ->icon('heroicon-o-exclamation-triangle')
                ->danger()
                ->actions([
                    Action::make('lihat')->label('Lihat pesanan')->url(url('/admin/orders/'.$order->id)),
                ]),
        );
    }

    /** @return Collection<int, User> */
    public static function recipients(): Collection
    {
        return User::query()
            ->where('is_active', true)
            ->whereIn('role', [UserRole::Owner->value, UserRole::Admin->value])
            ->get();
    }

    private static function send(Notification $notification, bool $email = true): void
    {
        $users = collect();
        try {
            $users = self::recipients();
            if ($users->isNotEmpty()) {
                $notification->sendToDatabase($users);
            }
        } catch (Throwable $e) {
            Log::warning('Notifikasi admin gagal dikirim', ['message' => $e->getMessage()]);
        }

        // salinan push ke app admin di HP penerima yang sama (sejak 23 Okt 2026, Firebase Cloud Messaging)
        KirimPush::dariPanel($notification, $users);

        // salinan ke email toko (sejak 22 Okt 2026, SMTP Gmail); gagal antre tidak menggagalkan apa pun
        if ($email) {
            EmailToko::dariPanel($notification);
        }
    }
}
