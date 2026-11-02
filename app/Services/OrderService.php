<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\PaymentNotStoppedException;
use App\Models\ActivityLog;
use App\Models\Customer;
use App\Models\Order;
use App\Models\Payment;
use App\Notifications\EmailPesanan;
use App\Notifications\KabarPesanan;
use App\Services\Midtrans\MidtransClient;
use App\Services\Pricing\OrderPricing;
use App\Support\Phone;
use Illuminate\Support\Facades\DB;

/**
 * Alur kerja pesanan di panel ERP: pesanan manual (WhatsApp, offline, reseller), konfirmasi transfer manual,
 * dikemas, dikirim dengan resi, selesai, batal, dan retur. Semua perubahan status lewat sini supaya stok dan
 * jejak audit selalu ikut.
 */
class OrderService
{
    public function __construct(
        private readonly OrderPricing $pricing,
        private readonly StockService $stock,
        private readonly PaymentService $payments,
        private readonly CheckoutService $checkout,
        private readonly MidtransClient $midtrans,
    ) {}

    /**
     * Pesanan yang diinput admin (WhatsApp, offline, reseller, marketplace). Harga mengikuti tipe pelanggan
     * (tier reseller atau agen), ongkir diisi manual. Stok direservasi saat dibuat.
     *
     * @param  array<int|string,int>  $cart
     * @param  array<string, mixed>  $data  name, phone, email?, channel, fulfillment, address fields?, courier_name?,
     *                                      courier_service?, shipping_cost?, discount?, notes?, customer_id?
     */
    public function createManual(array $cart, array $data, ?int $userId = null): Order
    {
        $customer = isset($data['customer_id']) ? Customer::query()->find($data['customer_id']) : null;
        $type = $customer?->type ?? CustomerType::Retail;

        $quote = $this->pricing->quote(
            $cart,
            $type,
            (int) ($data['shipping_cost'] ?? 0),
            (int) ($data['discount'] ?? 0),
            onlyVisible: false,
        );
        if ($quote->isEmpty()) {
            throw new CheckoutException('Pilih minimal satu produk.');
        }

        return DB::transaction(function () use ($quote, $data, $customer, $userId): Order {
            $phone = Phone::normalize($data['phone'] ?? $customer?->phone);
            $fulfillment = Fulfillment::from($data['fulfillment'] ?? Fulfillment::Delivery->value);

            $order = OrderCode::withUniqueCode(fn (string $code): Order => Order::query()->create([
                'code' => $code,
                'channel' => OrderChannel::from($data['channel'] ?? OrderChannel::WhatsApp->value),
                'status' => OrderStatus::PendingPayment,
                'fulfillment' => $fulfillment,
                'customer_id' => $customer?->id,
                'customer_name' => (string) ($data['name'] ?? $customer?->name ?? 'Pelanggan'),
                'customer_phone' => $phone,
                'customer_email' => $data['email'] ?? $customer?->email,
                'recipient_name' => $data['recipient_name'] ?? ($fulfillment === Fulfillment::Delivery ? ($data['name'] ?? $customer?->name) : null),
                'recipient_phone' => Phone::normalize($data['recipient_phone'] ?? null) ?? ($fulfillment === Fulfillment::Delivery ? $phone : null),
                'address_line' => $data['address_line'] ?? null,
                'subdistrict' => $data['subdistrict'] ?? null,
                'district' => $data['district'] ?? null,
                'city' => $data['city'] ?? null,
                'province' => $data['province'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'destination_id' => $data['destination_id'] ?? null,
                'destination_label' => $data['destination_label'] ?? null,
                'courier_code' => $data['courier_code'] ?? null,
                'courier_name' => $data['courier_name'] ?? null,
                'courier_service' => $data['courier_service'] ?? null,
                'total_weight_gram' => $quote->weightGram,
                'subtotal' => $quote->subtotal,
                'discount' => $quote->discount,
                'shipping_cost' => $quote->shippingCost,
                'total' => $quote->total,
                'notes' => $data['notes'] ?? null,
                'admin_notes' => $data['admin_notes'] ?? null,
                'warehouse_id' => $data['warehouse_id'] ?? $this->stock->webWarehouseId(),
                'created_by' => $userId,
                'payment_due_at' => now()->addDays(3),
            ]));

            $this->checkout->storeItems($order, $quote);
            $this->stock->reserve($order);
            ActivityLog::record('order.created_manual', $order, 'Pesanan '.$order->channel->getLabel().' dibuat admin');

            return $order->refresh();
        });
    }

    /** Konfirmasi pembayaran di luar Midtrans (transfer manual, tunai saat ambil, COD sudah diterima). */
    public function confirmManualPayment(Order $order, PaymentMethod $method, ?string $proofPath = null, ?string $note = null, ?int $userId = null): Payment
    {
        if ($order->status !== OrderStatus::PendingPayment && $order->status !== OrderStatus::Draft) {
            throw new CheckoutException('Pesanan ini tidak sedang menunggu pembayaran.');
        }
        if ($method->isMidtrans()) {
            throw new CheckoutException('Pembayaran Midtrans dikonfirmasi otomatis lewat notifikasi, bukan manual.');
        }

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'attempt' => (int) $order->payments()->count() + 1,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'proof_path' => $proofPath,
            'notes' => $note,
            'created_by' => $userId,
        ]);

        $this->payments->markPaid($payment);
        ActivityLog::record('payment.manual_confirmed', $order, 'Pembayaran '.$method->getLabel().' dikonfirmasi admin');

        return $payment->refresh();
    }

    public function markProcessing(Order $order): Order
    {
        return $this->transition($order, OrderStatus::Processing, ['processed_at' => now()]);
    }

    public function markShipped(Order $order, string $trackingNumber, ?string $courierName = null, ?string $courierService = null): Order
    {
        $attrs = ['shipped_at' => now(), 'tracking_number' => trim($trackingNumber)];
        if ($courierName) {
            $attrs['courier_name'] = $courierName;
        }
        if ($courierService) {
            $attrs['courier_service'] = $courierService;
        }

        $order = $this->transition($order, OrderStatus::Shipped, $attrs);
        KabarPesanan::kirim($order, EmailPesanan::DIKIRIM);

        return $order;
    }

    public function markCompleted(Order $order): Order
    {
        $order = $this->transition($order, OrderStatus::Completed, ['completed_at' => now()]);
        KabarPesanan::kirim($order, EmailPesanan::SELESAI);

        return $order;
    }

    /**
     * Batalkan pesanan. Pesanan yang belum dibayar: reservasi dilepas dan transaksi Midtrans yang masih menunggu
     * ikut dibatalkan. Pesanan yang sudah dibayar: barang kembali ke stok dan dana WAJIB dikembalikan ke pembeli
     * (lewat dashboard Midtrans untuk kartu, GoPay, QRIS, ShopeePay; transfer manual untuk VA dan minimarket).
     */
    public function cancel(Order $order, string $reason): Order
    {
        $order->refresh();
        if (! $order->status->canTransitionTo(OrderStatus::Cancelled)) {
            throw new CheckoutException('Pesanan berstatus '.$order->status->getLabel().' tidak bisa dibatalkan.');
        }

        $sudahBatal = false;
        if ($order->status === OrderStatus::PendingPayment || $order->status === OrderStatus::Draft) {
            foreach ($order->payments()->where('status', PaymentStatus::Pending->value)->get() as $payment) {
                if ($payment->method->isMidtrans() && $payment->reference) {
                    $result = $this->payments->syncFromMidtrans($payment);
                    if ($result === 'paid' || $result === 'already_paid') {
                        throw new CheckoutException('Pesanan ini ternyata SUDAH dibayar, jadi tidak dibatalkan otomatis.');
                    }
                    // VA atau QR yang masih hidup dimatikan dulu: pesanan yang tertulis batal sementara VA-nya masih hidup
                    // tetap bisa dibayar pembeli (terjadi 2 Nov 2026, cancel dijawab 500 lalu diabaikan)
                    if (! $this->midtrans->stopPending($payment->reference)) {
                        throw new PaymentNotStoppedException('Transaksi '.$payment->reference.' di Midtrans belum bisa dihentikan, jadi pesanan belum dibatalkan. Coba lagi beberapa menit lagi.');
                    }
                }
                $payment->refresh();
                if ($payment->status === PaymentStatus::Pending) {
                    $payment->forceFill(['status' => PaymentStatus::Cancelled, 'notes' => $reason])->save();
                }
            }

            // sinkron di atas bisa sudah membatalkan pesanan (Midtrans melaporkan expire): stok sudah dilepas dan kabar
            // batal sudah terkirim, jadi kabarnya jangan dikirim dua kali
            $sudahBatal = $order->refresh()->status === OrderStatus::Cancelled;
            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => $order->cancelled_at ?? now(),
                'cancel_reason' => $reason,
            ])->save();
            $this->stock->release($order, 'Dibatalkan: '.$reason);
        } else {
            $order->forceFill([
                'status' => OrderStatus::Cancelled,
                'cancelled_at' => now(),
                'cancel_reason' => $reason,
                'admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n" : '').'Dibatalkan sesudah dibayar: kembalikan dana ke pembeli.'),
            ])->save();
            $this->stock->restock($order, 'Batal sesudah bayar');
        }

        ActivityLog::record('order.cancelled', $order, $reason);
        if (! $sudahBatal) {
            KabarPesanan::kirim($order->refresh(), EmailPesanan::DIBATALKAN);
        }

        return $order;
    }

    /** Retur sesudah dikirim atau selesai. $restock true kalau barang yang kembali masih layak jual. */
    public function markReturned(Order $order, string $reason, bool $restock): Order
    {
        $order = $this->transition($order, OrderStatus::Returned, [
            'admin_notes' => trim(($order->admin_notes ? $order->admin_notes."\n" : '').'Retur: '.$reason),
        ]);
        if ($restock) {
            $this->stock->restock($order, 'Retur');
        }

        return $order;
    }

    /** Tandai dana sudah dikembalikan ke pembeli (sesudah refund manual atau lewat dashboard Midtrans). */
    public function markRefunded(Payment $payment, ?string $note = null): Payment
    {
        $this->payments->markRefunded($payment);
        if ($note) {
            $payment->forceFill(['notes' => $note])->save();
        }

        return $payment->refresh();
    }

    /** @param array<string, mixed> $attributes */
    private function transition(Order $order, OrderStatus $to, array $attributes = []): Order
    {
        return DB::transaction(function () use ($order, $to, $attributes): Order {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $order->status->canTransitionTo($to)) {
                throw new CheckoutException('Status '.$order->status->getLabel().' tidak bisa diubah ke '.$to->getLabel().'.');
            }

            $from = $order->status;
            $order->forceFill(['status' => $to, ...$attributes])->save();
            ActivityLog::record('order.status', $order, $from->getLabel().' ke '.$to->getLabel());

            return $order;
        });
    }
}
