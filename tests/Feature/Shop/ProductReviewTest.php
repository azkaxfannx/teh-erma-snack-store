<?php

namespace Tests\Feature\Shop;

use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Filament\Resources\ProductReviews\Pages\ListProductReviews;
use App\Filament\Resources\ProductReviews\ProductReviewResource;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\ProductReview;
use App\Models\User;
use App\Models\Warehouse;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Ulasan pembeli (Search Console 22 Okt 2026: Product snippets tanpa aggregateRating dan review). Hanya pembeli pesanan
 * web yang sudah dikirim atau selesai, lewat halaman pesanan bertoken, satu ulasan per camilan per pesanan, dan baru
 * tayang (halaman produk, JSON-LD, llms.txt) sesudah admin menayangkannya. Plus tombol bagikan (Seobility: social sharing).
 */
class ProductReviewTest extends TestCase
{
    use RefreshDatabase;

    private Product $ubi;

    private Product $pisang;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        $this->ubi = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'slug' => 'keripik-ubi-ungu', 'sku' => 'KUU', 'price' => 10000]);
        $this->pisang = $this->makeProduct(10, ['name' => 'Keripik Pisang', 'slug' => 'keripik-pisang', 'sku' => 'KPS', 'price' => 10000]);
    }

    /** @param  list<Product>  $products */
    private function order(OrderStatus $status, array $products, OrderChannel $channel = OrderChannel::Web): Order
    {
        $order = Order::query()->create([
            'code' => 'TES-'.fake()->unique()->numerify('#####'),
            'channel' => $channel,
            'status' => $status,
            'customer_name' => 'Sari Pembeli Setia',
            'customer_phone' => '6281234567890',
            'warehouse_id' => Warehouse::query()->where('is_default', true)->value('id'),
        ]);
        foreach ($products as $p) {
            OrderItem::query()->create([
                'order_id' => $order->id, 'product_id' => $p->id, 'sku' => $p->sku, 'name' => $p->name,
                'price' => (int) $p->price, 'qty' => 2, 'line_total' => (int) $p->price * 2,
            ]);
        }

        return $order;
    }

    private function reviewUrl(Order $order, ?string $token = null): string
    {
        return route('order.review', [$order->code, $token ?? $order->access_token]);
    }

    /** @return list<array<string, mixed>> */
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

    private function productNode(string $html): array
    {
        foreach ($this->jsonLd($html) as $n) {
            if (in_array('Product', (array) ($n['@type'] ?? []), true)) {
                return $n;
            }
        }
        $this->fail('Product JSON-LD tidak ada');
    }

    public function test_form_ulasan_hanya_untuk_pesanan_web_yang_dikirim_atau_selesai(): void
    {
        foreach ([OrderStatus::PendingPayment, OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Cancelled] as $status) {
            $order = $this->order($status, [$this->ubi]);
            $this->get($order->statusUrl())->assertOk()->assertDontSee('Beri nilai camilanmu');
            $this->post($this->reviewUrl($order), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari'])->assertNotFound();
        }

        foreach ([OrderStatus::Shipped, OrderStatus::Completed] as $status) {
            $order = $this->order($status, [$this->ubi]);
            $html = $this->get($order->statusUrl())->assertOk()->assertSee('Beri nilai camilanmu')->getContent();
            $this->assertStringContainsString('action="'.$this->reviewUrl($order).'"', $html);
            // satu camilan: tanpa pilihan produk, nama depan pembeli terisi, bintang wajib, ulasan opsional
            $this->assertStringContainsString('<input type="hidden" name="product_id" value="'.$this->ubi->id.'">', $html);
            $this->assertStringContainsString('value="Sari"', $html);
            $this->assertMatchesRegularExpression('#role="radiogroup"[^>]*aria-label="Nilai 1 sampai 5 bintang"[^>]*\s+aria-required="true"#s', $html);
            $this->assertMatchesRegularExpression('#<label for="ulasan-isi" class="label">Ulasan<span[^>]*>\(opsional\)</span></label>#', $html);
        }

        // pesanan kasir, WhatsApp, dan lainnya tidak lewat halaman ini
        $wa = $this->order(OrderStatus::Completed, [$this->ubi], OrderChannel::WhatsApp);
        $this->get($wa->statusUrl())->assertOk()->assertDontSee('Beri nilai camilanmu');
        $this->post($this->reviewUrl($wa), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari'])->assertNotFound();
        $this->assertSame(0, ProductReview::query()->count());
    }

    public function test_token_salah_404_dan_tidak_menyimpan(): void
    {
        $order = $this->order(OrderStatus::Completed, [$this->ubi]);
        $this->post($this->reviewUrl($order, str_repeat('x', 40)), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari'])->assertNotFound();
        $this->assertSame(0, ProductReview::query()->count());
    }

    public function test_ulasan_tersimpan_menunggu_dicek_dan_admin_dapat_notifikasi(): void
    {
        $owner = User::factory()->owner()->create();
        $order = $this->order(OrderStatus::Completed, [$this->ubi, $this->pisang]);

        // dua camilan: ada pilihan produk (bernilai bawaan, tanpa tanda wajib atau opsional)
        $html = $this->get($order->statusUrl())->getContent();
        $this->assertStringContainsString('<label for="ulasan-produk" class="label">Camilan</label>', $html);

        $this->post($this->reviewUrl($order), [
            'product_id' => $this->pisang->id, 'rating' => 4, 'author_name' => '  Sari  ', 'body' => '  Renyah, tidak terlalu manis.  ',
        ])->assertRedirect($order->statusUrl().'#ulasan');

        $review = ProductReview::query()->sole();
        $this->assertSame([$this->pisang->id, $order->id, 'Sari', 4, 'Renyah, tidak terlalu manis.', false, null],
            [$review->product_id, $review->order_id, $review->author_name, $review->rating, $review->body, $review->is_published, $review->published_at]);
        $this->assertSame(1, $owner->notifications()->count());
        $this->assertSame(url('/admin/product-reviews/'.$review->id), $owner->notifications()->first()->data['actions'][0]['url']);

        // halaman pesanan: kabar terkirim, status per camilan, dan form tinggal untuk camilan yang belum diulas
        $html = $this->followingRedirects()->post($this->reviewUrl($order), [
            'product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari',
        ])->assertOk()->getContent();
        $this->assertStringContainsString('Terima kasih! Ulasanmu tayang di halaman produk sesudah dicek admin.', $html);
        $this->assertSame(2, substr_count($html, '<span class="text-right">Menunggu dicek admin</span>'));
        $this->assertStringContainsString('Semua camilan di pesanan ini sudah kamu ulas. Terima kasih!', $html);
        $this->assertStringNotContainsString('action="'.$this->reviewUrl($order).'"', $html);
    }

    public function test_satu_ulasan_per_camilan_per_pesanan(): void
    {
        $order = $this->order(OrderStatus::Completed, [$this->ubi, $this->pisang]);
        $data = ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari'];

        $this->post($this->reviewUrl($order), $data)->assertRedirect();
        $this->from($order->statusUrl())->post($this->reviewUrl($order), [...$data, 'rating' => 1])
            ->assertSessionHasErrors(['product_id' => 'Camilan ini sudah kamu ulas, atau tidak ada di pesanan ini.']);
        $this->assertSame(5, ProductReview::query()->sole()->rating);

        // produk yang tidak ada di pesanan ini
        $lain = $this->makeProduct(3, ['name' => 'Kerupuk Bawang', 'slug' => 'kerupuk-bawang']);
        $this->post($this->reviewUrl($order), [...$data, 'product_id' => $lain->id])->assertSessionHasErrors('product_id');

        // pesanan lain boleh mengulas camilan yang sama
        $order2 = $this->order(OrderStatus::Shipped, [$this->ubi]);
        $this->post($this->reviewUrl($order2), $data)->assertSessionHasNoErrors();
        $this->assertSame(2, ProductReview::query()->where('product_id', $this->ubi->id)->count());
    }

    public function test_validasi_nilai_nama_dan_panjang_ulasan(): void
    {
        $order = $this->order(OrderStatus::Completed, [$this->ubi]);
        $url = $this->reviewUrl($order);

        $this->from($order->statusUrl())->post($url, ['product_id' => $this->ubi->id, 'author_name' => ''])
            ->assertSessionHasErrors(['rating' => 'Nilai belum dipilih.', 'author_name']);
        $this->post($url, ['product_id' => $this->ubi->id, 'rating' => 6, 'author_name' => 'Sari'])
            ->assertSessionHasErrors(['rating' => 'Pilih nilai 1 sampai 5 bintang.']);
        $this->post($url, ['product_id' => $this->ubi->id, 'rating' => 0, 'author_name' => 'Sari'])->assertSessionHasErrors('rating');
        $this->post($url, ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => str_repeat('a', 61)])->assertSessionHasErrors('author_name');
        $this->post($url, ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari', 'body' => str_repeat('a', 1001)])->assertSessionHasErrors('body');
        $this->assertSame(0, ProductReview::query()->count());

        // error tampil di kolomnya dan di ringkasan dekat tombol, nama kolom sama dengan label
        $html = $this->followingRedirects()->from($order->statusUrl())->post($url, ['product_id' => $this->ubi->id, 'author_name' => ''])->getContent();
        $this->assertStringContainsString('<p id="galat-rating" class="mt-1.5 text-sm text-[#b42318]">Nilai belum dipilih.</p>', $html);
        $this->assertMatchesRegularExpression('#id="galat-author_name"[^>]*>[^<]*nama yang tampil[^<]*</p>#i', $html);
        $this->assertStringContainsString('Periksa lagi 2 kolom:', $html);
        $this->assertStringContainsString('<a href="#ulasan-nilai"', $html);
    }

    public function test_ulasan_belum_tayang_tidak_muncul_di_halaman_produk_json_ld_dan_llms(): void
    {
        $order = $this->order(OrderStatus::Completed, [$this->ubi]);
        $this->post($this->reviewUrl($order), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari', 'body' => 'Enak sekali']);

        $html = $this->get('/produk/keripik-ubi-ungu')->assertOk()->getContent();
        $produk = $this->productNode($html);
        $this->assertArrayNotHasKey('aggregateRating', $produk);
        $this->assertArrayNotHasKey('review', $produk);
        $this->assertStringNotContainsString('id="ulasan"', $html);
        $this->assertStringNotContainsString('Enak sekali', $html);
        $this->assertStringNotContainsString('Nilai pembeli', $this->get('/llms.txt')->getContent());
    }

    public function test_ulasan_tayang_sama_di_halaman_produk_json_ld_dan_llms(): void
    {
        $a = $this->order(OrderStatus::Completed, [$this->ubi]);
        $b = $this->order(OrderStatus::Shipped, [$this->ubi, $this->pisang]);
        $this->post($this->reviewUrl($a), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari', 'body' => 'Renyah banget']);
        $this->post($this->reviewUrl($b), ['product_id' => $this->ubi->id, 'rating' => 4, 'author_name' => 'Budi']);
        ProductReview::query()->update(['is_published' => true, 'published_at' => now()]);

        $html = $this->get('/produk/keripik-ubi-ungu')->assertOk()->getContent();
        $produk = $this->productNode($html);
        $this->assertSame(['@type' => 'AggregateRating', 'ratingValue' => 4.5, 'ratingCount' => 2, 'bestRating' => 5, 'worstRating' => 1], $produk['aggregateRating']);
        $this->assertCount(2, $produk['review']);
        $this->assertEqualsCanonicalizing(['Sari', 'Budi'], array_column(array_column($produk['review'], 'author'), 'name'));
        $sari = collect($produk['review'])->firstWhere('author.name', 'Sari');
        $this->assertSame(['@type' => 'Rating', 'ratingValue' => 5, 'bestRating' => 5, 'worstRating' => 1], $sari['reviewRating']);
        $this->assertSame('Renyah banget', $sari['reviewBody']);
        $this->assertSame(now()->toDateString(), $sari['datePublished']);
        // ulasan tanpa komentar tidak menulis reviewBody kosong
        $this->assertArrayNotHasKey('reviewBody', collect($produk['review'])->firstWhere('author.name', 'Budi'));

        // yang terlihat sama dengan data terstruktur
        $this->assertStringContainsString('id="ulasan"', $html);
        $this->assertStringContainsString('<span class="underline underline-offset-2">2 ulasan</span>', $html);
        $this->assertStringContainsString('>4,5</span>', $html);
        $this->assertStringContainsString('dari 2 ulasan pembeli', $html);
        $this->assertStringContainsString('aria-label="Nilai 4,5 dari 5"', $html);
        // bintang kelima terisi setengah seperti rujukan (bukan dibulatkan jadi lima penuh): 4 x 100 persen + 1 x 50 persen,
        // di baris atas judul DAN di ringkasan section ulasan
        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $deret = (new \DOMXPath($doc))->query('//span[@role="img"][@aria-label="Nilai 4,5 dari 5"]');
        $this->assertSame(2, $deret->length);
        foreach ($deret as $d) {
            $lebar = array_map(fn (\DOMElement $s): string => $s->getAttribute('style'), iterator_to_array((new \DOMXPath($doc))->query('.//span[@style]', $d)));
            $this->assertSame(['width: 100%', 'width: 100%', 'width: 100%', 'width: 100%', 'width: 50%'], $lebar);
        }
        $this->assertStringContainsString('Renyah banget', $html);
        $this->assertStringContainsString('<span class="font-bold">Budi</span> &middot; Pembeli terverifikasi', $html);

        // produk lain tanpa ulasan tayang tetap tanpa rating
        $this->assertArrayNotHasKey('aggregateRating', $this->productNode($this->get('/produk/keripik-pisang')->getContent()));

        $llms = $this->get('/llms.txt')->getContent();
        $this->assertStringContainsString('Rp10.000 per bungkus. Nilai pembeli 4,5 dari 5 (2 ulasan).', $llms);
        $this->assertSame(1, substr_count($llms, 'Nilai pembeli'));
    }

    public function test_panel_admin_menayangkan_dan_menyembunyikan_ulasan(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $order = $this->order(OrderStatus::Completed, [$this->ubi]);
        $this->post($this->reviewUrl($order), ['product_id' => $this->ubi->id, 'rating' => 5, 'author_name' => 'Sari']);
        $review = ProductReview::query()->sole();

        $this->actingAs(User::factory()->produksi()->create())->get(ProductReviewResource::getUrl('index'))->assertForbidden();
        $admin = User::factory()->create();
        $this->actingAs($admin)->get(ProductReviewResource::getUrl('index'))->assertOk()->assertSee('Sari');
        $this->actingAs($admin)->get(ProductReviewResource::getUrl('view', ['record' => $review]))->assertOk()->assertSee($order->code);
        $this->assertSame('1', ProductReviewResource::getNavigationBadge());

        Livewire::test(ListProductReviews::class)->callTableAction('publish', $review);
        $review->refresh();
        $this->assertTrue($review->is_published);
        $this->assertNotNull($review->published_at);
        $this->assertNull(ProductReviewResource::getNavigationBadge());
        $this->assertArrayHasKey('aggregateRating', $this->productNode($this->get('/produk/keripik-ubi-ungu')->getContent()));

        Livewire::test(ListProductReviews::class)->callTableAction('hide', $review);
        $this->assertFalse($review->fresh()->is_published);
        $this->assertArrayNotHasKey('aggregateRating', $this->productNode($this->get('/produk/keripik-ubi-ungu')->getContent()));
    }

    public function test_produk_yang_dihapus_tidak_bisa_diulas(): void
    {
        $order = $this->order(OrderStatus::Completed, [$this->ubi, $this->pisang]);
        $this->pisang->delete();

        $html = $this->get($order->statusUrl())->assertOk()->getContent();
        $this->assertStringContainsString('<input type="hidden" name="product_id" value="'.$this->ubi->id.'">', $html);
        $this->post($this->reviewUrl($order), ['product_id' => $this->pisang->id, 'rating' => 5, 'author_name' => 'Sari'])->assertSessionHasErrors('product_id');
    }

    public function test_tombol_bagikan_di_halaman_produk_dan_footer_tapi_tidak_di_halaman_privat(): void
    {
        $produk = route('products.show', $this->ubi);
        $html = $this->get('/produk/keripik-ubi-ungu')->assertOk()->getContent();
        $this->assertStringContainsString('Bagikan camilan ini', $html);
        $this->assertStringContainsString('https://api.whatsapp.com/send?text='.rawurlencode('Keripik Ubi Ungu dari Teh Erma Snack '.$produk), $html);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode($produk), $html);
        $this->assertStringContainsString('https://twitter.com/intent/tweet?url='.rawurlencode($produk), $html);
        $this->assertStringContainsString('https://t.me/share/url?url='.rawurlencode($produk), $html);
        $this->assertStringContainsString('<span class="sr-only">Bagikan camilan ini ke WhatsApp</span>', $html);
        $this->assertStringContainsString('<span class="sr-only">Salin link camilan ini</span>', $html);
        // halaman produk tidak dobel: baris bagikan footer dimatikan
        $this->assertStringNotContainsString('Bagikan halaman ini', $html);
        $this->assertSame(4, substr_count($html, 'rel="noopener noreferrer nofollow"'));

        $beranda = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('Bagikan halaman ini', $beranda);
        $this->assertStringContainsString('https://www.facebook.com/sharer/sharer.php?u='.rawurlencode(url('/')), $beranda);

        // halaman privat (noindex) tidak menawarkan bagikan: link pesanan memuat token akses
        $order = $this->order(OrderStatus::Completed, [$this->ubi]);
        foreach ([$order->statusUrl(), '/keranjang', '/cek-pesanan'] as $path) {
            $privat = $this->get($path)->assertOk()->getContent();
            $this->assertStringNotContainsString('Bagikan halaman ini', $privat, $path);
            $this->assertStringNotContainsString('sharer.php', $privat, $path);
        }
    }
}
