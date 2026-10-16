<?php

namespace Tests\Feature\Shop;

use App\Support\Cart;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Keranjang client-first (heuristic STANDAR BF): browser mengirim keadaan lengkap ke PUT /keranjang, server mengecek
 * produk dan stok lalu menjawab keadaan yang sah. Layout membawa keadaan awal untuk store Alpine.
 */
class CartSyncTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
    }

    public function test_keadaan_dari_browser_disimpan_dipotong_ke_stok_dan_urutannya_tetap(): void
    {
        $a = $this->makeProduct(5, ['name' => 'Keripik Ubi Ungu', 'price' => 10000]);
        $b = $this->makeProduct(50, ['name' => 'Tahu Bulat', 'price' => 12000]);

        $res = $this->putJson('/keranjang', ['items' => [$b->id => 3, $a->id => 9]])->assertOk();

        $this->assertSame([$b->id => 3, $a->id => 5], Cart::items());
        $this->assertSame([$b->id, $a->id], array_column($res->json('items'), 'id'));
        $this->assertSame([3, 5], array_column($res->json('items'), 'qty'));
        $this->assertSame(8, $res->json('jumlah'));
        $this->assertSame(['Stok Keripik Ubi Ungu tinggal 5.'], $res->json('pesan'));
        $this->assertSame(5, $res->json('items.1.maks'));
        $this->assertSame(10000, $res->json('items.1.harga'));
    }

    public function test_produk_tersembunyi_habis_dan_jumlah_nol_dikeluarkan(): void
    {
        $habis = $this->makeProduct(0, ['name' => 'Kerupuk Kulit']);
        $tersembunyi = $this->makeProduct(10, ['name' => 'Ketempling', 'is_active' => false]);
        $ada = $this->makeProduct(10, ['name' => 'Potato Stik']);

        $res = $this->putJson('/keranjang', ['items' => [$habis->id => 1, $tersembunyi->id => 2, $ada->id => 0, 999999 => 1]])->assertOk();

        $this->assertSame([], Cart::items());
        $this->assertSame([], $res->json('items'));
        $this->assertContains('Stok Kerupuk Kulit sedang habis.', $res->json('pesan'));
        $this->assertContains('Ada produk yang sedang tidak dijual, jadi dikeluarkan dari keranjang.', $res->json('pesan'));
    }

    public function test_kirim_beacon_saat_halaman_ditinggal_dan_keranjang_dikosongkan(): void
    {
        $p = $this->makeProduct(10);
        $this->put('/keranjang', ['items' => [$p->id => 4]])->assertOk();
        $this->assertSame([$p->id => 4], Cart::items());

        // form dari navigator.sendBeacon: keranjang kosong ditandai eksplisit, request tanpa isi ditolak
        $this->put('/keranjang', ['kosong' => '1'])->assertOk();
        $this->assertSame([], Cart::items());
        $this->put('/keranjang', [])->assertStatus(422);
    }

    public function test_layout_membawa_keadaan_awal_store_dan_json_untuk_bfcache(): void
    {
        $p = $this->makeProduct(10, ['name' => 'Coco Crunch', 'price' => 10000]);
        $this->putJson('/keranjang', ['items' => [$p->id => 2]]);

        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="csrf-token" content="', $html);
        $this->assertMatchesRegularExpression('#window\.__keranjang = JSON\.parse\(#', $html);
        $this->assertStringContainsString('x-text="$store.keranjang.jumlah">2</span>', $html);
        $this->assertStringNotContainsString('wire:id', $html, 'halaman toko biasa tidak punya komponen Livewire lagi');

        $this->getJson('/keranjang')->assertOk()->assertJsonPath('items.0.nama', 'Coco Crunch')->assertJsonPath('jumlah', 2);
    }

    public function test_halaman_keranjang_tanpa_reload_dan_baris_server_untuk_tanpa_javascript(): void
    {
        $p = $this->makeProduct(10, ['name' => 'Keciput Wijen', 'price' => 10000]);
        $this->putJson('/keranjang', ['items' => [$p->id => 3]]);

        $html = $this->get('/keranjang')->assertOk()->getContent();
        $this->assertStringNotContainsString('location.reload', $html);
        $this->assertStringContainsString('3 x Rp10.000', $html);
        $this->assertStringContainsString('x-for="item in $store.keranjang.items"', $html);
        $this->assertStringContainsString('$store.keranjang.pergi($event, $el.href)', $html);
    }
}
