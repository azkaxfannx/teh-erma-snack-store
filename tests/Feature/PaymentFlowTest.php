<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Models\PaymentNotification;
use App\Models\SoundEvent;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\CheckoutService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

class PaymentFlowTest extends TestCase
{
    use RefreshDatabase;

    private const SERVER_KEY = 'SB-Mid-server-UJICOBA';

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        User::factory()->owner()->create();
    }

    private function fakeRajaOngkir(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/api/v1/calculate/domestic-cost' => Http::response([
                'meta' => ['code' => 200, 'status' => 'success'],
                'data' => [
                    ['name' => 'Jalur Nugraha Ekakurir (JNE)', 'code' => 'jne', 'service' => 'REG', 'description' => 'Layanan Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
                    ['name' => 'AnterAja', 'code' => 'anteraja', 'service' => 'DOK', 'description' => 'Anteraja Document', 'cost' => 4000, 'etd' => '1 day'],
                ],
            ]),
        ]);
    }

    /** @param array<string, mixed> $status */
    private function fakeMidtrans(array $status = ['transaction_status' => 'pending']): void
    {
        Http::fake([
            'rajaongkir.komerce.id/*' => Http::response([
                'meta' => ['code' => 200],
                'data' => [['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day']],
            ]),
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-token-uji', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/uji'], 201),
            'api.sandbox.midtrans.com/v2/*/status' => Http::response($status + ['status_code' => '200']),
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '200', 'transaction_status' => 'cancel']),
            // expire yang berhasil dijawab HTTP 200 dengan status_code 407 (production 2 Nov 2026)
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '407', 'transaction_status' => 'expire']),
        ]);
    }

    private function placeOrder(int $qty = 2): Order
    {
        $product = $this->makeProduct(10);

        return app(CheckoutService::class)->placeWebOrder([$product->id => $qty], [
            'name' => 'Budi Pembeli',
            'phone' => '0812-3456-7890',
            'email' => 'budi@example.com',
            'fulfillment' => 'delivery',
            'address_line' => 'Jl. Melati No. 5',
            'destination_id' => 19032,
            'destination_label' => 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213',
            'subdistrict' => 'TAMBAKREJA', 'district' => 'CILACAP SELATAN', 'city' => 'CILACAP', 'province' => 'JAWA TENGAH', 'postal_code' => '53213',
            'courier_code' => 'jne',
            'courier_service' => 'REG',
        ]);
    }

    /** @return array<string, mixed> */
    private function notification(Payment $payment, string $status, ?int $gross = null, string $statusCode = '200'): array
    {
        $gross = number_format($gross ?? $payment->amount, 2, '.', '');

        return [
            'order_id' => $payment->reference,
            'status_code' => $statusCode,
            'gross_amount' => $gross,
            'transaction_status' => $status,
            'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678901']],
            'fraud_status' => 'accept',
            'signature_key' => hash('sha512', $payment->reference.$statusCode.$gross.self::SERVER_KEY),
        ];
    }

    public function test_checkout_menghitung_ulang_ongkir_di_server_dan_mereservasi_stok(): void
    {
        $this->fakeRajaOngkir();
        $order = $this->placeOrder(2);

        $this->assertSame(OrderStatus::PendingPayment, $order->status);
        $this->assertSame(20000, $order->subtotal);
        $this->assertSame(12000, $order->shipping_cost);
        $this->assertSame(32000, $order->total);
        $this->assertSame('6281234567890', $order->customer_phone);
        $this->assertNotNull($order->stock_reserved_at);
        $this->assertSame(2, StockLevel::query()->value('reserved'));
        $this->assertMatchesRegularExpression('/^TES-\d{6}-0001$/', $order->code);
    }

    public function test_layanan_dokumen_tidak_bisa_dipilih_walau_dikirim_browser(): void
    {
        $this->fakeRajaOngkir();
        $product = $this->makeProduct(10);

        $this->expectException(\App\Exceptions\CheckoutException::class);
        app(CheckoutService::class)->placeWebOrder([$product->id => 1], [
            'name' => 'Budi', 'phone' => '081234567890', 'fulfillment' => 'delivery', 'address_line' => 'Jl. A',
            'destination_id' => 19032, 'courier_code' => 'anteraja', 'courier_service' => 'DOK',
        ]);
    }

    public function test_snap_dibuat_dengan_total_item_sama_dengan_gross_dan_header_notifikasi(): void
    {
        $this->fakeMidtrans();
        $order = $this->placeOrder(2);

        $payment = app(CheckoutService::class)->startSnapPayment($order);

        $this->assertMatchesRegularExpression('/^'.preg_quote($order->code, '/').'-1-[A-Z0-9]{5}$/', $payment->reference);
        $this->assertSame('snap-token-uji', $payment->snap_token);
        Http::assertSent(function (Request $request) use ($order): bool {
            if (! str_contains($request->url(), 'snap/v1/transactions')) {
                return false;
            }
            $sum = collect($request['item_details'])->sum(fn ($i) => $i['price'] * $i['quantity']);

            return $request['transaction_details']['gross_amount'] === $order->total
                && $sum === $order->total
                && $request->hasHeader('X-Override-Notification', route('midtrans.notification'))
                && str_contains($request['callbacks']['finish'], $order->access_token);
        });

        // dipanggil lagi = pakai token yang sama, tidak membuat transaksi baru
        $again = app(CheckoutService::class)->startSnapPayment($order);
        $this->assertSame($payment->id, $again->id);
    }

    public function test_notifikasi_signature_palsu_ditolak_tanpa_mengubah_apa_pun(): void
    {
        $this->fakeMidtrans(['transaction_status' => 'settlement', 'gross_amount' => '32000.00']);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        $payload = $this->notification($payment, 'settlement');
        $payload['signature_key'] = str_repeat('a', 128);

        $this->postJson(route('midtrans.notification'), $payload)->assertOk()->assertJson(['ok' => false]);

        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame('invalid_signature', PaymentNotification::query()->value('result'));
    }

    public function test_settlement_melunasi_sekali_walau_notifikasi_datang_dobel(): void
    {
        $this->fakeMidtrans([
            'transaction_status' => 'settlement', 'gross_amount' => '32000.00', 'payment_type' => 'bank_transfer',
            'va_numbers' => [['bank' => 'bca', 'va_number' => '12345678901']], 'settlement_time' => '2026-10-16 10:00:00',
        ]);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        $payload = $this->notification($payment, 'settlement');
        $this->postJson(route('midtrans.notification'), $payload)->assertOk()->assertJson(['ok' => true, 'result' => 'paid']);
        $this->postJson(route('midtrans.notification'), $payload)->assertOk()->assertJson(['result' => 'already_paid']);

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->stock_committed_at);
        $level = StockLevel::query()->first();
        $this->assertSame(8, $level->on_hand);
        $this->assertSame(0, $level->reserved);
        $this->assertSame(1, SoundEvent::query()->count());
        $this->assertSame('Pesanan online dibayar, tiga puluh dua ribu rupiah.', SoundEvent::query()->value('text'));
        $this->assertSame('BCA Virtual Account', $payment->fresh()->channelLabel());
    }

    public function test_nominal_beda_tidak_pernah_melunasi(): void
    {
        $this->fakeMidtrans(['transaction_status' => 'settlement', 'gross_amount' => '1000.00']);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        $this->postJson(route('midtrans.notification'), $this->notification($payment, 'settlement', 1000))
            ->assertOk()->assertJson(['result' => 'amount_mismatch']);

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_expire_membatalkan_pesanan_dan_melepas_reservasi(): void
    {
        $this->fakeMidtrans(['transaction_status' => 'expire', 'gross_amount' => '32000.00']);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        $this->postJson(route('midtrans.notification'), $this->notification($payment, 'expire', null, '407'))
            ->assertOk()->assertJson(['result' => 'expired']);

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, StockLevel::query()->value('reserved'));
        $this->assertSame(10, StockLevel::query()->value('on_hand'));
    }

    public function test_bayar_sesudah_dibatalkan_tetap_lunas_dengan_catatan_admin(): void
    {
        $this->fakeMidtrans(['transaction_status' => 'settlement', 'gross_amount' => '32000.00']);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);
        app(\App\Services\PaymentService::class)->markFailed($payment, PaymentStatus::Expired, 'uji');
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);

        // Midtrans tetap mengirim settlement (misalnya pembeli membayar VA di detik terakhir)
        $payment->forceFill(['status' => PaymentStatus::Pending])->save();
        $this->postJson(route('midtrans.notification'), $this->notification($payment, 'settlement'))->assertOk();

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertStringContainsString('SESUDAH pesanan dibatalkan', (string) $order->admin_notes);
        $this->assertSame(8, StockLevel::query()->value('on_hand'));
    }

    public function test_sinkron_terjadwal_mengkedaluwarsakan_pembayaran_yang_tidak_pernah_dibayar(): void
    {
        Http::fake([
            'rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'cost' => 12000, 'etd' => '2']]]),
            'app.sandbox.midtrans.com/*' => Http::response(['token' => 't', 'redirect_url' => 'u'], 201),
            // Snap yang metode bayarnya belum pernah dipilih: Status API menjawab 404
            'api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404', 'status_message' => 'Transaction doesn\'t exist.'], 404),
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response(['status_code' => '404'], 404),
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response(['status_code' => '404'], 404),
        ]);
        $order = $this->placeOrder(2);
        $payment = app(CheckoutService::class)->startSnapPayment($order);
        $payment->forceFill(['created_at' => now()->subDays(2), 'expires_at' => now()->subHour()])->save();

        $this->artisan('toko:sinkron-pembayaran')->assertSuccessful();

        $this->assertSame(PaymentStatus::Expired, $payment->fresh()->status);
        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(0, StockLevel::query()->value('reserved'));
    }
}
