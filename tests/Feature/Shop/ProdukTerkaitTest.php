<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Product;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Kamu mungkin juga suka" di halaman produk: kategori yang sama dulu, melingkar mulai sesudah produk ini, sehingga
 * TIAP produk ditautkan dari halaman produk lain (Search Console 22 Okt 2026: produk di urutan belakang "Crawled -
 * currently not indexed" tanpa referring page, karena semua halaman produk menautkan empat produk teratas yang sama).
 */
class ProdukTerkaitTest extends TestCase
{
    use RefreshDatabase;

    /** @return list<string> slug produk di section "Kamu mungkin juga suka" */
    private function terkait(string $slug): array
    {
        $html = $this->get('/produk/'.$slug)->assertOk()->getContent();
        $doc = new \DOMDocument;
        @$doc->loadHTML('<?xml encoding="utf-8"?>'.$html);
        $xp = new \DOMXPath($doc);
        $slugs = [];
        foreach ($xp->query('//section[@aria-labelledby="judul-lainnya"]//h3//a[@href]') as $a) {
            $slugs[] = basename(parse_url($a->getAttribute('href'), PHP_URL_PATH));
        }

        return $slugs;
    }

    public function test_kategori_sama_dulu_melingkar_dan_tiap_produk_dapat_link_masuk(): void
    {
        Settings::set('stock.allow_negative', false);
        $keripik = Category::factory()->create(['name' => 'Keripik', 'slug' => 'keripik']);
        $kerupuk = Category::factory()->create(['name' => 'Kerupuk', 'slug' => 'kerupuk']);
        $urut = [['k1', $keripik], ['r1', $kerupuk], ['k2', $keripik], ['r2', $kerupuk], ['r3', $kerupuk], ['k3', $keripik], ['r4', $kerupuk], ['k4', $keripik]];
        foreach ($urut as $i => [$slug, $kategori]) {
            $this->makeProduct(5, ['name' => 'Produk '.strtoupper($slug), 'slug' => $slug, 'sort_order' => $i + 1, 'category_id' => $kategori->id]);
        }

        // k3: kategori keripik melingkar sesudah k3 (k4, k1, k2), lalu kerupuk melingkar sesudah k3 (r4)
        $this->assertSame(['k4', 'k1', 'k2', 'r4'], $this->terkait('k3'));
        // r1: r2, r3, r4 lalu keripik pertama sesudah r1 (k2)
        $this->assertSame(['r2', 'r3', 'r4', 'k2'], $this->terkait('r1'));

        $masuk = array_fill_keys(array_column($urut, 0), 0);
        foreach (array_keys($masuk) as $slug) {
            $daftar = $this->terkait($slug);
            $this->assertCount(4, $daftar, $slug);
            $this->assertNotContains($slug, $daftar, "$slug menautkan dirinya sendiri");
            foreach ($daftar as $tujuan) {
                $masuk[$tujuan]++;
            }
        }
        $this->assertSame([], array_keys(array_filter($masuk, fn (int $n): bool => $n === 0)), 'produk tanpa link masuk dari halaman produk lain');

        // produk yang disembunyikan tidak ikut ditautkan
        Product::query()->where('slug', 'k4')->update(['is_active' => false]);
        $this->assertSame(['k1', 'k2', 'r4', 'r1'], $this->terkait('k3'));
    }
}
