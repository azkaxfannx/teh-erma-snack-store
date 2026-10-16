<?php

namespace Tests\Feature\Shop;

use App\Support\Cart;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Hasil audit tiap section 16 Okt 2026 yang dikunci supaya tidak mundur: berat JavaScript per halaman (heuristic
 * STANDAR BF butir 8 dan 10), urutan heading, nama aksesibel tombol keranjang, dan pita berjalan.
 */
class LayoutTokoTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
    }

    public function test_halaman_toko_tanpa_komponen_livewire_tidak_memuat_script_livewire_tapi_memuat_alpine(): void
    {
        $this->makeProduct(5);
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertDoesNotMatchRegularExpression('#<script[^>]+livewire[^>]*\.js#', $html);
        $this->assertMatchesRegularExpression('#<script type="module" src="[^"]+/alpine-[^"]+\.js"#', $html);
        $this->assertStringNotContainsString('livewire:initialized', $html, 'pencatat ketikan awal hanya untuk halaman ber-Livewire');
    }

    public function test_checkout_memuat_livewire_tanpa_alpine_kedua_dan_memasang_pencatat_ketikan_awal(): void
    {
        $p = $this->makeProduct(5);
        Cart::set($p->id, 1);
        $html = $this->get('/checkout')->assertOk()->getContent();

        $this->assertMatchesRegularExpression('#<script[^>]+livewire[^>]*\.js#', $html);
        $this->assertDoesNotMatchRegularExpression('#/alpine-[^"]+\.js#', $html, 'dua Alpine di satu halaman');
        $this->assertStringContainsString("document.addEventListener('livewire:initialized'", $html);
    }

    public function test_heading_footer_h2_tombol_keranjang_memuat_angka_dan_pita_bukan_landmark(): void
    {
        $p = $this->makeProduct(5);
        Cart::set($p->id, 3);
        $html = $this->get('/cek-pesanan')->assertOk()->getContent();

        $this->assertStringContainsString('<h2 class="font-bold text-2xl lg:text-[1.875rem] mb-3">Mau jualan camilan Teh Erma?</h2>', $html);
        $this->assertStringContainsString('aria-label="Buka keranjang, 3 bungkus"', $html);
        $this->assertStringNotContainsString('aria-label="Keunggulan"', $html);
        $this->assertStringContainsString('aria-label="Jeda pita berjalan"', $html);
        $this->assertStringContainsString('<aside aria-label="Chat WhatsApp">', $html);
    }

    /** Tombol kembali ke atas (heuristic STANDAR BG) ada di semua halaman toko, termasuk yang ber-Livewire. */
    public function test_tombol_kembali_ke_atas_ada_di_footer_menumpuk_di_atas_whatsapp_dan_logo_jadi_tujuan_focus(): void
    {
        $p = $this->makeProduct(5);
        Cart::set($p->id, 1);

        foreach (['/', '/produk', '/faq', '/checkout'] as $path) {
            $html = $this->get($path)->assertOk()->getContent();
            $footer = substr($html, (int) strpos($html, '<footer'), (int) strpos($html, '</footer>') - (int) strpos($html, '<footer'));

            $this->assertStringContainsString('x-data="keAtas"', $footer, "$path: tombol di dalam footer (landmark)");
            $this->assertMatchesRegularExpression('#<button type="button" data-melayang x-show="tampil"[^>]+style="display: none"[^>]+aria-label="Kembali ke atas">#', $footer, "$path: tersembunyi sampai digulir");
            $this->assertStringContainsString('<a href="'.route('home').'" data-awal-halaman', $html, "$path: logo header tujuan focus");
            $this->assertMatchesRegularExpression('#<a href="[^"]+" target="_blank" rel="noopener" data-melayang#', $html, "$path: tombol WhatsApp ikut ditandai");
        }
    }
}
