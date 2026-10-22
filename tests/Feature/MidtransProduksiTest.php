<?php

namespace Tests\Feature;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Filament\Widgets\PaymentModeWidget;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Order;
use App\Models\User;
use App\Services\Midtrans\MidtransClient;
use App\Support\Cart;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Persiapan Midtrans production (owner 22 Okt 2026: "nanti jika sudah prod, kuberi kredensial. intinya yang tinggal
 * mengganti saja. pastikan semua sudah dibuat dari awal sampai akhir full"): pengaman key beda mode, cek key tanpa
 * transaksi, widget panel, dan pemberitahuan jujur ke pembeli selama masih sandbox.
 */
class MidtransProduksiTest extends TestCase
{
    use RefreshDatabase;

    private const PESAN_UJI = 'Pembayaran online sedang dalam proses aktivasi';

    /** @param  array<string, mixed>  $nilai */
    private function midtrans(array $nilai): MidtransClient
    {
        config(array_combine(array_map(fn (string $k): string => 'midtrans.'.$k, array_keys($nilai)), $nilai));

        return app(MidtransClient::class);
    }

    public function test_pengaman_mengenali_key_yang_tidak_cocok_dengan_mode(): void
    {
        $this->assertNull($this->midtrans(['is_production' => false, 'server_key' => 'SB-Mid-server-a', 'client_key' => 'SB-Mid-client-b'])->configProblem());
        $this->assertNull($this->midtrans(['is_production' => true, 'server_key' => 'Mid-server-a', 'client_key' => 'Mid-client-b'])->configProblem());
        // sandbox akun baru juga berawalan Mid- (key sandbox tehermasnack.id, 22 Okt 2026): BUKAN masalah
        $this->assertNull($this->midtrans(['is_production' => false, 'server_key' => 'Mid-server-a', 'client_key' => 'Mid-client-b'])->configProblem());

        $this->assertStringContainsString('masih key sandbox', (string) $this->midtrans(['is_production' => true, 'server_key' => 'SB-Mid-server-a', 'client_key' => 'SB-Mid-client-b'])->configProblem());
        $this->assertStringContainsString('beda bentuk', (string) $this->midtrans(['is_production' => true, 'server_key' => 'Mid-server-a', 'client_key' => 'SB-Mid-client-b'])->configProblem());
        $this->assertStringContainsString('belum diisi', (string) $this->midtrans(['server_key' => '', 'client_key' => 'SB-Mid-client-b'])->configProblem());
    }

    public function test_cek_key_tanpa_transaksi_dan_tidak_mencetak_isi_key(): void
    {
        Http::fake(['api.sandbox.midtrans.com/v2/*/status' => Http::response(['status_code' => '404', 'status_message' => "Transaction doesn't exist."])]);
        $this->artisan('midtrans:cek')
            ->expectsOutputToContain('mode: SANDBOX')
            ->expectsOutputToContain('server key: awalan SB- (sandbox akun lama)')
            ->expectsOutputToContain('KEY DITERIMA di mode SANDBOX')
            ->doesntExpectOutputToContain('UJICOBA')
            ->assertExitCode(0);
        Http::assertSent(fn ($request): bool => str_contains($request->url(), '/v2/CEK-KEY-') && $request->method() === 'GET');

        // key sandbox dipakai di mode production: Midtrans menjawab 401
        Http::fake(['api.midtrans.com/v2/*/status' => Http::response(['status_code' => '401', 'status_message' => 'Unknown Merchant server_key/id'])]);
        config(['midtrans.is_production' => true, 'midtrans.api_url' => 'https://api.midtrans.com']);
        $this->artisan('midtrans:cek')
            ->expectsOutputToContain('MASALAH: Mode production menyala, tapi key Midtrans masih key sandbox')
            ->expectsOutputToContain('KEY DITOLAK di mode PRODUCTION: kode 401')
            ->assertExitCode(1);
    }

    public function test_widget_panel_hanya_tampil_selama_sandbox_atau_konfigurasi_janggal(): void
    {
        $this->actingAs(User::factory()->owner()->create());
        $this->assertTrue(PaymentModeWidget::canView());
        // widget Filament dimuat lazy, jadi isinya diuji dari komponennya langsung
        Livewire::test(PaymentModeWidget::class)->assertSee('Mode uji (sandbox)')->assertSee('mengarahkan pembeli ke WhatsApp');

        $this->midtrans(['is_production' => true, 'server_key' => 'Mid-server-a', 'client_key' => 'Mid-client-b']);
        $this->assertFalse(PaymentModeWidget::canView());

        $this->midtrans(['is_production' => true, 'server_key' => 'SB-Mid-server-a', 'client_key' => 'SB-Mid-client-b']);
        $this->assertTrue(PaymentModeWidget::canView());
    }

    public function test_pembeli_diberi_tahu_selama_sandbox_dan_pemberitahuan_hilang_di_production(): void
    {
        Cart::set($this->makeProduct(10, ['price' => 10000])->id, 1);
        $order = Order::query()->create([
            'code' => 'TES-MID-0001', 'channel' => OrderChannel::Web, 'status' => OrderStatus::PendingPayment,
            'fulfillment' => Fulfillment::Pickup, 'customer_name' => 'Sari', 'customer_phone' => '6281234567890',
            'subtotal' => 10000, 'total' => 10000, 'payment_due_at' => now()->addDay(),
        ]);

        $checkout = Livewire::test(CheckoutPage::class)->html();
        $this->assertStringContainsString(self::PESAN_UJI, $checkout);
        // teks kecil di bawah tombol tidak menjanjikan halaman pembayaran Midtrans selama sandbox
        $this->assertStringContainsString('link WhatsApp untuk membayar', $checkout);
        $this->assertStringNotContainsString('halaman pembayaran Midtrans terbuka', $checkout);
        $this->withSession(['order_created' => true])->get($order->statusUrl())->assertOk()->assertSee(self::PESAN_UJI)
            ->assertSee('https://wa.me/6285292812328?text='.rawurlencode('Halo Teh Erma Snack, saya mau bayar pesanan TES-MID-0001 (Rp10.000).'), false)
            // popup Snap sandbox tidak terbuka sendiri menutupi pemberitahuan
            ->assertSee('autoOpen: false', false);

        config(['midtrans.is_production' => true, 'midtrans.snap_js' => 'https://app.midtrans.com/snap/snap.js']);
        $checkout = Livewire::test(CheckoutPage::class)->html();
        $this->assertStringNotContainsString(self::PESAN_UJI, $checkout);
        $this->assertStringContainsString('halaman pembayaran Midtrans terbuka', $checkout);
        $this->withSession(['order_created' => true])->get($order->statusUrl())->assertOk()->assertDontSee(self::PESAN_UJI)
            ->assertSee('https://app.midtrans.com/snap/snap.js', false)->assertSee('autoOpen: true', false);
    }
}
