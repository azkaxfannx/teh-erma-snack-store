<?php

namespace Tests\Feature\Shop;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Jam buka dari owner (22 Okt 2026): 24 jam setiap hari, termasuk ambil sendiri, karena waktu ambil dikonfirmasi lewat
 * WhatsApp dulu. Kalimat konfirmasi itu wajib ikut di setiap tempat jam buka tampil untuk ambil sendiri, supaya
 * "24 jam" tidak terbaca boleh datang ke alamat kapan saja tanpa kabar.
 */
class JamBukaTest extends TestCase
{
    use RefreshDatabase;

    public function test_kontak_llms_dan_pesanan_ambil_sendiri_menulis_jam_buka_dan_konfirmasi_whatsapp(): void
    {
        $kontak = $this->get('/kontak')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#<p class="label !mb-1">Jam buka</p>\s*<p>24 jam, setiap hari</p>#', $kontak);
        $this->assertStringContainsString('konfirmasi waktu ambil lewat WhatsApp dulu', $kontak);

        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString('- Jam buka: 24 jam, setiap hari', $llms);
        $this->assertStringContainsString('bisa ambil sendiri (konfirmasi waktu ambil lewat WhatsApp dulu)', $llms);

        $order = Order::query()->create([
            'code' => 'TES-JAM-0001', 'channel' => OrderChannel::Web, 'status' => OrderStatus::Processing,
            'fulfillment' => Fulfillment::Pickup, 'customer_name' => 'Sari', 'customer_phone' => '6281234567890',
            'paid_at' => now(), 'processed_at' => now(),
        ]);
        $html = $this->get($order->statusUrl())->assertOk()->getContent();
        $this->assertStringContainsString('<p>Jam buka: 24 jam, setiap hari</p>', $html);
        $this->assertMatchesRegularExpression('#Konfirmasi waktu ambil lewat <a href="https://wa\.me/6285292812328[^"]*"[^>]*>WhatsApp</a> dulu#', $html);
    }

    public function test_jam_buka_dikosongkan_di_panel_blok_hilang(): void
    {
        Settings::set('store.opening_hours', null);

        $this->assertStringNotContainsString('Jam buka', $this->get('/kontak')->assertOk()->getContent());
        $this->assertStringNotContainsString('Jam buka', $this->get('/llms.txt')->assertOk()->getContent());
    }
}
