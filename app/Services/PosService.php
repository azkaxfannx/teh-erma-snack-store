<?php

namespace App\Services;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\PaymentNotStoppedException;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PosShift;
use App\Models\User;
use App\Services\Midtrans\MidtransClient;
use App\Services\Pricing\OrderPricing;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Kasir (POS): buka dan tutup shift, penjualan tunai (stok langsung keluar) dan QRIS dinamis Midtrans
 * (stok direservasi selama QR berlaku, keluar saat settlement). Stok yang sama dengan toko online.
 */
class PosService
{
    public function __construct(
        private readonly OrderPricing $pricing,
        private readonly StockService $stock,
        private readonly PaymentService $payments,
        private readonly CheckoutService $checkout,
        private readonly MidtransClient $midtrans,
    ) {}

    public function activeShift(User $user): ?PosShift
    {
        return PosShift::query()->where('user_id', $user->id)->whereNull('closed_at')->latest('id')->first();
    }

    public function openShift(User $user, int $warehouseId, int $openingCash): PosShift
    {
        if ($this->activeShift($user)) {
            throw new CheckoutException('Masih ada shift kasir yang terbuka. Tutup dulu sebelum membuka yang baru.');
        }

        $shift = PosShift::query()->create([
            'user_id' => $user->id,
            'warehouse_id' => $warehouseId,
            'opened_at' => now(),
            'opening_cash' => max(0, $openingCash),
        ]);
        ActivityLog::record('pos.shift_opened', $shift, 'Kasir dibuka dengan kas awal '.$openingCash);

        return $shift;
    }

    public function closeShift(PosShift $shift, int $countedCash, ?string $notes = null): PosShift
    {
        if (! $shift->isOpen()) {
            throw new CheckoutException('Shift ini sudah ditutup.');
        }

        $pending = Payment::query()
            ->whereIn('order_id', $shift->orders()->select('id'))
            ->where('status', PaymentStatus::Pending->value)
            ->get();
        foreach ($pending as $payment) {
            $this->cancelQris($payment, 'Shift ditutup');
        }

        $expected = $shift->expectedCash();
        $shift->forceFill([
            'closed_at' => now(),
            'expected_cash' => $expected,
            'counted_cash' => $countedCash,
            'difference' => $countedCash - $expected,
            'notes' => $notes,
        ])->save();
        ActivityLog::record('pos.shift_closed', $shift, 'Kasir ditutup, selisih '.($countedCash - $expected));

        return $shift;
    }

    /**
     * Buat pesanan kasir dari keranjang. Belum mengubah stok; stok berubah saat bayar tunai atau QR dibuat.
     *
     * @param  array<int|string,int>  $cart
     */
    public function createOrder(PosShift $shift, array $cart, ?string $customerName = null, ?string $customerPhone = null, ?string $note = null): Order
    {
        $quote = $this->pricing->quote($cart, onlyVisible: false);
        if ($quote->isEmpty()) {
            throw new CheckoutException('Keranjang kasir masih kosong.');
        }

        return DB::transaction(function () use ($shift, $quote, $customerName, $customerPhone, $note): Order {
            $order = OrderCode::withUniqueCode(fn (string $code): Order => Order::query()->create([
                'code' => $code,
                'channel' => OrderChannel::Pos,
                'status' => OrderStatus::PendingPayment,
                'fulfillment' => Fulfillment::Pickup,
                'customer_name' => $customerName ?: 'Pembeli langsung',
                'customer_phone' => Phone::normalize($customerPhone),
                'subtotal' => $quote->subtotal,
                'discount' => $quote->discount,
                'shipping_cost' => 0,
                'total' => $quote->total,
                'total_weight_gram' => $quote->weightGram,
                'notes' => $note,
                'warehouse_id' => $shift->warehouse_id,
                'pos_shift_id' => $shift->id,
                'created_by' => $shift->user_id,
                'payment_due_at' => now()->addMinutes((int) config('midtrans.qris_expiry_minutes', 15)),
            ]));
            $this->checkout->storeItems($order, $quote);

            return $order->refresh();
        });
    }

    /** Bayar tunai: stok dicek dan langsung keluar, pesanan selesai. */
    public function payCash(Order $order, int $received, User $cashier): Payment
    {
        if ($received < $order->total) {
            throw new CheckoutException('Uang diterima kurang dari total belanja.');
        }

        // panggilan HTTP ke Midtrans (batalkan QR lama) sengaja di luar transaksi supaya baris stok tidak terkunci lama
        $this->cancelPendingQris($order, 'Pembeli ganti bayar tunai');

        return DB::transaction(function () use ($order, $received, $cashier): Payment {
            $this->stock->commit($order, guard: true);

            return $this->payments->payCash($order->refresh(), $received, $cashier->id);
        });
    }

    /** Buat QRIS dinamis Midtrans untuk pesanan kasir. Stok direservasi selama QR berlaku. */
    public function startQris(Order $order): Payment
    {
        $order->refresh();
        if ($order->status !== OrderStatus::PendingPayment) {
            throw new CheckoutException('Pesanan ini tidak sedang menunggu pembayaran.');
        }

        $existing = $order->payments()
            ->where('method', PaymentMethod::MidtransQris->value)
            ->where('status', PaymentStatus::Pending->value)
            ->latest('id')
            ->first();
        if ($existing && $existing->expires_at && $existing->expires_at->isFuture()) {
            return $existing;
        }

        $this->stock->reserve($order);

        $attempt = (int) $order->payments()->count() + 1;
        $reference = OrderCode::midtransReference($order->code, $attempt);
        $minutes = max(15, (int) config('midtrans.qris_expiry_minutes', 15));

        try {
            $body = $this->midtrans->charge([
                'payment_type' => 'qris',
                'transaction_details' => ['order_id' => $reference, 'gross_amount' => (int) $order->total],
                'item_details' => $this->checkout->midtransItems($order),
                'qris' => ['acquirer' => (string) config('midtrans.qris_acquirer', 'gopay')],
                'custom_expiry' => ['expiry_duration' => $minutes, 'unit' => 'minute'],
            ]);
        } catch (RuntimeException $e) {
            $this->stock->release($order, 'QRIS gagal dibuat');
            throw new CheckoutException('QRIS belum bisa dibuat. Coba lagi, atau terima tunai. ('.$e->getMessage().')');
        }

        $qrUrl = null;
        foreach ((array) ($body['actions'] ?? []) as $action) {
            if (($action['name'] ?? null) === 'generate-qr-code') {
                $qrUrl = $action['url'] ?? null;
            }
        }

        $expiresAt = isset($body['expiry_time'])
            ? \Illuminate\Support\Carbon::parse($body['expiry_time'], 'Asia/Jakarta')
            : now()->addMinutes($minutes);

        $order->forceFill(['payment_due_at' => $expiresAt])->save();

        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::MidtransQris,
            'reference' => $reference,
            'attempt' => $attempt,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'expires_at' => $expiresAt,
            'payment_type' => 'qris',
            'payment_channel' => (string) ($body['acquirer'] ?? config('midtrans.qris_acquirer', 'gopay')),
            'qr_string' => $body['qr_string'] ?? null,
            'qr_url' => $qrUrl,
            'raw' => array_diff_key($body, array_flip(['signature_key'])),
        ]);
    }

    /** Batalkan QRIS yang belum dibayar (pembeli batal atau ganti tunai). */
    public function cancelQris(Payment $payment, string $reason = 'QRIS dibatalkan kasir'): void
    {
        if ($payment->status !== PaymentStatus::Pending) {
            return;
        }

        if ($payment->reference) {
            // pastikan belum telanjur dibayar sebelum dibatalkan
            $result = $this->payments->syncFromMidtrans($payment);
            if ($result === 'paid' || $result === 'already_paid') {
                throw new CheckoutException('QRIS ini ternyata SUDAH dibayar. Pesanan sudah lunas.');
            }
            if (! $this->midtrans->stopPending($payment->reference)) {
                throw new PaymentNotStoppedException('QRIS ini belum bisa dibatalkan di Midtrans, jadi QR-nya masih bisa dibayar. Coba lagi sebentar.');
            }
        }

        $this->payments->markFailed($payment->refresh(), PaymentStatus::Cancelled, $reason);
    }

    /** Polling cadangan layar kasir: tanya status ke Midtrans. */
    public function refreshQris(Payment $payment): Payment
    {
        if ($payment->status === PaymentStatus::Pending) {
            $this->payments->syncFromMidtrans($payment);
        }

        return $payment->refresh();
    }

    private function cancelPendingQris(Order $order, string $reason): void
    {
        $pending = $order->payments()
            ->where('method', PaymentMethod::MidtransQris->value)
            ->where('status', PaymentStatus::Pending->value)
            ->get();
        foreach ($pending as $payment) {
            $this->cancelQris($payment, $reason);
        }

        // reservasi QR yang dilepas membuat pesanan berstatus batal; kasir tetap boleh menerima tunai untuk pesanan ini
        $order->refresh();
        if ($order->status === OrderStatus::Cancelled) {
            $order->forceFill(['status' => OrderStatus::PendingPayment, 'cancelled_at' => null, 'cancel_reason' => null])->save();
        }
    }
}
