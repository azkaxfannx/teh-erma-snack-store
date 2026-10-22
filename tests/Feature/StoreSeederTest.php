<?php

namespace Tests\Feature;

use App\Models\Product;
use Database\Seeders\StoreSeeder;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/**
 * Data awal toko: 16 produk dengan harga dari owner (22 Okt 2026), foto terpasang untuk SEMUA produk (produk tanpa foto
 * tampil kosong di katalog), dan seeder aman dijalankan ulang di production tanpa menimpa ubahan pemilik.
 */
class StoreSeederTest extends TestCase
{
    use RefreshDatabase;

    public function test_enam_belas_produk_harga_owner_dan_foto_lengkap(): void
    {
        Storage::fake('public');
        $this->seed(StoreSeeder::class);

        $produk = Product::query()->with('category')->orderBy('sort_order')->get();
        $this->assertCount(16, $produk);
        $harga = $produk->pluck('price', 'slug')->all();
        $this->assertSame(5000, $harga['potato-stik']);
        $this->assertSame(5000, $harga['coco-crunch']);
        $this->assertSame(20000, $harga['keciput-wijen']);
        $lain = array_diff_key($harga, array_flip(['potato-stik', 'coco-crunch', 'keciput-wijen']));
        $this->assertSame([10000], array_values(array_unique($lain)), 'selain tiga itu semua Rp10.000');

        // lima produk dari foto yang dinamai owner 22 Okt 2026
        $this->assertSame(
            ['basreng-ori' => 'aneka-snack', 'basreng-pedas' => 'aneka-snack', 'kuping-gajah' => 'aneka-snack', 'keripik-stik-talas' => 'keripik', 'simping' => 'kerupuk'],
            $produk->whereIn('slug', ['basreng-ori', 'basreng-pedas', 'kuping-gajah', 'keripik-stik-talas', 'simping'])->mapWithKeys(fn (Product $p): array => [$p->slug => $p->category->slug])->all(),
        );
        $this->assertSame(range(1, 16), $produk->pluck('sort_order')->all());
        $this->assertSame(16, $produk->pluck('sku')->unique()->count());

        foreach ($produk as $p) {
            $this->assertSame("produk/{$p->slug}.webp", $p->image, "{$p->slug}: foto belum ada di database/seeders/assets/produk");
            Storage::disk('public')->assertExists("produk/{$p->slug}.webp");
            Storage::disk('public')->assertExists("produk/{$p->slug}-600.webp");
            $this->assertTrue($p->is_active);
        }
    }

    public function test_jalan_ulang_tidak_menggandakan_dan_tidak_menimpa_ubahan_pemilik(): void
    {
        Storage::fake('public');
        $this->seed(StoreSeeder::class);
        Product::query()->where('slug', 'simping')->update(['price' => 12500, 'name' => 'Simping Bawang']);

        $this->seed(StoreSeeder::class);

        $this->assertSame(16, Product::query()->count());
        $simping = Product::query()->where('slug', 'simping')->sole();
        $this->assertSame(12500, $simping->price);
        $this->assertSame('Simping Bawang', $simping->name);
    }
}
