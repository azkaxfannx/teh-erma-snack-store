<?php

namespace Tests\Feature\Shop;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Filament\Resources\Orders\Tables\OrdersTable;
use App\Livewire\Shop\CheckoutPage;
use App\Models\Order;
use App\Models\Page;
use App\Services\Shipping\ShippingOption;
use App\Services\Shipping\ShippingService;
use App\Support\Cart;
use App\Support\Settings;
use App\Support\ShippingSchedule;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Jadwal kirim owner 22 Okt 2026: "checkout di bawah jam 4 sore, itu langsung dikirim hari itu juga". Satu sumber
 * (ShippingSchedule) untuk halaman produk, checkout, halaman pesanan, halaman Pengiriman, llms.txt, data terstruktur
 * (ShippingService global yang dirujuk Offer lewat @id), dan kolom jadwal kirim di panel.
 */
class JadwalKirimTest extends TestCase
{
    use RefreshDatabase;

    private const TUJUAN = 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213';

    private function wib(string $waktu): Carbon
    {
        return Carbon::parse($waktu, 'Asia/Jakarta');
    }

    private function order(OrderStatus $status, Fulfillment $cara, Carbon $paidAt, string $code = 'TES-JDW-0001'): Order
    {
        return Order::query()->create([
            'code' => $code, 'channel' => OrderChannel::Web, 'status' => $status, 'fulfillment' => $cara,
            'customer_name' => 'Sari', 'customer_phone' => '6281234567890', 'paid_at' => $paidAt,
        ]);
    }

    /** @return \Illuminate\Support\Collection<int, array<string, mixed>> semua simpul JSON-LD di halaman */
    private function simpul(string $html): \Illuminate\Support\Collection
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);

        return collect($m[1])->flatMap(function (string $json): array {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);

            return $data['@graph'] ?? [$data];
        });
    }

    public function test_lunas_sebelum_cutoff_dikirim_hari_itu_dan_sesudahnya_besok(): void
    {
        // Kamis 22 Okt 2026
        $this->assertSame('2026-10-22', ShippingSchedule::dispatchDate($this->wib('2026-10-22 15:59'))->toDateString());
        $this->assertSame('2026-10-23', ShippingSchedule::dispatchDate($this->wib('2026-10-22 16:00'))->toDateString());
        $this->assertSame('2026-10-23', ShippingSchedule::dispatchDate($this->wib('2026-10-22 23:30'))->toDateString());
        // waktu UTC diubah ke WIB dulu: 08:59 UTC = 15:59 WIB, 09:00 UTC = 16:00 WIB
        $this->assertSame('2026-10-22', ShippingSchedule::dispatchDate(Carbon::parse('2026-10-22 08:59', 'UTC'))->toDateString());
        $this->assertSame('2026-10-23', ShippingSchedule::dispatchDate(Carbon::parse('2026-10-22 09:00', 'UTC'))->toDateString());

        $this->assertSame('Lunas sebelum 16.00 WIB, dikirim hari itu juga', ShippingSchedule::shortLine());
        $this->assertSame(
            'Pesanan yang lunas sebelum 16.00 WIB dikirim hari itu juga, baik lewat ekspedisi maupun kurir sameday. '
            .'Pesanan yang lunas sesudah 16.00 WIB dikirim di hari kirim berikutnya. Pengiriman berjalan setiap hari.',
            ShippingSchedule::policySentence(),
        );
    }

    public function test_jam_dan_hari_kirim_bisa_diatur_dan_nilai_rusak_jatuh_ke_bawaan(): void
    {
        Settings::setMany(['shipping.cutoff_time' => '14:30:00', 'shipping.dispatch_days' => ['1', '2', '3', '4', '5', '6']]);
        $this->assertSame('14.30', ShippingSchedule::cutoffLabel());
        $this->assertSame('Senin sampai Sabtu', ShippingSchedule::daysPhrase());
        $this->assertSame('Lunas sebelum 14.30 WIB, dikirim hari itu juga (pengiriman Senin sampai Sabtu)', ShippingSchedule::shortLine());
        $this->assertStringEndsWith('Pengiriman berjalan Senin sampai Sabtu.', ShippingSchedule::policySentence());
        // Sabtu 24 Okt sesudah cut-off dan Minggu 25 Okt: dikirim Senin 26 Okt
        $this->assertSame('2026-10-26', ShippingSchedule::dispatchDate($this->wib('2026-10-24 15:00'))->toDateString());
        $this->assertSame('2026-10-26', ShippingSchedule::dispatchDate($this->wib('2026-10-25 09:00'))->toDateString());
        $this->assertSame('14:30:00+07:00', ShippingSchedule::handlingTimeLd()['cutoffTime']);
        $this->assertCount(6, ShippingSchedule::handlingTimeLd()['businessDays']);

        Settings::set('shipping.dispatch_days', ['5', '1', '3']);
        $this->assertSame('Senin, Rabu, dan Jumat', ShippingSchedule::daysPhrase());

        Settings::setMany(['shipping.cutoff_time' => 'jam empat', 'shipping.dispatch_days' => []]);
        $this->assertSame('16:00', ShippingSchedule::cutoff());
        $this->assertTrue(ShippingSchedule::everyDay());
    }

    public function test_frasa_relatif_tidak_menjanjikan_tanggal_yang_sudah_lewat(): void
    {
        $this->travelTo($this->wib('2026-10-22 10:00'));
        $this->assertSame('hari ini', ShippingSchedule::dispatchPhrase($this->wib('2026-10-22 09:00')));
        $this->assertSame('besok', ShippingSchedule::dispatchPhrase($this->wib('2026-10-22 17:00')));
        $this->assertNull(ShippingSchedule::dispatchPhrase($this->wib('2026-10-20 09:00')));

        Settings::set('shipping.dispatch_days', ['1', '2', '3', '4']);
        $this->assertSame('Senin, 26 Oktober', ShippingSchedule::dispatchPhrase($this->wib('2026-10-22 17:00')));
    }

    public function test_halaman_produk_llms_dan_data_terstruktur_memakai_jadwal_yang_sama(): void
    {
        $product = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu']);
        $html = $this->get(route('products.show', $product))->assertOk()->getContent();

        $this->assertStringContainsString('Lunas sebelum 16.00 WIB, dikirim hari itu juga.', $html);
        $this->assertStringContainsString(e(ShippingSchedule::policySentence()).' Ongkir dan pilihan kurir', $html);
        $this->assertStringNotContainsString('Siap dikirim', $html);

        $simpul = $this->simpul($html);
        $layanan = $simpul->firstWhere('@type', 'OnlineStore')['hasShippingService'];
        $this->assertSame(url('/pengiriman').'#kebijakan-pengiriman', $layanan['@id']);
        $this->assertSame('ShippingService', $layanan['@type']);
        $this->assertSame('16:00:00+07:00', $layanan['handlingTime']['cutoffTime']);
        $this->assertSame(0, $layanan['handlingTime']['duration']['value']);
        $this->assertSame('https://schema.org/Sunday', $layanan['handlingTime']['businessDays'][6]);
        $kondisi = $layanan['shippingConditions'][0];
        $this->assertSame('ID', $kondisi['shippingDestination']['addressCountry']);
        $this->assertSame([1, 7, 'DAY'], [$kondisi['transitTime']['duration']['minValue'], $kondisi['transitTime']['duration']['maxValue'], $kondisi['transitTime']['duration']['unitCode']]);
        // tarif tidak ditulis: ongkir dihitung RajaOngkir per kota dan berat
        $this->assertArrayNotHasKey('shippingRate', $kondisi);
        // Offer cuma merujuk kebijakan global lewat @id (aturan Google untuk rujukan lintas halaman)
        $this->assertSame(
            ['@type' => 'OfferShippingDetails', 'hasShippingService' => ['@id' => $layanan['@id']]],
            $simpul->firstWhere('@type', 'Product')['offers']['shippingDetails'],
        );

        $llms = $this->get('/llms.txt')->assertOk()->getContent();
        $this->assertStringContainsString(ShippingSchedule::policySentence(), $llms);
        $this->assertStringNotContainsString('hari kerja sesudah dibayar', $llms);
    }

    public function test_halaman_pengiriman_menulis_jadwal_dari_token(): void
    {
        $this->seed(ContentSeeder::class);
        Settings::set('shipping.cutoff_time', '15:00');

        $html = $this->get('/pengiriman')->assertOk()->getContent();
        $this->assertStringContainsString(e(ShippingSchedule::policySentence()), $html);
        $this->assertStringContainsString('lunas sebelum 15.00 WIB', $html);
        $this->assertStringNotContainsString('{jadwal_kirim}', $html);
        $this->assertStringNotContainsString('hari libur nasional', $html);
    }

    public function test_migrasi_mengganti_paragraf_bawaan_lama_saja_dan_aman_dijalankan_ulang(): void
    {
        $migrasi = require database_path('migrations/2026_10_22_000100_update_shipping_page_for_cutoff.php');
        $isi = "<h2>Waktu proses</h2>\n%s\n<h2>Nomor resi</h2>";
        $kirim = Page::query()->create(['slug' => 'pengiriman', 'title' => 'Kebijakan Pengiriman', 'body' => sprintf($isi, $migrasi::OLD), 'is_published' => true]);

        $migrasi->up();
        $this->assertSame(sprintf($isi, $migrasi::NEW), $kirim->fresh()->body);
        $migrasi->up();
        $this->assertSame(sprintf($isi, $migrasi::NEW), $kirim->fresh()->body);

        // suntingan pemilik tidak disentuh
        $kirim->update(['body' => '<p>Kami kirim tiap Senin dan Kamis.</p>']);
        $migrasi->up();
        $this->assertSame('<p>Kami kirim tiap Senin dan Kamis.</p>', $kirim->fresh()->body);
    }

    public function test_checkout_menulis_jadwal_kirim_di_bawah_pilihan_kurir(): void
    {
        Http::fake(['rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
            ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
        ]])]);
        Cart::set($this->makeProduct(10, ['price' => 10000])->id, 2);

        $html = Livewire::test(CheckoutPage::class)->set('destinationId', 19032)->set('destinationLabel', self::TUJUAN)->html();
        $this->assertStringContainsString('estimasi 2-3 hari', $html);
        $this->assertStringContainsString('Lunas sebelum 16.00 WIB, dikirim hari itu juga. Estimasi di atas adalah lama perjalanan kurir sesudah paket diserahkan.', $html);
    }

    public function test_halaman_pesanan_dan_panel_menulis_jadwal_kirim(): void
    {
        $this->travelTo($this->wib('2026-10-22 10:00'));

        $order = $this->order(OrderStatus::Paid, Fulfillment::Delivery, $this->wib('2026-10-22 09:15'));
        $this->get($order->statusUrl())->assertOk()->assertSee('Dijadwalkan dikirim hari ini.');
        $this->assertSame('Hari ini', OrdersTable::jadwalKirim($order));

        $order->forceFill(['status' => OrderStatus::Processing, 'paid_at' => $this->wib('2026-10-22 16:05')])->save();
        $this->get($order->statusUrl())->assertOk()->assertSee('Dijadwalkan dikirim besok.');
        $this->assertSame('Besok', OrdersTable::jadwalKirim($order->fresh()));

        // dibayar Selasa pagi dan sampai Kamis belum dikirim: halaman pembeli tidak menjanjikan apa pun, panel menandai
        $order->forceFill(['paid_at' => $this->wib('2026-10-20 09:00')])->save();
        $this->get($order->statusUrl())->assertOk()->assertDontSee('Dijadwalkan dikirim');
        $this->assertSame('Terlambat', OrdersTable::jadwalKirim($order->fresh()));

        $order->forceFill(['status' => OrderStatus::Shipped, 'shipped_at' => now(), 'tracking_number' => 'JNE123'])->save();
        $this->get($order->statusUrl())->assertOk()->assertDontSee('Dijadwalkan dikirim');
        $this->assertNull(OrdersTable::jadwalKirim($order->fresh()));

        $ambil = $this->order(OrderStatus::Paid, Fulfillment::Pickup, $this->wib('2026-10-22 09:00'), 'TES-JDW-0002');
        $this->get($ambil->statusUrl())->assertOk()->assertDontSee('Dijadwalkan dikirim');
        $this->assertNull(OrdersTable::jadwalKirim($ambil));
    }

    public function test_keterangan_kurir_berupa_kode_mentah_tidak_ditampilkan(): void
    {
        $this->assertSame('', (new ShippingOption('pos', 'POS Indonesia', 'Pos Nextday', '447', 11500, '1 hari'))->readableDescription());
        $this->assertSame('', (new ShippingOption('pos', 'POS Indonesia', 'Pos Sameday', '2q9', 16000, 'hari ini'))->readableDescription());
        $this->assertSame('', (new ShippingOption('tiki', 'TIKI', 'ECO', 'eco', 6000, '4 hari'))->readableDescription());
        $this->assertSame('Same Day Service', (new ShippingOption('tiki', 'TIKI', 'SDS', 'Same Day Service', 14000, 'hari ini'))->readableDescription());

        Http::fake(['rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
            ['name' => 'POS Indonesia', 'code' => 'pos', 'service' => 'Pos Nextday', 'description' => '447', 'cost' => 11500, 'etd' => '1 day'],
        ]])]);
        Cart::set($this->makeProduct(10, ['price' => 10000])->id, 1);
        $html = Livewire::test(CheckoutPage::class)->set('destinationId', 19032)->set('destinationLabel', self::TUJUAN)->html();
        $this->assertStringContainsString('>estimasi 1 hari</span>', $html);
        $this->assertStringNotContainsString('447', $html);
    }

    public function test_layanan_trucking_tiki_tidak_ditawarkan_termasuk_dari_cache_lama(): void
    {
        Settings::set('shipping.couriers', ['tiki']);
        Http::fake(['rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
            ['name' => 'TIKI', 'code' => 'tiki', 'service' => 'T15', 'description' => 'TRUCKING', 'cost' => 350000, 'etd' => '6 day'],
            ['name' => 'TIKI', 'code' => 'tiki', 'service' => 'REG', 'description' => 'REGULAR SERVICE', 'cost' => 7000, 'etd' => '2 day'],
            ['name' => 'TIKI', 'code' => 'tiki', 'service' => 'T60', 'description' => 'T60', 'cost' => 500000, 'etd' => '6 day'],
        ]])]);
        $ongkir = app(ShippingService::class);
        $this->assertSame(['REG'], array_map(fn (ShippingOption $o): string => $o->service, $ongkir->rates(19050, 1000)['options']));

        // cache yang lahir sebelum saringan ini (12 jam) tetap tidak menawarkan T25
        Cache::put('ro.cost.'.md5('19032|19060|1000|tiki'), [
            (new ShippingOption('tiki', 'TIKI', 'ONS', 'OVER NIGHT SERVICE', 8000, '1 hari'))->toArray(),
            (new ShippingOption('tiki', 'TIKI', 'T25', 'TRUCKING', 425000, '6 hari'))->toArray(),
        ], now()->addHour());
        $this->assertSame(['ONS'], array_map(fn (ShippingOption $o): string => $o->service, $ongkir->rates(19060, 1000)['options']));
        Http::assertSentCount(1);
    }
}
