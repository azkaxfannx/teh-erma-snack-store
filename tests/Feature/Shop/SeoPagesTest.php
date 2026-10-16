<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use App\Support\Seo;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * SEO halaman toko: judul dan deskripsi dari fakta database, kanonik tanpa query, data terstruktur yang sama dengan isi
 * yang terlihat (harga, stok, kebijakan retur), alamat kategori sendiri, dan noindex untuk halaman privat.
 */
class SeoPagesTest extends TestCase
{
    use RefreshDatabase;

    private Category $keripik;

    private Product $produk;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        $this->keripik = Category::factory()->create(['name' => 'Keripik', 'slug' => 'keripik']);
        $this->produk = $this->makeProduct(10, [
            'name' => 'Keripik Ubi Ungu', 'slug' => 'keripik-ubi-ungu', 'sku' => 'KUU-01', 'price' => 10000,
            'category_id' => $this->keripik->id, 'tagline' => 'Renyah manis alami',
            'description' => 'Ubi ungu Cilacap diiris tipis lalu digoreng renyah.', 'image' => 'produk/keripik-ubi-ungu.webp',
        ]);
    }

    /** @return list<array<string, mixed>> semua simpul JSON-LD halaman, isi @graph dibuka */
    private function jsonLd(string $html): array
    {
        preg_match_all('#<script type="application/ld\+json">(.*?)</script>#s', $html, $m);
        $nodes = [];
        foreach ($m[1] as $json) {
            $data = json_decode($json, true, flags: JSON_THROW_ON_ERROR);
            foreach ($data['@graph'] ?? [$data] as $node) {
                $nodes[] = $node;
            }
        }

        return $nodes;
    }

    private function node(array $nodes, string $type): ?array
    {
        foreach ($nodes as $n) {
            if (in_array($type, (array) ($n['@type'] ?? []), true)) {
                return $n;
            }
        }

        return null;
    }

    private function meta(string $html, string $key): ?string
    {
        return preg_match('#<meta (?:name|property)="'.preg_quote($key, '#').'" content="([^"]*)"#', $html, $m)
            ? html_entity_decode($m[1], ENT_QUOTES | ENT_HTML5) : null;
    }

    private function title(string $html): string
    {
        preg_match('#<title>(.*?)</title>#s', $html, $m);

        return html_entity_decode($m[1] ?? '', ENT_QUOTES | ENT_HTML5);
    }

    public function test_beranda_punya_judul_deskripsi_kanonik_og_dan_graf_toko(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertSame('Teh Erma Snack | Camilan gurih dari Cilacap, Rp10.000', $this->title($html));
        $deskripsi = (string) $this->meta($html, 'description');
        $this->assertGreaterThanOrEqual(50, mb_strlen($deskripsi));
        $this->assertLessThanOrEqual(160, mb_strlen($deskripsi));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/').'">', $html);
        $this->assertSame('index, follow, max-image-preview:large, max-snippet:-1, max-video-preview:-1', $this->meta($html, 'robots'));
        $this->assertSame('id_ID', $this->meta($html, 'og:locale'));

        $nodes = $this->jsonLd($html);
        $toko = $this->node($nodes, 'OnlineStore');
        $this->assertNotNull($toko);
        $this->assertSame(url('/').'#organisasi', $toko['@id']);
        $this->assertSame('+6285292812328', $toko['telephone']);
        $this->assertSame('ID', $toko['address']['addressCountry']);
        $this->assertSame(2, $toko['hasMerchantReturnPolicy']['merchantReturnDays']);
        $this->assertSame(['@id' => url('/').'#organisasi'], $this->node($nodes, 'WebSite')['publisher']);
        // nilai kosong tidak pernah dikirim (legalName dan sameAs belum diisi pemilik)
        $this->assertArrayNotHasKey('legalName', $toko);
        $this->assertArrayNotHasKey('sameAs', $toko);
    }

    public function test_halaman_produk_data_terstruktur_sama_dengan_yang_terlihat(): void
    {
        Settings::set('returns.window_days', 3);
        $html = $this->get('/produk/keripik-ubi-ungu')->assertOk()->getContent();

        $this->assertSame('Keripik Ubi Ungu Rp10.000 | Teh Erma Snack Cilacap', $this->title($html));
        $this->assertLessThanOrEqual(Seo::TITLE_MAX, mb_strlen($this->title($html)));
        $this->assertSame('product', $this->meta($html, 'og:type'));
        $this->assertSame('10000', $this->meta($html, 'product:price:amount'));
        $this->assertStringContainsString('Rp10.000', $html);

        $produk = $this->node($this->jsonLd($html), 'Product');
        $this->assertSame('Keripik Ubi Ungu', $produk['name']);
        $this->assertSame('KUU-01', $produk['sku']);
        $this->assertSame(10000, $produk['offers']['price']);
        $this->assertSame('IDR', $produk['offers']['priceCurrency']);
        $this->assertSame('https://schema.org/InStock', $produk['offers']['availability']);
        $this->assertSame('https://schema.org/NewCondition', $produk['offers']['itemCondition']);
        $this->assertSame(3, $produk['offers']['hasMerchantReturnPolicy']['merchantReturnDays']);
        $this->assertGreaterThan(now()->toDateString(), $produk['offers']['priceValidUntil']);
        $this->assertSame([url('/storage/produk/keripik-ubi-ungu.webp')], $produk['image']);

        $remah = $this->node($this->jsonLd($html), 'BreadcrumbList');
        $this->assertSame(['Beranda', 'Produk', 'Keripik', 'Keripik Ubi Ungu'], array_column($remah['itemListElement'], 'name'));
        $this->assertSame(route('categories.show', $this->keripik), $remah['itemListElement'][2]['item']);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('products.show', $this->produk).'">', $html);
    }

    public function test_produk_habis_ditandai_out_of_stock_sama_dengan_tombol(): void
    {
        $habis = $this->makeProduct(0, ['name' => 'Tahu Bulat', 'slug' => 'tahu-bulat', 'category_id' => $this->keripik->id]);

        $html = $this->get('/produk/'.$habis->slug)->assertOk()->getContent();

        $this->assertSame('https://schema.org/OutOfStock', $this->node($this->jsonLd($html), 'Product')['offers']['availability']);
        $this->assertMatchesRegularExpression('#<button type="submit"[^>]*disabled#', $html);
    }

    public function test_kategori_punya_alamat_sendiri_berisi_produknya_saja(): void
    {
        $kerupuk = Category::factory()->create(['name' => 'Kerupuk', 'slug' => 'kerupuk']);
        $this->makeProduct(5, ['name' => 'Kerupuk Kulit', 'slug' => 'kerupuk-kulit', 'category_id' => $kerupuk->id]);

        $html = $this->get('/kategori/keripik')->assertOk()->getContent();

        $this->assertSame('Keripik Cilacap Rp10.000 | Teh Erma Snack', $this->title($html));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/kategori/keripik').'">', $html);
        $halaman = $this->node($this->jsonLd($html), 'CollectionPage');
        $this->assertSame(1, $halaman['mainEntity']['numberOfItems']);
        $this->assertSame(route('products.show', $this->produk), $halaman['mainEntity']['itemListElement'][0]['url']);
        $this->assertStringNotContainsString('Kerupuk Kulit</a>', $html);

        $kerupuk->update(['is_active' => false]);
        $this->get('/kategori/kerupuk')->assertNotFound();
    }

    public function test_filter_kategori_lama_dialihkan_301_dan_pencarian_noindex(): void
    {
        $this->get('/produk?kategori=keripik')->assertStatus(301)->assertRedirect('/kategori/keripik');
        $this->get('/produk?kategori=tidak-ada')->assertStatus(301)->assertRedirect('/produk');

        $html = $this->get('/produk?cari=ubi')->assertOk()->getContent();
        $this->assertSame('noindex, follow', $this->meta($html, 'robots'));
        $this->assertStringContainsString('<link rel="canonical" href="'.url('/produk').'">', $html);
        // halaman noindex tidak membawa data terstruktur
        $this->assertSame([], $this->jsonLd($html));
    }

    public function test_judul_halaman_tidak_mengulang_nama_toko(): void
    {
        $this->seed(ContentSeeder::class);

        $this->assertSame('Tentang Teh Erma Snack', $this->title($this->get('/tentang-kami')->assertOk()->getContent()));
        $this->assertSame('Kebijakan Privasi | Teh Erma Snack', $this->title($this->get('/kebijakan-privasi')->assertOk()->getContent()));
        $this->assertSame('Tentang Teh Erma Snack', Seo::pageTitle('Tentang Teh Erma Snack'));
    }

    public function test_faq_menampilkan_jawaban_html_dengan_token_dan_json_ld_teks_polos(): void
    {
        $this->seed(ContentSeeder::class);
        Settings::set('returns.window_days', 3);

        $html = $this->get('/faq')->assertOk()->getContent();

        // dulu jawaban di-escape, jadi tag <p> dan <a> tampil sebagai teks
        $this->assertStringNotContainsString('&lt;p&gt;', $html);
        $this->assertStringNotContainsString('&lt;a href', $html);
        $this->assertStringContainsString('<a href="/kebijakan-pengembalian">Kebijakan Pengembalian</a>', $html);
        $this->assertStringContainsString('paling lambat 3 hari kerja sejak paket diterima', $html);
        $this->assertStringNotContainsString('{batas_retur}', $html);
        $this->assertStringContainsString('<h2 class="heading-xs">Pemesanan</h2>', $html);

        $faq = $this->node($this->jsonLd($html), 'FAQPage');
        $this->assertCount(Faq::query()->published()->count(), $faq['mainEntity']);
        foreach ($faq['mainEntity'] as $q) {
            $this->assertStringNotContainsString('<', $q['acceptedAnswer']['text']);
            $this->assertStringNotContainsString('{', $q['acceptedAnswer']['text']);
        }
    }

    public function test_halaman_kebijakan_memakai_batas_retur_dari_pengaturan(): void
    {
        $this->seed(ContentSeeder::class);
        Settings::set('returns.window_days', 4);

        $retur = $this->get('/kebijakan-pengembalian')->assertOk()->getContent();
        $this->assertStringContainsString('<strong>4 hari kerja sejak barang diterima</strong>', $retur);
        $this->assertStringContainsString('paling lambat 4 hari kerja sesudah paket diterima', $this->get('/pengiriman')->getContent());
        $this->assertStringContainsString('paling lambat 4 hari kerja sejak barang diterima', $this->get('/syarat-dan-ketentuan')->getContent());

        $privasi = $this->get('/kebijakan-privasi')->assertOk()->getContent();
        $this->assertStringContainsString('Google Analytics', $privasi);
        $this->assertStringContainsString('https://tools.google.com/dlpage/gaoptout', $privasi);
        $this->assertStringNotContainsString('pelacak pihak ketiga', $privasi);
    }

    public function test_kontak_dan_halaman_info_punya_data_terstruktur_halaman(): void
    {
        $this->seed(ContentSeeder::class);

        $kontak = $this->get('/kontak')->assertOk()->getContent();
        $this->assertSame('Kontak Teh Erma Snack di Cilacap: WhatsApp dan alamat', $this->title($kontak));
        $halaman = $this->node($this->jsonLd($kontak), 'ContactPage');
        $this->assertSame(['@id' => url('/').'#organisasi'], $halaman['about']);

        $tentang = $this->get('/tentang-kami')->assertOk()->getContent();
        $this->assertNotNull($this->node($this->jsonLd($tentang), 'AboutPage'));
        $deskripsi = (string) $this->meta($tentang, 'description');
        $this->assertGreaterThanOrEqual(50, mb_strlen($deskripsi));
        $this->assertLessThanOrEqual(160, mb_strlen($deskripsi));
    }

    public function test_x_robots_tag_untuk_halaman_privat_saja(): void
    {
        $this->get('/keranjang')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/cek-pesanan')->assertOk()->assertHeader('X-Robots-Tag', 'noindex');
        $this->get('/admin/login')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/kasir/masuk')->assertHeader('X-Robots-Tag', 'noindex, nofollow');
        $this->get('/')->assertOk()->assertHeaderMissing('X-Robots-Tag');
        $this->get('/produk/keripik-ubi-ungu')->assertOk()->assertHeaderMissing('X-Robots-Tag');
    }

    public function test_header_link_preload_memuat_css_js_dan_font(): void
    {
        if (! is_file(public_path('build/manifest.json'))) {
            $this->markTestSkipped('aset Vite belum di-build');
        }

        $link = (string) $this->get('/')->assertOk()->headers->get('Link');

        $this->assertMatchesRegularExpression('#<[^>]+/build/assets/app-[^>]+\.css>; rel="preload"; as="style"#', $link);
        $this->assertMatchesRegularExpression('#<[^>]+/build/assets/lexend-latin-wght-normal-[^>]+\.woff2>; rel="preload"; as="font"; type="font/woff2"; crossorigin#', $link);
        // respons bukan HTML tidak diberi header ini
        $this->assertNull($this->get('/sitemap.xml')->headers->get('Link'));
    }

    public function test_semua_judul_dan_deskripsi_muat_batas_untuk_nama_produk_panjang(): void
    {
        $panjang = $this->makeProduct(3, [
            'name' => 'Kerupuk Seblak Mix Pedas Daun Jeruk Super Renyah', 'slug' => 'kerupuk-seblak-panjang', 'category_id' => $this->keripik->id,
            'tagline' => 'Pedas gurih bikin nagih, cocok buat teman ngeteh sore dan stok jualan warung',
        ]);

        $html = $this->get('/produk/'.$panjang->slug)->assertOk()->getContent();

        $this->assertLessThanOrEqual(Seo::TITLE_MAX, mb_strlen($this->title($html)));
        $this->assertStringContainsString('Kerupuk Seblak Mix Pedas Daun Jeruk Super Renyah', $this->title($html));
        $this->assertLessThanOrEqual(Seo::DESC_MAX, mb_strlen((string) $this->meta($html, 'description')));
        $this->assertStringNotContainsString('...', (string) $this->meta($html, 'description'));
    }

    public function test_tautan_kategori_di_beranda_langsung_ke_alamat_kategori(): void
    {
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('href="'.url('/kategori/keripik').'"', $html);
        $this->assertStringNotContainsString('produk?kategori=', $html);
    }

    public function test_halaman_tetap_ada_di_pages_fixed(): void
    {
        $this->seed(ContentSeeder::class);

        foreach (Page::FIXED_SLUGS as $slug) {
            $this->get('/'.$slug)->assertOk();
        }
    }
}
