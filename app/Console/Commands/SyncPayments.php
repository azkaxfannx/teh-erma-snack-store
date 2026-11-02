<?php

namespace App\Console\Commands;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Services\Midtrans\MidtransClient;
use App\Services\PaymentService;
use App\Services\StockService;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Jaring pengaman notifikasi Midtrans (bisa telat atau tertahan): cocokkan pembayaran yang masih menunggu ke Status
 * API, kedaluwarsakan yang lewat batas, dan batalkan pesanan yang batas bayarnya habis supaya stoknya kembali.
 */
#[Signature('toko:sinkron-pembayaran')]
#[Description('Cocokkan pembayaran menunggu ke Midtrans dan lepas stok pesanan yang kedaluwarsa')]
class SyncPayments extends Command
{
    public function handle(PaymentService $payments, MidtransClient $midtrans, StockService $stock): int
    {
        $checked = $expired = 0;

        $pending = Payment::query()
            ->where('status', PaymentStatus::Pending->value)
            ->whereIn('method', [PaymentMethod::MidtransSnap->value, PaymentMethod::MidtransQris->value])
            ->where('created_at', '<', now()->subMinutes(2))
            ->orderBy('id')
            ->limit(100)
            ->get();

        foreach ($pending as $payment) {
            $checked++;
            $result = $payments->syncFromMidtrans($payment);
            $payment->refresh();

            if ($payment->status !== PaymentStatus::Pending) {
                continue;
            }

            // masih menunggu tapi sudah lewat batas: QRIS dan Snap yang metodenya belum pernah dipilih (Status API 404)
            // dihentikan juga di Midtrans. Hasilnya tidak menahan apa pun: batas waktu di Midtrans sama dengan
            // expires_at, jadi transaksinya sudah mati di sana
            if ($payment->expires_at && $payment->expires_at->lt(now()->subMinutes(5))) {
                if ($payment->reference && ($result === null || $payment->method === PaymentMethod::MidtransQris)) {
                    $midtrans->stopPending($payment->reference);
                }
                $payments->markFailed($payment, PaymentStatus::Expired, 'Batas waktu bayar habis');
                $expired++;
            }
        }

        // pesanan menunggu bayar yang lewat batas dan tidak punya percobaan bayar yang masih hidup
        $stale = Order::query()
            ->where('status', OrderStatus::PendingPayment->value)
            ->whereNotNull('payment_due_at')
            ->where('payment_due_at', '<', now()->subMinutes(5))
            ->whereDoesntHave('payments', fn ($q) => $q->where('status', PaymentStatus::Pending->value))
            ->limit(100)
            ->get();

        foreach ($stale as $order) {
            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => 'Batas waktu bayar habis',
            ])->save();
            $stock->release($order, 'Batas waktu bayar habis');
            $expired++;
        }

        $this->info("dicek {$checked}, dibatalkan atau kedaluwarsa {$expired}");

        return self::SUCCESS;
    }
}
