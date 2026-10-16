<?php

namespace Tests\Feature\Shop;

use App\Console\Commands\PingIndexNow;
use App\Models\Category;
use App\Models\Product;
use App\Support\Seo;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Berkas untuk mesin pencari dan agen AI: sitemap, robots, llms.txt, feed Merchant Center, IndexNow. */
class SeoFilesTest extends TestCase
{
    use RefreshDatabase;

    private Product $ada;

    private Product $habis;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        $keripik = Category::factory()->create(['name' => 'Keripik', 'slug' => 'keripik']);
        Category::factory()->create(['name' => 'Kosong', 'slug' => 'kosong']);
        $this->ada = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'slug' => 'keripik-ubi-ungu', 'sku' => 'KUU', 'category_id' => $keripik->id,
            'description' => 'Ubi ungu diiris tipis.', 'image' => 'produk/keripik-ubi-ungu.webp', 'gallery' => ['produk/ketempling.webp']]);
        $this->habis = $this->makeProduct(0, ['name' => 'Tahu Bulat', 'slug' => 'tahu-bulat', 'sku' => 'TB', 'category_id' => $keripik->id]);
        $this->makeProduct(5, ['name' => 'Disembunyikan', 'slug' => 'disembunyikan', 'is_active' => false]);
        $this->seed(ContentSeeder::class);
    }

    /** Command terjadwal di VPS membangun URL dari APP_URL https; di test root URL dan skemanya dipaksa sama. */
    private function asProductionUrl(): void
    {
        config(['app.url' => 'https://tehermasnack.id']);
        url()->forceRootUrl('https://tehermasnack.id');
        url()->forceScheme('https');
    }

    public function test_sitemap_berisi_url_publik_dengan_gambar_dan_lastmod_berzona(): void
    {
        $res = $this->get('/sitemap.xml')->assertOk();
        $this->assertStringStartsWith('application/xml', $res->headers->get('Content-Type'));
        $xml = simplexml_load_string($res->getContent());
        $this->assertNotFalse($xml);

        $locs = array_map('strval', $xml->xpath('//*[local-name()="loc" and not(ancestor::*[local-name()="image"])]'));
        foreach (['/', '/produk', '/kategori/keripik', '/produk/keripik-ubi-ungu', '/produk/tahu-bulat', '/reseller', '/faq', '/kontak', '/kebijakan-privasi'] as $path) {
            $this->assertContains(url($path), $locs, $path);
        }
        // produk tersembunyi, kategori tanpa produk aktif, dan halaman noindex tidak masuk
        foreach (['/produk/disembunyikan', '/kategori/kosong', '/keranjang', '/checkout', '/cek-pesanan'] as $path) {
            $this->assertNotContains(url($path), $locs, $path);
        }

        $images = array_map('strval', $xml->xpath('//*[local-name()="image"]/*[local-name()="loc"]'));
        $this->assertContains(Storage::disk('public')->url('produk/keripik-ubi-ungu.webp'), $images);
        $this->assertContains(Storage::disk('public')->url('produk/ketempling.webp'), $images);

        foreach ($xml->xpath('//*[local-name()="lastmod"]') as $lastmod) {
            // offset WIB, bukan bentuk Z (skill seo-dan-kesiapan-agen bab 2)
            $this->assertMatchesRegularExpression('/^\d{4}-\d\d-\d\dT\d\d:\d\d:\d\d\+07:00$/', (string) $lastmod);
        }
    }

    public function test_robots_tidak_melarang_halaman_bertaut_dan_menunjuk_sitemap(): void
    {
        $txt = $this->get('/robots.txt')->assertOk()->getContent();

        $this->assertStringContainsString("User-agent: *\nAllow: /\n", $txt);
        foreach (['/admin', '/kasir', '/soundbox', '/pesanan/'] as $path) {
            $this->assertStringContainsString("Disallow: {$path}\n", $txt);
        }
        foreach (['/keranjang', '/checkout', '/cek-pesanan', '/livewire'] as $path) {
            $this->assertStringNotContainsString("Disallow: {$path}", $txt);
        }
        $this->assertStringContainsString('Sitemap: '.url('/sitemap.xml'), $txt);
        $this->assertStringContainsString(url('/llms.txt'), $txt);
    }

    public function test_llms_txt_merangkum_produk_harga_kebijakan_faq_dan_kontak(): void
    {
        $res = $this->get('/llms.txt')->assertOk();
        $this->assertStringStartsWith('text/plain', $res->headers->get('Content-Type'));
        $txt = $res->getContent();

        $this->assertStringStartsWith("# Teh Erma Snack\n", $txt);
        $this->assertStringContainsString('- [Keripik Ubi Ungu]('.url('/produk/keripik-ubi-ungu').'): Rp10.000 per bungkus, kategori Keripik.', $txt);
        $this->assertStringNotContainsString('Disembunyikan', $txt);
        $this->assertStringContainsString('['.'Keripik]('.url('/kategori/keripik').')', $txt);
        $this->assertStringContainsString('[Kebijakan Pengembalian Barang dan Dana]('.url('/kebijakan-pengembalian').')', $txt);
        $this->assertStringContainsString('paling lambat 2 hari kerja sejak barang diterima', $txt);
        $this->assertStringContainsString('**Bagaimana cara pesan?**', $txt);
        $this->assertStringContainsString('WhatsApp: 0852-9281-2328', $txt);
        // jawaban FAQ dan isi produk sudah teks polos, token sudah diganti
        $this->assertStringNotContainsString('<p>', $txt);
        $this->assertStringNotContainsString('{batas_retur}', $txt);
    }

    public function test_feed_merchant_valid_dan_ketersediaan_sama_dengan_tombol(): void
    {
        $xml = simplexml_load_string($this->get('/feed/google-merchant.xml')->assertOk()->getContent());
        $this->assertNotFalse($xml);
        $items = $xml->channel->item;
        $this->assertCount(2, $items);

        $byId = [];
        foreach ($items as $item) {
            $g = $item->children('http://base.google.com/ns/1.0');
            $byId[(string) $g->id] = $g;
        }
        $this->assertSame('in_stock', (string) $byId['KUU']->availability);
        $this->assertSame('out_of_stock', (string) $byId['TB']->availability);
        $this->assertSame('10000 IDR', (string) $byId['KUU']->price);
        $this->assertSame('new', (string) $byId['KUU']->condition);
        $this->assertSame('Teh Erma Snack', (string) $byId['KUU']->brand);
        $this->assertSame('no', (string) $byId['KUU']->identifier_exists);
        $this->assertSame('2392', (string) $byId['KUU']->google_product_category);
        $this->assertSame(url('/produk/keripik-ubi-ungu'), (string) $byId['KUU']->link);
        $this->assertSame(Storage::disk('public')->url('produk/keripik-ubi-ungu.webp'), (string) $byId['KUU']->image_link);
        $this->assertSame(Storage::disk('public')->url('produk/ketempling.webp'), (string) $byId['KUU']->additional_image_link);
    }

    public function test_kunci_indexnow_disajikan_dan_kunci_salah_404(): void
    {
        $key = Seo::indexNowKey();
        $this->assertMatchesRegularExpression('/^[a-f0-9]{32}$/', $key);

        $this->get("/{$key}.txt")->assertOk()->assertSee($key, false);
        $this->get('/'.str_repeat('a', 32).'.txt')->assertNotFound();
    }

    public function test_indexnow_dilewati_di_domain_lokal(): void
    {
        Http::fake();
        config(['app.url' => 'http://127.0.0.1:8000']);

        $this->artisan('toko:indexnow')->expectsOutputToContain('dilewati')->assertSuccessful();

        Http::assertNothingSent();
    }

    public function test_indexnow_mengirim_semua_lalu_hanya_yang_berubah_dan_yang_hilang(): void
    {
        Storage::fake('local');
        $this->asProductionUrl();
        Http::fake([PingIndexNow::ENDPOINT => Http::response('', 202)]);

        $this->artisan('toko:indexnow')->assertSuccessful();
        Http::assertSent(function (Request $r): bool {
            return $r->url() === PingIndexNow::ENDPOINT
                && $r['host'] === 'tehermasnack.id'
                && $r['key'] === Seo::indexNowKey()
                && $r['keyLocation'] === 'https://tehermasnack.id/'.Seo::indexNowKey().'.txt'
                && in_array('https://tehermasnack.id/produk/keripik-ubi-ungu', $r['urlList'], true)
                && in_array('https://tehermasnack.id/kebijakan-privasi', $r['urlList'], true);
        });
        $this->assertCount(1, Http::recorded());

        // tanpa perubahan: tidak ada kiriman
        $this->travel(5)->minutes();
        $this->artisan('toko:indexnow')->expectsOutputToContain('tidak ada URL yang berubah')->assertSuccessful();
        $this->assertCount(1, Http::recorded());

        // satu produk berubah dan satu disembunyikan: hanya URL itu, beranda dan katalog (lastmod ikut), dan URL yang hilang
        $this->travel(5)->minutes();
        $this->ada->update(['tagline' => 'baru']);
        $this->habis->update(['is_active' => false]);
        $this->artisan('toko:indexnow')->assertSuccessful();

        $this->assertCount(2, Http::recorded());
        $last = Http::recorded()[1][0];
        $urls = $last['urlList'];
        $this->assertContains('https://tehermasnack.id/produk/keripik-ubi-ungu', $urls);
        $this->assertContains('https://tehermasnack.id/produk/tahu-bulat', $urls);
        $this->assertContains('https://tehermasnack.id', $urls);
        $this->assertNotContains('https://tehermasnack.id/kebijakan-privasi', $urls);
        $this->assertNotContains('https://tehermasnack.id/reseller', $urls);
    }

    public function test_indexnow_ditolak_tidak_menyimpan_state_supaya_dikirim_ulang(): void
    {
        Storage::fake('local');
        $this->asProductionUrl();
        Http::fake([PingIndexNow::ENDPOINT => Http::sequence()->push('kunci salah', 403)->push('', 200)]);

        $this->artisan('toko:indexnow')->assertFailed();
        Storage::disk('local')->assertMissing(PingIndexNow::STATE_FILE);

        $this->artisan('toko:indexnow')->assertSuccessful();
        Storage::disk('local')->assertExists(PingIndexNow::STATE_FILE);
        $this->assertCount(2, Http::recorded());
    }
}
