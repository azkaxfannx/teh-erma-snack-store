<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Enums\SoundKind;
use App\Jobs\KirimPush;
use App\Models\Payment;
use App\Models\PushDevice;
use App\Models\SoundEvent;
use App\Support\Money;
use App\Support\Settings;
use App\Support\Terbilang;
use Illuminate\Database\QueryException;

/**
 * Event suara soundbox. Dibuat SEKALI per pembayaran (payment_id unik), karena notifikasi Midtrans bisa datang dobel.
 * Kalimatnya disusun di server supaya semua perangkat mengucapkan hal yang sama.
 */
class SoundService
{
    public function forPayment(Payment $payment): ?SoundEvent
    {
        $order = $payment->order;
        $kind = match (true) {
            $payment->method === PaymentMethod::MidtransQris => SoundKind::Qris,
            $payment->method === PaymentMethod::Cash => SoundKind::Cash,
            default => SoundKind::Web,
        };

        if ($kind === SoundKind::Cash && ! Settings::get('soundbox.announce_cash', false)) {
            return null;
        }

        $label = match ($kind) {
            SoundKind::Qris => 'QRIS masuk',
            SoundKind::Cash => 'Pembayaran tunai',
            default => $order?->channel === OrderChannel::Web ? 'Pesanan online dibayar' : 'Pembayaran masuk',
        };

        try {
            $event = SoundEvent::query()->firstOrCreate(
                ['payment_id' => $payment->id],
                [
                    'kind' => $kind,
                    'amount' => $payment->amount,
                    'text' => $this->sentence($label, $payment->amount),
                ],
            );
            // push ke app kasir yang sedang login, hanya untuk QRIS di toko dan hanya sekali per pembayaran (event baru)
            if ($event->wasRecentlyCreated && $kind === SoundKind::Qris) {
                KirimPush::ke(
                    PushDevice::query()->where('app', 'kasir')->whereNotNull('user_id'),
                    $label.' '.Money::rupiah($payment->amount),
                    $order ? 'Pesanan '.$order->code.'.' : 'Pembayaran QRIS diterima.',
                    url('/kasir'),
                    KirimPush::SALURAN_PEMBAYARAN,
                );
            }

            return $event;
        } catch (QueryException) {
            // notifikasi kembar yang berlomba di detik yang sama: event sudah dibuat proses lain
            return SoundEvent::query()->where('payment_id', $payment->id)->first();
        }
    }

    public function test(): SoundEvent
    {
        return SoundEvent::query()->create([
            'kind' => SoundKind::Test,
            'amount' => 10000,
            'text' => 'Tes suara. '.$this->sentence('QRIS masuk', 10000),
        ]);
    }

    public function sentence(string $label, int $amount): string
    {
        return $label.', '.Terbilang::make($amount).' rupiah.';
    }
}
