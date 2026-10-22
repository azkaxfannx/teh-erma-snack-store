<?php

namespace App\Services;

use App\Enums\CustomerType;
use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Payment;
use App\Notifications\EmailPesanan;
use App\Notifications\KabarPesanan;
use App\Services\Midtrans\MidtransClient;
use App\Services\Pricing\OrderPricing;
use App\Services\Pricing\PriceQuote;
use App\Services\Shipping\ShippingService;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Support\Facades\DB;
use RuntimeException;

/**
 * Checkout toko online (tamu, tanpa akun): validasi ulang harga dan ongkir di server, buat pesanan, reservasi stok,
 * lalu buat transaksi Snap. Dipakai halaman checkout web dan API app.
 */
class CheckoutService
{
    public function __construct(
        private readonly OrderPricing $pricing,
        private readonly ShippingService $shipping,
        private readonly StockService $stock,
        private readonly CustomerService $customers,
        private readonly MidtransClient $midtrans,
    ) {}

    /**
     * @param  array<int|string,int>  $cart  product_id => qty
     * @param  array<string, mixed>  $data  data pembeli yang SUDAH divalidasi (lihat CheckoutRequest rules)
     */
    public function placeWebOrder(array $cart, array $data, OrderChannel $channel = OrderChannel::Web): Order
    {
        $fulfillment = Fulfillment::from($data['fulfillment'] ?? Fulfillment::Delivery->value);
        if ($fulfillment === Fulfillment::Pickup && ! Settings::get('shipping.pickup_enabled', true)) {
            throw new CheckoutException('Ambil sendiri sedang tidak tersedia. Pilih dikirim kurir.');
        }

        $quote = $this->pricing->quote($cart);
        if ($quote->isEmpty()) {
            throw new CheckoutException('Keranjang masih kosong.');
        }

        $maxQty = (int) Settings::get('checkout.max_qty_per_item', 200);
        foreach ($quote->lines as $line) {
            if ($line->qty > $maxQty) {
                throw new CheckoutException("Maksimal {$maxQty} pcs per produk untuk sekali pesan. Untuk jumlah besar, hubungi kami lewat WhatsApp.");
            }
        }

        $minOrder = (int) Settings::get('checkout.min_order_amount', 0);
        if ($minOrder > 0 && $quote->subtotal < $minOrder) {
            throw new CheckoutException('Minimal belanja '.\App\Support\Money::rupiah($minOrder).'.');
        }

        $shippingOption = null;
        if ($fulfillment === Fulfillment::Delivery) {
            $destinationId = (int) ($data['destination_id'] ?? 0);
            if ($destinationId <= 0) {
                throw new CheckoutException('Pilih kelurahan atau kecamatan tujuan dulu.');
            }
            $shippingOption = $this->shipping->findOption(
                $destinationId,
                $quote->weightGram,
                (string) ($data['courier_code'] ?? ''),
                (string) ($data['courier_service'] ?? ''),
            );
            if ($shippingOption === null) {
                throw new CheckoutException('Pilihan kurir tidak tersedia lagi. Pilih ulang kurirnya.');
            }
            $quote = $this->pricing->quote($cart, CustomerType::Retail, $shippingOption->cost);
        }

        $phone = Phone::normalize($data['phone'] ?? null);
        if ($phone === null) {
            throw new CheckoutException('Nomor WhatsApp tidak valid.');
        }

        $order = DB::transaction(function () use ($quote, $data, $fulfillment, $shippingOption, $phone, $channel): Order {
            $customer = $this->customers->upsert(
                (string) $data['name'],
                $phone,
                $data['email'] ?? null,
                $data['city'] ?? null,
            );

            $windowMinutes = max(15, (int) Settings::get('checkout.payment_window_minutes', 1440));

            $order = OrderCode::withUniqueCode(fn (string $code): Order => Order::query()->create([
                'code' => $code,
                'channel' => $channel,
                'status' => OrderStatus::PendingPayment,
                'fulfillment' => $fulfillment,
                'customer_id' => $customer?->id,
                'customer_name' => (string) $data['name'],
                'customer_phone' => $phone,
                'customer_email' => $data['email'] ?? null,
                'recipient_name' => $fulfillment === Fulfillment::Delivery ? ($data['recipient_name'] ?? $data['name']) : null,
                'recipient_phone' => $fulfillment === Fulfillment::Delivery ? (Phone::normalize($data['recipient_phone'] ?? null) ?? $phone) : null,
                'address_line' => $fulfillment === Fulfillment::Delivery ? ($data['address_line'] ?? null) : null,
                'subdistrict' => $data['subdistrict'] ?? null,
                'district' => $data['district'] ?? null,
                'city' => $data['city'] ?? null,
                'province' => $data['province'] ?? null,
                'postal_code' => $data['postal_code'] ?? null,
                'destination_id' => $fulfillment === Fulfillment::Delivery ? (int) $data['destination_id'] : null,
                'destination_label' => $data['destination_label'] ?? null,
                'courier_code' => $shippingOption?->courierCode,
                'courier_name' => $shippingOption?->courierName,
                'courier_service' => $shippingOption?->service,
                'courier_etd' => $shippingOption?->etd,
                'total_weight_gram' => $quote->weightGram,
                'subtotal' => $quote->subtotal,
                'discount' => $quote->discount,
                'shipping_cost' => $quote->shippingCost,
                'total' => $quote->total,
                'notes' => $data['notes'] ?? null,
                'warehouse_id' => $this->stock->webWarehouseId(),
                'payment_due_at' => now()->addMinutes($windowMinutes),
            ]));

            $this->storeItems($order, $quote);
            $this->stock->reserve($order);

            return $order->refresh();
        });

        // sesudah commit: email "tinggal bayar" berisi link halaman pesanan (hanya kalau pembeli mengisi email)
        KabarPesanan::kirim($order, EmailPesanan::TERCATAT);

        return $order;
    }

    /** Simpan baris item dari hasil hitung (harga snapshot saat pesan). */
    public function storeItems(Order $order, PriceQuote $quote): void
    {
        foreach ($quote->lines as $line) {
            OrderItem::query()->create([
                'order_id' => $order->id,
                'product_id' => $line->product->id,
                'sku' => $line->product->sku,
                'name' => $line->product->name,
                'price' => $line->unitPrice,
                'qty' => $line->qty,
                'line_total' => $line->lineTotal,
                'weight_gram' => $line->product->chargeableWeightGram(),
                'cost_price' => $line->product->latestUnitCost(),
            ]);
        }
    }

    /**
     * Buat (atau pakai ulang) transaksi Snap untuk pesanan yang masih menunggu bayar.
     * Satu order_id Midtrans hanya untuk satu transaksi, jadi tiap percobaan memakai suffix -1, -2, dan seterusnya.
     */
    public function startSnapPayment(Order $order): Payment
    {
        $order->refresh();
        if ($order->status !== OrderStatus::PendingPayment) {
            throw new CheckoutException('Pesanan ini tidak sedang menunggu pembayaran.');
        }
        if ($order->payment_due_at && $order->payment_due_at->isPast()) {
            throw new CheckoutException('Batas waktu bayar pesanan ini sudah lewat.');
        }

        $existing = $order->payments()
            ->where('method', PaymentMethod::MidtransSnap->value)
            ->where('status', PaymentStatus::Pending->value)
            ->whereNotNull('snap_token')
            ->latest('id')
            ->first();
        if ($existing && (! $existing->expires_at || $existing->expires_at->isFuture())) {
            return $existing;
        }

        if (! $this->stock->hasActiveReservation($order)) {
            $this->stock->reserve($order);
        }

        $attempt = (int) $order->payments()->count() + 1;
        $reference = OrderCode::midtransReference($order->code, $attempt);
        $items = $this->midtransItems($order);

        $sum = array_sum(array_map(fn (array $i): int => $i['price'] * $i['quantity'], $items));
        if ($sum !== (int) $order->total) {
            throw new RuntimeException("Total item {$sum} beda dengan total pesanan {$order->total} untuk {$order->code}.");
        }

        $minutes = max(15, (int) ceil(now()->diffInSeconds($order->payment_due_at ?? now()->addDay(), true) / 60));

        $payload = [
            'transaction_details' => [
                'order_id' => $reference,
                'gross_amount' => (int) $order->total,
            ],
            'item_details' => $items,
            'customer_details' => array_filter([
                'first_name' => mb_substr($order->customer_name, 0, 50),
                'email' => $order->customer_email,
                'phone' => $order->customer_phone ? '+'.$order->customer_phone : null,
                'shipping_address' => $order->address_line ? array_filter([
                    'first_name' => mb_substr((string) $order->recipient_name, 0, 50),
                    'phone' => $order->recipient_phone ? '+'.$order->recipient_phone : null,
                    'address' => mb_substr((string) $order->address_line, 0, 200),
                    'city' => $order->city,
                    'postal_code' => $order->postal_code,
                    'country_code' => 'IDN',
                ]) : null,
            ]),
            'callbacks' => ['finish' => $order->statusUrl()],
            'expiry' => [
                'start_time' => now()->format('Y-m-d H:i:s O'),
                'unit' => 'minute',
                'duration' => $minutes,
            ],
        ];

        $enabled = array_values(array_filter((array) Settings::get('checkout.enabled_payments', [])));
        if ($enabled !== []) {
            $payload['enabled_payments'] = $enabled;
        }

        $snap = $this->midtrans->createSnap($payload);

        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::MidtransSnap,
            'reference' => $reference,
            'attempt' => $attempt,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
            'expires_at' => now()->addMinutes($minutes),
            'snap_token' => $snap['token'],
            'redirect_url' => $snap['redirect_url'],
        ]);
    }

    /**
     * item_details dari baris pesanan yang tersimpan (bukan dihitung ulang dari harga hari ini), jadi yang ditagih
     * Midtrans persis yang tertulis di pesanan.
     *
     * @return list<array{id:string, price:int, quantity:int, name:string}>
     */
    public function midtransItems(Order $order): array
    {
        $items = [];
        foreach ($order->items()->get() as $item) {
            $items[] = [
                'id' => (string) ($item->sku ?: 'ITEM-'.$item->id),
                'price' => (int) $item->price,
                'quantity' => (int) $item->qty,
                'name' => mb_substr($item->name, 0, 50),
            ];
        }
        if ($order->shipping_cost > 0) {
            $items[] = [
                'id' => 'ONGKIR',
                'price' => (int) $order->shipping_cost,
                'quantity' => 1,
                'name' => mb_substr(trim('Ongkir '.$order->courier_name.' '.$order->courier_service), 0, 50),
            ];
        }
        if ($order->discount > 0) {
            $items[] = [
                'id' => 'POTONGAN',
                'price' => -((int) $order->discount),
                'quantity' => 1,
                'name' => 'Potongan harga',
            ];
        }

        return $items;
    }
}
