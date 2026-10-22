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

        // harga selalu "mulai" (owner 22 Okt 2026: tidak semua camilan 10.000), walau harga di database seragam
        $this->assertSame('Teh Erma Snack | Camilan gurih dari Cilacap, mulai Rp10.000', $this->title($html));
        $this->assertLessThanOrEqual(Seo::TITLE_MAX_PX, Seo::serpWidth($this->title($html), 20));
        $deskripsi = (string) $this->meta($html, 'description');
        $this->assertSame('Teh Erma Snack, toko camilan di Cilacap: keripik, kerupuk, dan aneka snack mulai Rp10.000. Pesan online, kirim ke seluruh Indonesia.', $deskripsi);
        $this->assertGreaterThanOrEqual(50, mb_strlen($deskripsi));
        $this->assertLessThanOrEqual(160, mb_strlen($deskripsi));
        // Seobility 22 Okt 2026: deskripsi lama 158 huruf lolos batas huruf tapi 1062 px, lewat batas 1000 px
        $this->assertLessThanOrEqual(Seo::DESC_MAX_PX, Seo::serpWidth($deskripsi));
        $this->assertStringNotContainsString('Semua camilan Rp', $html);
        $this->assertStringNotContainsString('membuat dan mengemas', $html);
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
        // nilai kosong tidak pernah dikirim (legalName belum diisi pemilik)
        $this->assertArrayNotHasKey('legalName', $toko);
        // akun resmi dari owner 22 Okt 2026; marketplace yang masih kosong tidak ikut
        $this->assertSame([
            'https://www.instagram.com/tehermasnack/', 'https://www.tiktok.com/@tehermasnack', 'https://www.facebook.com/tehermasnack/',
        ], $toko['sameAs']);
        $this->assertStringStartsWith('Teh Erma Snack adalah toko camilan kering di Cilacap', $toko['description']);
    }

    public function test_sosial_media_tampil_di_footer_kontak_dan_llms(): void
    {
        $footer = $this->get('/')->assertOk()->getContent();
        foreach (['https://www.instagram.com/tehermasnack/' => 'Instagram', 'https://www.tiktok.com/@tehermasnack' => 'TikTok', 'https://www.facebook.com/tehermasnack/' => 'Facebook'] as $url => $label) {
            $this->assertMatchesRegularExpression('#<a href="'.preg_quote($url, '#').'" target="_blank" rel="noopener"[^>]*>.*?<span class="sr-only">'.$label.'</span></a>#s', $footer);
            $this->assertStringContainsString('<a href="'.$url.'" target="_blank" rel="noopener" class="inline-block py-1 font-medium underline underline-offset-4">'.$label.'</a>', $this->get('/kontak')->getContent());
            $this->assertStringContainsString('- '.$url, $this->get('/llms.txt')->getContent());
        }

        // pemilik mengosongkan akun di panel: hilang dari footer dan sameAs
        Settings::set('social.tiktok', null);
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringNotContainsString('tiktok.com', $html);
        $this->assertNotContains('https://www.tiktok.com/@tehermasnack', $this->node($this->jsonLd($html), 'OnlineStore')['sameAs']);
    }

    public function test_bilah_pengumuman_harga_mulai_dari_harga_termurah(): void
    {
        // teks persis owner untuk data sekarang (semua 10.000)
        $this->assertStringContainsString('<span>Harga mulai dari 10.000-an</span>', $this->get('/')->assertOk()->getContent());

        // harga berubah: angkanya ikut harga termurah yang tayang, bukan dikarang
        $this->makeProduct(5, ['name' => 'Keripik Pisang', 'slug' => 'keripik-pisang', 'price' => 8500, 'category_id' => $this->keripik->id]);
        \App\View\Composers\ShopLayoutComposer::forget();
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<span>Harga mulai dari 8.500-an</span>', $html);
        $this->assertStringContainsString('mulai Rp8.500', $this->title($html));

        // teks dari panel (Pengaturan Toko) tetap menang
        Settings::set('home.announcement', 'Gratis ongkir Cilacap kota');
        $this->assertStringContainsString('<span>Gratis ongkir Cilacap kota</span>', $this->get('/')->getContent());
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
        // Search Console 22 Okt 2026 (Merchant listings): returnFees dan validFrom. Policy di Offer hanya subset resmi Google
        $this->assertSame('https://schema.org/FreeReturn', $produk['offers']['hasMerchantReturnPolicy']['returnFees']);
        $this->assertSame(['@type', 'applicableCountry', 'returnPolicyCategory', 'merchantReturnDays', 'returnMethod', 'returnFees'],
            array_keys($produk['offers']['hasMerchantReturnPolicy']));
        $this->assertMatchesRegularExpression('/^\d{4}-\d{2}-\d{2}T\d{2}:\d{2}:\d{2}\+07:00$/', $produk['offers']['validFrom']);
        $this->assertSame('https://schema.org/FreeReturn', $this->node($this->jsonLd($html), 'OnlineStore')['hasMerchantReturnPolicy']['returnFees']);
        $this->assertSame([url('/storage/produk/keripik-ubi-ungu.webp')], $produk['image']);

        $remah = $this->node($this->jsonLd($html), 'BreadcrumbList');
        $this->assertSame(['Beranda', 'Produk', 'Keripik', 'Keripik Ubi Ungu'], array_column($remah['itemListElement'], 'name'));
        $this->assertSame(route('categories.show', $this->keripik), $remah['itemListElement'][2]['item']);
        $this->assertStringContainsString('<link rel="canonical" href="'.route('products.show', $this->produk).'">', $html);
    }

    public function test_valid_from_harga_ikut_berubah_hanya_saat_harga_berubah(): void
    {
        $this->travelTo(now()->addDays(3));
        $this->produk->update(['tagline' => 'Tagline baru']);
        $sebelum = $this->produk->fresh()->price_valid_from;
        $this->assertTrue($sebelum->lt(now()->subDay()), 'ubah tagline tidak menggeser tanggal harga');

        $this->produk->update(['price' => 12000]);
        $this->assertTrue($this->produk->fresh()->price_valid_from->gte(now()->subMinute()), 'harga baru = tanggal baru');

        $offer = $this->node($this->jsonLd($this->get('/produk/keripik-ubi-ungu')->getContent()), 'Product')['offers'];
        $this->assertSame(12000, $offer['price']);
        $this->assertStringStartsWith(now()->toDateString(), $offer['validFrom']);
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

        $this->assertSame('Keripik Cilacap mulai Rp10.000 | Teh Erma Snack', $this->title($html));
        $this->assertStringContainsString('Harga mulai Rp10.000 per bungkus', (string) $this->meta($html, 'description'));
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
        \App\Support\Settings::set('kasir.web_enabled', true);
        $this->get('/kasir/masuk')->assertOk()->assertHeader('X-Robots-Tag', 'noindex, nofollow');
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
        $this->assertLessThanOrEqual(Seo::TITLE_MAX_PX, Seo::serpWidth($this->title($html), 20));
        $this->assertStringContainsString('Kerupuk Seblak Mix Pedas Daun Jeruk Super Renyah', $this->title($html));
        $this->assertLessThanOrEqual(Seo::DESC_MAX, mb_strlen((string) $this->meta($html, 'description')));
        $this->assertLessThanOrEqual(Seo::DESC_MAX_PX, Seo::serpWidth((string) $this->meta($html, 'description')));
        $this->assertStringNotContainsString('...', (string) $this->meta($html, 'description'));
    }

    /**
     * Cara hitung Seobility (22 Okt 2026): alt="" = gambar TANPA alt, link yang isinya cuma ikon atau aria-label = link
     * tanpa anchor text. Isi <template> (Alpine) dilewati, itu belum dirender sebelum JavaScript jalan.
     */
    public function test_halaman_publik_lolos_cek_ala_seobility(): void
    {
        $this->makeProduct(5, [
            'name' => 'Potato Stik', 'slug' => 'potato-stik', 'category_id' => $this->keripik->id, 'is_featured' => true,
            'image' => 'produk/potato-stik.webp', 'gallery' => ['produk/potato-stik-2.webp'],
        ]);

        $this->seed(ContentSeeder::class);

        $halaman = ['/', '/produk', '/kategori/keripik', '/produk/keripik-ubi-ungu', '/kontak', '/faq', '/tentang-kami', '/cara-pesan', '/reseller'];
        foreach ($halaman as $path) {
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8"?>'.$this->get($path)->assertOk()->getContent());
            $xp = new \DOMXPath($doc);
            foreach (iterator_to_array($xp->query('//template')) as $t) {
                $t->parentNode->removeChild($t);
            }
            $this->assertGreaterThan(0, $xp->query('//img')->length, "$path: halaman tanpa gambar, cek ini tidak menguji apa-apa");
            foreach ($xp->query('//img') as $img) {
                $this->assertNotSame('', trim($img->getAttribute('alt')), "$path: img tanpa alt ".$img->getAttribute('src'));
            }
            foreach ($xp->query('//a') as $a) {
                $alt = array_map(fn (\DOMElement $i): string => $i->getAttribute('alt'), iterator_to_array($xp->query('.//img', $a)));
                $this->assertNotSame('', trim($a->textContent.' '.implode(' ', $alt)), "$path: link tanpa anchor text ".$a->getAttribute('href'));
            }

            // tiap kata H1 muncul juga di teks halaman di luar H1 (beranda: "Renyahnya bikin nambah", katalog: "gurih",
            // kontak: "hubungi", FAQ: "sering ditanya" pernah tidak ada)
            $h1 = mb_strtolower(trim($xp->query('//h1')->item(0)->textContent));
            $isi = mb_strtolower(implode(' ', array_map(fn ($n) => $n->nodeValue, iterator_to_array($xp->query('//body//text()[not(ancestor::h1) and not(ancestor::script) and not(ancestor::style)]')))));
            foreach (preg_split('/\s+/u', $h1) as $kata) {
                $this->assertMatchesRegularExpression('/(?<![\p{L}\p{N}])'.preg_quote($kata, '/').'(?![\p{L}\p{N}])/u', $isi, "$path: kata H1 \"$kata\" tidak ada di isi");
            }
        }
    }

    /**
     * Seobility 22 Okt 2026 "Some anchor texts are used more than once" (Link structure, Important). Dihitung seperti
     * parser yang paling naif: <template> TIDAK dibuang, hanya <a> yang punya atribut href, teks + alt img, huruf kecil.
     * Menu HP dan megamenu dirender saat dibuka dengan :href, jadi isinya tidak terhitung di sini maupun di perayap.
     */
    public function test_halaman_publik_tanpa_anchor_text_kembar_untuk_link_internal(): void
    {
        $this->seed(ContentSeeder::class);
        $this->makeProduct(5, ['name' => 'Potato Stik', 'slug' => 'potato-stik', 'category_id' => $this->keripik->id, 'is_featured' => true, 'image' => 'produk/potato-stik.webp']);
        $this->keripik->update(['description' => null]);

        $halaman = ['/', '/produk', '/kategori/keripik', '/produk/keripik-ubi-ungu', '/kontak', '/faq', '/reseller', '/cek-pesanan',
            ...array_map(fn (string $slug): string => '/'.$slug, Page::FIXED_SLUGS)];
        $gagal = [];
        foreach ($halaman as $path) {
            $doc = new \DOMDocument;
            @$doc->loadHTML('<?xml encoding="utf-8"?>'.$this->get($path)->assertOk()->getContent());
            $xp = new \DOMXPath($doc);
            $teks = [];
            foreach ($xp->query('//a[@href]') as $a) {
                $href = $a->getAttribute('href');
                if (! str_starts_with($href, url('/')) && ! str_starts_with($href, '/')) {
                    continue; // link keluar (wa.me, mailto, akun sosial) bukan bagian "Internal links"
                }
                $alt = array_map(fn (\DOMElement $i): string => $i->getAttribute('alt'), iterator_to_array($xp->query('.//img', $a)));
                $t = mb_strtolower(trim((string) preg_replace('/\s+/u', ' ', $a->textContent.' '.implode(' ', $alt))));
                $teks[$t][] = $href;
            }
            foreach (array_filter($teks, fn (array $h): bool => count($h) > 1) as $t => $h) {
                $gagal[] = "$path: \"$t\" x".count($h);
            }
            $this->assertGreaterThan(20, count($teks), "$path: terlalu sedikit link, cek ini tidak menguji apa-apa");
        }
        $this->assertSame([], $gagal, 'anchor text kembar');
    }

    public function test_lebar_piksel_cuplikan_dan_pemotongan_per_kata(): void
    {
        // metrik Arial tanpa hinting: deskripsi beranda lama 1039 px (Seobility menulis 1030, PIL dengan hinting 1062),
        // judul baru 551 px (PIL 549). Sedikit di atas Seobility = batasnya ketat ke arah aman
        $this->assertSame(1039, Seo::serpWidth('Teh Erma Snack membuat dan mengemas camilan kering rumahan di Cilacap: keripik, kerupuk, dan aneka snack gurih untuk teman ngeteh, oleh-oleh, dan stok jualan.'));
        $this->assertSame(551, Seo::serpWidth('Teh Erma Snack | Camilan gurih dari Cilacap, mulai Rp10.000', 20));

        // kalimat yang muat huruf tapi terlalu lebar dilewati; kalimat berikutnya yang muat tetap dipakai
        $lebar = str_repeat('Mmmm ', 30).'akhir.';
        $this->assertSame('Kalimat pendek.', Seo::sentences([$lebar, 'Kalimat pendek.']));
        // satu kalimat saja dan terlalu lebar: dipotong per kata sampai muat, ditutup titik, tanpa elipsis
        $potong = Seo::sentences([$lebar]);
        $this->assertLessThanOrEqual(Seo::DESC_MAX_PX, Seo::serpWidth($potong));
        $this->assertStringEndsWith('Mmmm.', $potong);
        $this->assertStringNotContainsString('akhir', $potong);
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
