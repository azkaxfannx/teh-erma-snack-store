<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use ReflectionClassConstant;
use Tests\TestCase;

/**
 * Deskripsi produk sementara (owner 22 Okt 2026: "saat ini diisikan apa dulu"): dari foto plus saran penyajian, TANPA
 * klaim komposisi, berat, halal, masa simpan, atau kesehatan. Migration 2026_10_22_000200 dan StoreSeeder memakai teks
 * yang sama, dan suntingan pemilik di panel tidak pernah ditimpa.
 */
class DeskripsiProdukTest extends TestCase
{
    use RefreshDatabase;

    /** kata yang menandai klaim yang belum pernah diberikan owner */
    private const KLAIM = ['halal', 'gram', 'pengawet', 'bpom', 'pirt', 'bahan', 'dibuat dari', 'terbuat', 'kedaluwarsa',
        'kadaluwarsa', 'tahan ', 'sehat', 'bergizi', 'gizi', 'homemade', 'rumahan', 'asli', 'alami', 'premium', 'terbaik'];

    private function migrasi(): object
    {
        return require database_path('migrations/2026_10_22_000200_expand_product_descriptions.php');
    }

    public function test_seeder_dan_migration_memakai_teks_yang_sama_tanpa_klaim(): void
    {
        $migrasi = $this->migrasi();
        $seeder = collect((new ReflectionClassConstant(StoreSeeder::class, 'PRODUCTS'))->getValue())->pluck('description', 'slug');

        $this->assertCount(16, $migrasi::DESKRIPSI);
        foreach ($migrasi::DESKRIPSI as $slug => [, $baru]) {
            $this->assertSame($baru, $seeder[$slug], "seeder dan migration beda untuk {$slug}");
            foreach (self::KLAIM as $kata) {
                $this->assertStringNotContainsString($kata, mb_strtolower($baru), "klaim '{$kata}' di {$slug}");
            }
            $this->assertSame([0, 0], [substr_count($baru, "\u{2014}"), substr_count($baru, "\u{2013}")], "dash di {$slug}");
        }
        $baru = array_column($migrasi::DESKRIPSI, 1);
        $this->assertSame(count($baru), count(array_unique($baru)));
    }

    public function test_migration_mengganti_teks_bawaan_saja_dan_aman_diulang(): void
    {
        $migrasi = $this->migrasi();
        [$lamaUbi, $baruUbi] = $migrasi::DESKRIPSI['keripik-ubi-ungu'];
        [$lamaSimping] = $migrasi::DESKRIPSI['simping'];

        $ubi = Product::factory()->create(['slug' => 'keripik-ubi-ungu', 'description' => $lamaUbi]);
        $simping = Product::factory()->create(['slug' => 'simping', 'description' => 'Isi 100 gram, ditulis pemilik di panel.']);
        $lain = Product::factory()->create(['slug' => 'produk-lain', 'description' => $lamaSimping]);

        $migrasi->up();
        $migrasi->up();

        $this->assertSame($baruUbi, $ubi->fresh()->description);
        $this->assertSame('Isi 100 gram, ditulis pemilik di panel.', $simping->fresh()->description);
        // pencocokan per slug: teks bawaan simping di produk lain tidak ikut diganti
        $this->assertSame($lamaSimping, $lain->fresh()->description);
    }
}
