<?php

namespace Tests\Feature\Shop;

use App\Models\Faq;
use App\Models\Page;
use Database\Seeders\ContentSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\DB;
use Tests\TestCase;

/**
 * Migrasi 2026_10_22_000100: teks link di isi halaman dan FAQ yang kembar dengan label menu/footer (Seobility 22 Okt 2026)
 * diganti teks deskriptif. Teks bawaan LAMA di database production jadi SAMA PERSIS dengan ContentSeeder, aman dijalankan
 * ulang, dan tulisan pemilik tidak disentuh.
 */
class ContentLinkTextMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const MIGRATION = 'migrations/2026_10_22_000100_descriptive_link_texts_in_content.php';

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

    public function test_teks_lama_jadi_sama_persis_dengan_seeder_dan_aman_dijalankan_ulang(): void
    {
        $this->seed(ContentSeeder::class);
        $harapan = $this->snapshot();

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
        $this->assertNotSame($harapan, $this->snapshot(), 'simulasi production harus memuat teks lama');

        $this->migration()->up();
        $this->assertSame($harapan, $this->snapshot());

        $this->migration()->up();
        $this->assertSame($harapan, $this->snapshot());
    }

    public function test_tulisan_pemilik_tidak_disentuh(): void
    {
        $tulisan = '<p>Mau jadi reseller? Buka halaman <a href="/reseller">Reseller</a> ya, versi pemilik.</p>';
        $page = Page::query()->create(['slug' => 'tentang-kami', 'title' => 'Tentang', 'body' => $tulisan, 'is_published' => true]);
        $faq = Faq::query()->create(['question' => 'Reseller?', 'answer' => '<p>Lihat <a href="/reseller">Reseller</a>.</p>', 'group' => 'Reseller', 'is_published' => true]);

        $this->migration()->up();

        $this->assertSame($tulisan, $page->fresh()->body);
        $this->assertSame('<p>Lihat <a href="/reseller">Reseller</a>.</p>', $faq->fresh()->answer);
    }
}
