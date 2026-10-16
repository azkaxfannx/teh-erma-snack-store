<?php

namespace Tests\Feature\Shop;

use App\Models\Product;
use App\Support\Aset;
use App\Support\ImageVariants;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Storage;
use Tests\TestCase;

/** Varian 600 px foto produk (dibuat saat disimpan dan lewat command) dan URL aset desain ber-versi. */
class ImageVariantsTest extends TestCase
{
    use RefreshDatabase;

    private function webp(int $w, int $h): string
    {
        $im = imagecreatetruecolor($w, $h);
        imagefill($im, 0, 0, imagecolorallocate($im, 240, 179, 35));
        ob_start();
        imagewebp($im, null, 80);

        return (string) ob_get_clean();
    }

    public function test_simpan_produk_membuat_varian_600_dan_kartu_memakainya(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produk/abc.webp', $this->webp(1600, 1600));
        Storage::disk('public')->put('produk/galeri.webp', $this->webp(1200, 900));

        $product = $this->makeProduct(5, ['name' => 'Keripik Uji', 'slug' => 'keripik-uji', 'image' => 'produk/abc.webp', 'gallery' => ['produk/galeri.webp']]);

        Storage::disk('public')->assertExists(['produk/abc-600.webp', 'produk/galeri-600.webp']);
        $this->assertSame([600, 600], array_slice(getimagesize(Storage::disk('public')->path('produk/abc-600.webp')), 0, 2));
        $this->assertSame([600, 450], array_slice(getimagesize(Storage::disk('public')->path('produk/galeri-600.webp')), 0, 2));
        $this->assertSame(Storage::disk('public')->url('produk/abc-600.webp'), $product->thumbUrl());
        $this->assertSame(Storage::disk('public')->url('produk/abc-600.webp').' 600w, '.Storage::disk('public')->url('produk/abc.webp').' 1600w', $product->imageSrcset());

        $html = $this->get('/produk')->assertOk()->getContent();
        $this->assertStringContainsString('src="'.Storage::disk('public')->url('produk/abc-600.webp').'"', $html);
        $this->assertStringContainsString('srcset="'.Storage::disk('public')->url('produk/abc-600.webp').' 600w', $html);
        // halaman produk dan data terstruktur tetap memakai foto asli resolusi penuh
        $this->assertStringContainsString('"image":["'.Storage::disk('public')->url('produk/abc.webp'), $this->get('/produk/keripik-uji')->getContent());
    }

    public function test_foto_kecil_tidak_dibuatkan_varian_dan_tidak_diberi_srcset(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produk/kecil.webp', $this->webp(500, 500));

        $product = $this->makeProduct(5, ['image' => 'produk/kecil.webp']);

        Storage::disk('public')->assertMissing('produk/kecil-600.webp');
        $this->assertSame(Storage::disk('public')->url('produk/kecil.webp'), $product->thumbUrl());
        $this->assertNull($product->imageSrcset());
    }

    public function test_command_mengisi_varian_yang_belum_ada(): void
    {
        Storage::fake('public');
        Storage::disk('public')->put('produk/lama.webp', $this->webp(1200, 1200));
        // foto lama yang tersimpan sebelum varian otomatis ada: event model dilewati
        Product::withoutEvents(fn () => $this->makeProduct(5, ['image' => 'produk/lama.webp']));
        Storage::disk('public')->assertMissing('produk/lama-600.webp');

        $this->artisan('toko:varian-gambar')->expectsOutputToContain('varian ada atau dibuat: 1')->assertSuccessful();

        Storage::disk('public')->assertExists('produk/lama-600.webp');
        $this->assertSame('produk/lama-600.webp', ImageVariants::path('produk/lama.webp'));
        $this->assertSame('foto-600.webp', ImageVariants::path('foto.jpg'));
    }

    public function test_aset_berversi_dan_srcset_hanya_memuat_varian_yang_ada(): void
    {
        $url = Aset::url('img/desain/kartu-keripik.webp');
        $this->assertMatchesRegularExpression('#/img/desain/kartu-keripik\.webp\?v=[0-9a-f]{8}$#', $url);

        $srcset = Aset::srcset('img/desain/kartu-keripik.webp', [600, 300], 1000);
        $this->assertMatchesRegularExpression('#kartu-keripik-600\.webp\?v=[0-9a-f]{8} 600w, .*kartu-keripik\.webp\?v=[0-9a-f]{8} 1000w$#', $srcset);
        // varian 300 tidak ada di disk, jadi tidak disebut
        $this->assertStringNotContainsString('-300.webp', $srcset);
        $this->assertStringEndsWith('/img/tidak-ada.webp', Aset::url('img/tidak-ada.webp'));
    }
}
