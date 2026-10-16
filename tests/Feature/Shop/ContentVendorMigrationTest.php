<?php

namespace Tests\Feature\Shop;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Support\Settings;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Nama penyedia pembayaran hanya disebut di langkah bayar (checkout dan halaman pesanan), arahan pemilik 16 Okt 2026.
 * Migrasi 2026_10_17_000200 mengubah teks bawaan LAMA yang tersimpan di database production jadi SAMA PERSIS dengan
 * ContentSeeder, dan halaman publik lain tidak menyebut namanya sama sekali.
 */
class ContentVendorMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_10_17_000200_remove_payment_vendor_names_from_content.php';

    private function migration(): object
    {
        return require database_path(self::MIGRATION);
    }

    /** @return array<string, mixed> isi konten saja (tanpa updated_at) */
    private function snapshot(): array
    {
        return [
            'pages' => Page::query()->orderBy('slug')->get(['slug', 'title', 'excerpt', 'meta_description', 'body'])->toArray(),
            'faqs' => Faq::query()->orderBy('id')->get(['question', 'answer', 'group'])->toArray(),
        ];
    }

    private function vendorMentions(): int
    {
        return substr_count(json_encode($this->snapshot(), JSON_UNESCAPED_UNICODE | JSON_UNESCAPED_SLASHES), 'Midtrans');
    }

    public function test_teks_lama_production_jadi_sama_persis_dengan_seeder_dan_aman_dijalankan_ulang(): void
    {
        $this->seed(ContentSeeder::class);
        $harapan = $this->snapshot();
        $this->assertSame(0, $this->vendorMentions(), 'seeder sendiri tidak boleh menyebut nama penyedia pembayaran');

        // tulis balik teks bawaan LAMA (yang tersimpan di production) dari teks baru seeder
        $ref = new \ReflectionClass($this->migration());
        foreach ($ref->getConstant('PAGES') as $slug => $columns) {
            $page = DB::table('pages')->where('slug', $slug)->first();
            $this->assertNotNull($page, "halaman {$slug} ada di seeder");
            foreach ($columns as $column => $swaps) {
                $text = (string) $page->{$column};
                foreach ($swaps as $old => $new) {
                    $this->assertSame(1, substr_count($text, $new), "teks baru {$slug}.{$column} muncul tepat sekali di seeder: {$new}");
                    $text = str_replace($new, $old, $text);
                }
                DB::table('pages')->where('id', $page->id)->update([$column => $text]);
            }
        }
        foreach ($ref->getConstant('FAQ_ANSWERS') as $old => $new) {
            $faq = DB::table('faqs')->where('answer', 'like', '%'.$new.'%')->first();
            $this->assertNotNull($faq, "jawaban FAQ baru ada di seeder: {$new}");
            DB::table('faqs')->where('id', $faq->id)->update(['answer' => str_replace($new, $old, $faq->answer)]);
        }
        $this->assertSame(17, $this->vendorMentions(), 'simulasi production memuat 17 sebutan lama, sama dengan ContentSeeder versi 0dccd8c');

        $this->migration()->up();
        $this->assertSame($harapan, $this->snapshot());
        $this->assertSame(0, $this->vendorMentions());

        $this->migration()->up();
        $this->assertSame($harapan, $this->snapshot());
    }

    public function test_tulisan_pemilik_tidak_disentuh(): void
    {
        $tulisanPemilik = '<p>Pembayaran lewat Midtrans, ditulis ulang sendiri oleh pemilik.</p>';
        $privasi = Page::query()->create(['slug' => 'kebijakan-privasi', 'title' => 'Privasi', 'body' => $tulisanPemilik, 'is_published' => true]);
        $faq = Faq::query()->create(['question' => 'Bayar?', 'answer' => '<p>Lewat Midtrans, versi pemilik.</p>', 'group' => 'Pembayaran', 'is_published' => true]);

        $this->migration()->up();

        $this->assertSame($tulisanPemilik, $privasi->fresh()->body);
        $this->assertSame('<p>Lewat Midtrans, versi pemilik.</p>', $faq->fresh()->answer);
    }

    public function test_halaman_publik_di_luar_langkah_bayar_tidak_menyebut_penyedia_pembayaran(): void
    {
        $this->seed(ContentSeeder::class);
        Settings::set('checkout.enabled_payments', ['bca_va', 'other_qris']);
        $kategori = Category::factory()->create(['name' => 'Keripik', 'slug' => 'keripik']);
        $produk = $this->makeProduct(10, ['name' => 'Keripik Singkong', 'slug' => 'keripik-singkong', 'category_id' => $kategori->id]);

        $alamat = ['/', '/produk', '/produk/'.$produk->slug, '/kategori/keripik', '/keranjang', '/cek-pesanan', '/reseller', '/faq', '/kontak', '/llms.txt'];
        foreach (Page::query()->pluck('slug') as $slug) {
            $alamat[] = '/'.$slug;
        }
        foreach ($alamat as $url) {
            $this->get($url)->assertOk()->assertDontSee('Midtrans', false)->assertDontSee('{cara_bayar}', false);
        }

        // token {cara_bayar} mengikuti Pengaturan Toko, sama dengan accordion produk
        $this->get('/cara-pesan')->assertSee('pilih cara bayar di halaman pembayaran: transfer bank atau QRIS.', false);
        $this->get('/faq')->assertSee('Bisa bayar lewat transfer bank atau QRIS.', false);
        $this->get('/produk/'.$produk->slug)->assertSee('Bayar lewat transfer bank atau QRIS di halaman pembayaran sesudah checkout.', false);
    }
}
