<?php

namespace Tests\Feature;

use App\Models\User;
use App\Services\OrderCode;
use App\Services\PosService;
use App\Services\StockService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * order_id Midtrans wajib unik di seluruh riwayat merchant. Nomor pesanan mulai lagi dari 0001 tiap hari dan sesudah
 * database di-reset, dan database lokal serta production memakai merchant sandbox yang sama, jadi order_id yang cuma
 * nomor pesanan plus percobaan ditolak Midtrans sebagai duplikat.
 */
class MidtransReferenceTest extends TestCase
{
    use RefreshDatabase;

    public function test_reference_memuat_nomor_pesanan_percobaan_dan_bagian_acak(): void
    {
        $a = OrderCode::midtransReference('TES-261016-0001', 1);
        $b = OrderCode::midtransReference('TES-261016-0001', 1);

        $this->assertMatchesRegularExpression('/^TES-261016-0001-1-[A-Z0-9]{5}$/', $a);
        $this->assertNotSame($a, $b, 'nomor pesanan dan percobaan yang sama wajib tetap menghasilkan order_id berbeda');
        // batas order_id Midtrans 50 karakter (kolom payments.reference 60)
        $this->assertLessThanOrEqual(50, strlen(OrderCode::midtransReference('TES-261016-9999', 999)));
    }

    public function test_qris_kasir_mengirim_reference_unik_ke_midtrans(): void
    {
        Settings::set('stock.allow_negative', false);
        $kasir = User::factory()->kasir()->create();
        $product = $this->makeProduct(10);
        Http::fake([
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201',
                'transaction_status' => 'pending',
                'acquirer' => 'gopay',
                'qr_string' => '00020101021226',
                'actions' => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/uji/qr-code']],
            ]),
        ]);

        $pos = app(PosService::class);
        $shift = $pos->openShift($kasir, app(StockService::class)->webWarehouseId(), 0);
        $order = $pos->createOrder($shift, [$product->id => 2]);
        $payment = $pos->startQris($order);

        $this->assertMatchesRegularExpression('/^'.preg_quote($order->code, '/').'-1-[A-Z0-9]{5}$/', $payment->reference);
        Http::assertSent(fn (Request $request): bool => str_contains($request->url(), '/v2/charge')
            && $request['transaction_details']['order_id'] === $payment->reference);
    }
}
