<?php

namespace App\Services;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\AdminAlert;
use App\Notifications\EmailPesanan;
use App\Notifications\KabarPesanan;
use App\Services\Midtrans\MidtransClient;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;
use Illuminate\Support\Facades\Log;

/**
 * Mengubah status pembayaran dan pesanan secara idempoten. Dipanggil dari webhook Midtrans (sesudah signature
 * valid dan status diambil ulang dari Status API), dari halaman status pesanan, dari scheduler, dan dari kasir.
 */
class PaymentService
{
    public function __construct(
        private readonly MidtransClient $midtrans,
        private readonly StockService $stock,
        private readonly SoundService $sound,
        private readonly CashJournalService $journal,
    ) {}

    /**
     * Terapkan status transaksi Midtrans ke payment. Kembali kode hasil untuk log notifikasi.
     *
     * @param  array<string, mixed>  $status  body Status API atau notifikasi
     */
    public function applyMidtransStatus(Payment $payment, array $status): string
    {
        $tx = (string) ($status['transaction_status'] ?? '');
        $fraud = $status['fraud_status'] ?? null;
        $gross = (int) round((float) ($status['gross_amount'] ?? 0));

        $details = $this->detailsFrom($status);
        if ($details !== []) {
            $payment->forceFill($details)->save();
        }

        if (in_array($tx, ['capture', 'settlement'], true) && $gross !== (int) $payment->amount) {
            Log::critical('Nominal Midtrans beda dengan tagihan', ['reference' => $payment->reference, 'gross' => $gross, 'amount' => $payment->amount]);

            return 'amount_mismatch';
        }

        return match ($tx) {
            'settlement' => $this->markPaid($payment, $this->time($status['settlement_time'] ?? $status['transaction_time'] ?? null)) ? 'paid' : 'already_paid',
            'capture' => match ($fraud) {
                'accept', null => $this->markPaid($payment, $this->time($status['transaction_time'] ?? null)) ? 'paid' : 'already_paid',
                'challenge' => 'challenge',
                default => $this->markFailed($payment, PaymentStatus::Failed, 'Ditolak pemeriksaan fraud') ? 'failed' : 'ignored',
            },
            'pending' => 'pending',
            'deny' => $this->markFailed($payment, PaymentStatus::Failed, 'Pembayaran ditolak') ? 'failed' : 'ignored',
            'cancel' => $this->markFailed($payment, PaymentStatus::Cancelled, 'Pembayaran dibatalkan') ? 'cancelled' : 'ignored',
            'expire' => $this->markFailed($payment, PaymentStatus::Expired, 'Batas waktu bayar habis') ? 'expired' : 'ignored',
            'failure' => $this->markFailed($payment, PaymentStatus::Failed, 'Pembayaran gagal') ? 'failed' : 'ignored',
            'refund', 'partial_refund' => $this->markRefunded($payment) ? 'refunded' : 'ignored',
            default => 'unknown_status',
        };
    }

    /** Ambil status terbaru dari Status API lalu terapkan. Null kalau transaksi belum ada di Midtrans. */
    public function syncFromMidtrans(Payment $payment): ?string
    {
        if (! $payment->method->isMidtrans() || ! $payment->reference) {
            return null;
        }

        $status = $this->midtrans->status($payment->reference);
        if ($status === null) {
            return null;
        }

        return $this->applyMidtransStatus($payment, $status);
    }

    /** Tandai lunas. true kalau baru saja lunas (pertama kali), false kalau sudah lunas sebelumnya. */
    public function markPaid(Payment $payment, ?Carbon $paidAt = null): bool
    {
        $result = DB::transaction(function () use ($payment, $paidAt): ?array {
            /** @var Payment $payment */
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === PaymentStatus::Paid) {
                return null;
            }

            $paidAt ??= now();
            $payment->forceFill(['status' => PaymentStatus::Paid, 'paid_at' => $paidAt])->save();

            /** @var Order $order */
            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $notes = [];
            if ($order->status === OrderStatus::Cancelled) {
                $notes[] = 'Pembayaran '.$payment->reference.' masuk SESUDAH pesanan dibatalkan. Cek stok dan hubungi pembeli.';
            }

            if (in_array($order->status, [OrderStatus::Draft, OrderStatus::PendingPayment, OrderStatus::Cancelled], true)) {
                $completeNow = $order->channel === OrderChannel::Pos;
                $order->forceFill([
                    'status' => $completeNow ? OrderStatus::Completed : OrderStatus::Paid,
                    'paid_at' => $paidAt,
                    'completed_at' => $completeNow ? $paidAt : $order->completed_at,
                    'cancelled_at' => null,
                    'cancel_reason' => null,
                ])->save();
            }

            $negative = $this->stock->commit($order);
            if ($negative) {
                $notes[] = 'Stok sempat minus saat pesanan ini dibayar. Cek stok fisik.';
            }

            if ($notes !== []) {
                $order->forceFill(['admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n" : '').implode("\n", $notes))])->save();
            }

            // percobaan bayar lain untuk pesanan yang sama tidak boleh ikut dibayar
            $others = Payment::query()
                ->where('order_id', $order->id)
                ->where('id', '!=', $payment->id)
                ->where('status', PaymentStatus::Pending->value)
                ->get();
            foreach ($others as $other) {
                $other->forceFill(['status' => PaymentStatus::Cancelled, 'notes' => 'Dibatalkan karena pesanan sudah lunas lewat '.$payment->reference])->save();
            }

            return ['order' => $order, 'others' => $others, 'negative' => $negative];
        });

        if ($result === null) {
            return false;
        }

        foreach ($result['others'] as $other) {
            if ($other->method->isMidtrans() && $other->reference && ! $this->midtrans->stopPending($other->reference)) {
                // percobaan yang gagal dihentikan masih bisa dibayar: catat supaya admin siap mengembalikan dananya
                Log::error('Percobaan bayar lain gagal dihentikan di Midtrans', ['order' => $result['order']->code, 'reference' => $other->reference]);
                $order = $result['order'];
                $order->forceFill(['admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n" : '')
                    .'Percobaan bayar '.$other->reference.' belum bisa dihentikan di Midtrans. Kalau pembeli juga membayarnya, kembalikan dananya.')])->save();
            }
        }

        $payment->refresh();
        $this->journalSafely(fn () => $this->journal->recordPayment($payment), $payment);
        $this->sound->forPayment($payment);
        ActivityLog::record('payment.paid', $result['order'], 'Pembayaran '.$payment->reference.' lunas ('.$payment->channelLabel().')');
        AdminAlert::orderPaid($result['order'], $payment);
        if ($result['negative']) {
            AdminAlert::stockNegative($result['order']);
        }
        KabarPesanan::kirim($result['order'], EmailPesanan::DIBAYAR);

        return true;
    }

    /** Pembayaran gagal, kedaluwarsa, atau batal. Pesanan ikut batal kalau tidak ada percobaan bayar lain yang masih menunggu. */
    public function markFailed(Payment $payment, PaymentStatus $status, string $reason): bool
    {
        $batalSekarang = false;
        $order = DB::transaction(function () use ($payment, $status, $reason, &$batalSekarang): ?Order {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status !== PaymentStatus::Pending) {
                return null;
            }

            $payment->forceFill(['status' => $status, 'notes' => $reason])->save();

            $order = Order::query()->lockForUpdate()->findOrFail($payment->order_id);
            $stillPending = Payment::query()
                ->where('order_id', $order->id)
                ->where('status', PaymentStatus::Pending->value)
                ->exists();

            if (! $stillPending && $order->status === OrderStatus::PendingPayment) {
                $order->forceFill([
                    'status' => OrderStatus::Cancelled,
                    'cancelled_at' => now(),
                    'cancel_reason' => $reason,
                ])->save();
                $batalSekarang = true;
            }

            return $order;
        });

        if ($order === null) {
            return false;
        }

        if ($order->status === OrderStatus::Cancelled) {
            $this->stock->release($order, $reason);
        }
        // email batal hanya untuk pembatalan yang terjadi di panggilan ini, bukan pesanan yang sudah batal sebelumnya
        if ($batalSekarang) {
            KabarPesanan::kirim($order, EmailPesanan::DIBATALKAN);
        }

        return true;
    }

    public function markRefunded(Payment $payment): bool
    {
        $changed = DB::transaction(function () use ($payment): bool {
            $payment = Payment::query()->lockForUpdate()->findOrFail($payment->id);
            if ($payment->status === PaymentStatus::Refunded) {
                return false;
            }
            $payment->forceFill(['status' => PaymentStatus::Refunded])->save();
            ActivityLog::record('payment.refunded', $payment->order, 'Dana '.$payment->reference.' dikembalikan lewat Midtrans');

            return true;
        });

        if ($changed) {
            $payment->refresh();
            $this->journalSafely(fn () => $this->journal->recordRefund($payment), $payment);
        }

        return $changed;
    }

    /** Jurnal kas tidak boleh menggagalkan pembayaran; kalau gagal, cukup dicatat dan bisa diulang lewat toko:jurnal-kas. */
    private function journalSafely(callable $write, Payment $payment): void
    {
        try {
            $write();
        } catch (\Throwable $e) {
            Log::warning('Jurnal kas gagal dicatat', ['payment' => $payment->id, 'message' => $e->getMessage()]);
        }
    }

    /** Pembayaran tunai di kasir (langsung lunas). */
    public function payCash(Order $order, int $received, ?int $userId = null): Payment
    {
        if ($received < $order->total) {
            throw new \InvalidArgumentException('Uang diterima kurang dari total belanja.');
        }

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::Cash,
            'reference' => null,
            'attempt' => (int) $order->payments()->count() + 1,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'cash_received' => $received,
            'change_amount' => $received - $order->total,
            'created_by' => $userId,
        ]);

        $this->markPaid($payment);

        return $payment->refresh();
    }

    /** @return array<string, mixed> kolom payment yang diisi dari status Midtrans */
    private function detailsFrom(array $status): array
    {
        $out = [];
        $type = $status['payment_type'] ?? null;
        if ($type) {
            $out['payment_type'] = (string) $type;
        }

        $va = $status['va_numbers'][0] ?? null;
        if (is_array($va)) {
            $out['payment_channel'] = (string) ($va['bank'] ?? '');
            $out['va_number'] = (string) ($va['va_number'] ?? '');
        } elseif (! empty($status['permata_va_number'])) {
            $out['payment_channel'] = 'permata';
            $out['va_number'] = (string) $status['permata_va_number'];
        } elseif (! empty($status['bill_key'])) {
            $out['payment_channel'] = 'mandiri';
            $out['va_number'] = trim(($status['biller_code'] ?? '').' '.$status['bill_key']);
        } elseif (! empty($status['store'])) {
            $out['payment_channel'] = (string) $status['store'];
        } elseif (! empty($status['issuer'])) {
            $out['payment_channel'] = (string) $status['issuer'];
        } elseif (! empty($status['acquirer'])) {
            $out['payment_channel'] = (string) $status['acquirer'];
        }

        if (! empty($status['expiry_time'])) {
            $out['expires_at'] = $this->time($status['expiry_time']);
        }

        $out['raw'] = array_diff_key($status, array_flip(['signature_key']));

        return $out;
    }

    /** Waktu dari Midtrans ("2026-10-16 01:23:45") dalam zona Asia/Jakarta. */
    private function time(mixed $value): ?Carbon
    {
        if (! is_string($value) || $value === '') {
            return null;
        }

        try {
            return Carbon::parse($value, 'Asia/Jakarta')->setTimezone(config('app.timezone'));
        } catch (\Throwable) {
            return null;
        }
    }
}
