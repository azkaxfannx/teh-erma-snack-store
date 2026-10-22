<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderStatus;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Order;
use App\Services\CheckoutService;
use App\Support\Cart;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Google Analytics 4: tag hanya di production dengan Measurement ID sah, event e-commerce tanpa data pribadi, dan
 * token halaman pesanan tidak pernah ikut terkirim ke Google.
 */
class AnalyticsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
    }

    private function gtagBlock(string $html): string
    {
        preg_match('#<script>\s*window\.dataLayer.*?</script>#s', $html, $m);

        return $m[0] ?? '';
    }

    public function test_tag_ga_hanya_di_production_dan_hanya_dengan_id_sah(): void
    {
        $this->makeProduct(5);
        $this->get('/')->assertOk()->assertDontSee('googletagmanager.com', false);

        $this->app['env'] = 'production';
        $html = $this->get('/')->assertOk()->getContent();
        // gtag.js disuntik sesudah load (tidak berebut bandwidth dengan gambar LCP); gtag() tetap ada sejak awal
        $blok = $this->gtagBlock($html);
        $this->assertStringContainsString("s.src = 'https://www.googletagmanager.com/gtag/js?id=G-XQL0WNBGSZ';", $blok);
        $this->assertStringContainsString("window.addEventListener('load'", $blok);
        $this->assertStringNotContainsString('<script async src="https://www.googletagmanager.com', $html);
        $this->assertStringContainsString("gtag('config', 'G-XQL0WNBGSZ'", $blok);

        Settings::set('seo.ga4_id', 'UA-12345-1');
        $this->get('/')->assertDontSee('googletagmanager.com', false);

        Settings::set('seo.ga4_id', ' g-abc12345 ');
        $this->get('/')->assertSee('gtag/js?id=G-ABC12345', false);

        Settings::set('seo.ga4_id', null);
        $this->get('/')->assertDontSee('googletagmanager.com', false);
    }

    public function test_halaman_pesanan_tidak_mengirim_token_ke_ga_dan_purchase_hanya_sekali_saat_lunas(): void
    {
        Http::fake(['rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
            ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
        ]])]);
        $product = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'sku' => 'KUU']);
        $order = app(CheckoutService::class)->placeWebOrder([$product->id => 2], [
            'name' => 'Budi Pembeli', 'phone' => '0812-3456-7890', 'email' => 'budi@example.com', 'fulfillment' => 'delivery',
            'address_line' => 'Jl. Melati No. 5', 'destination_id' => 19032, 'destination_label' => 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213',
            'subdistrict' => 'TAMBAKREJA', 'district' => 'CILACAP SELATAN', 'city' => 'CILACAP', 'province' => 'JAWA TENGAH', 'postal_code' => '53213',
            'courier_code' => 'jne', 'courier_service' => 'REG',
        ]);
        $this->app['env'] = 'production';

        $html = $this->get($order->statusUrl())->assertOk()->getContent();
        $gtag = $this->gtagBlock($html);
        $this->assertStringContainsString('<meta name="referrer" content="no-referrer">', $html);
        $this->assertStringContainsString('page_location', $gtag);
        $this->assertStringContainsString($order->code, $gtag);
        $this->assertStringNotContainsString($order->access_token, $gtag);
        $this->assertStringNotContainsString("'purchase'", $html);

        $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();
        $html = $this->get($order->statusUrl())->assertOk()->getContent();
        $this->assertStringContainsString("gtag('event', 'purchase'", $html);
        $this->assertStringContainsString('ga-purchase-', $html);
        // event pembelian tidak membawa nama, nomor, email, atau alamat pembeli
        preg_match("#gtag\('event', 'purchase', (.*?)\);#s", $html, $m);
        foreach (['Budi', '0812', '6281234567890', 'budi@example.com', 'Melati'] as $pribadi) {
            $this->assertStringNotContainsString($pribadi, $m[1]);
        }
        $this->assertStringNotContainsString($order->access_token, $m[1]);

        $order->forceFill(['status' => OrderStatus::Cancelled])->save();
        $this->assertStringNotContainsString("'purchase'", $this->get($order->statusUrl())->getContent());
    }

    /**
     * add_to_cart dikirim store keranjang di BROWSER (resources/js/keranjang.js) dari data item yang dirender server di
     * tombol tambah; nilai dan jumlahnya dicek di uji browser. Di sini: data item GA ada di tombol, dan begin_checkout.
     */
    public function test_tombol_tambah_membawa_data_item_ga_dan_mulai_checkout_mengirim_event_ga(): void
    {
        $product = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'sku' => 'KUU', 'price' => 10000]);

        $data = Cart::itemData($product);
        $this->assertSame(['item_id' => 'KUU', 'item_name' => 'Keripik Ubi Ungu'], array_intersect_key($data['ga'], ['item_id' => 1, 'item_name' => 1]));
        $this->assertSame(10000, $data['harga']);
        $this->assertSame(10, $data['maks']);
        $this->get('/produk/'.$product->slug)->assertOk()->assertSee('item_id', false)->assertSee('$store.keranjang.tambah(', false);

        $this->putJson('/keranjang', ['items' => [$product->id => 10]])->assertOk();
        Livewire::test(CheckoutPage::class)
            ->assertDispatched('ga-event', fn (string $e, array $p): bool => $p['name'] === 'begin_checkout' && $p['data']['value'] === 100000);
    }

    public function test_order_tanpa_bayar_tidak_dihitung_purchase(): void
    {
        $this->assertSame(0, Order::query()->count());
        $this->app['env'] = 'production';
        $this->get('/keranjang')->assertOk()->assertDontSee("'purchase'", false);
    }
}
