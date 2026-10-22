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
        $this->assertStringContainsString('<aside aria-label="Chat WhatsApp"', $html);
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

    /**
     * Form reseller footer (heuristic STANDAR BJ, katalog 1188): tombol segaris tepi bawah dengan KOLOM, bukan rata atas
     * label; kolom 64 px tepi 1 px dan flex penuh; di HP tombol selebar kolom. Angkanya dari form newsletter rujukan
     * yang diukur; kesejajaran di browser dijaga gate `sebaris` di alat/uji/audit-section.mjs.
     */
    public function test_form_reseller_footer_tombol_segaris_bawah_dengan_kolom_seperti_rujukan(): void
    {
        $html = $this->get('/faq')->assertOk()->getContent();
        $mulai = (int) strpos($html, '<form action="'.route('reseller').'"');
        $form = substr($html, $mulai, (int) strpos($html, '</form>', $mulai) - $mulai);

        $this->assertNotSame('', $form, 'form reseller footer ada');
        $this->assertStringContainsString('class="flex flex-col sm:flex-row gap-3.5 sm:gap-[15px]"', $form);
        $this->assertStringContainsString('<label class="flex-1 min-w-0">', $form, 'kolom flex penuh, tanpa max-w');
        $this->assertStringContainsString('<span class="block font-bold leading-[19px] pb-1.5">Nomor WhatsApp</span>', $form, 'label 25 px total seperti rujukan');
        $this->assertMatchesRegularExpression('#<input type="tel" name="wa"[^>]+class="field !rounded-2xl !border !border-cream-900 h-16 !py-0"#', $form);
        $this->assertMatchesRegularExpression('#<button type="submit" class="[^"]*w-full sm:w-auto sm:self-end">Daftar</button>#', $form);
        $this->assertStringNotContainsString('self-start', $form, 'tombol rata atas menempel ke label (bug 1188)');
    }

    /**
     * Nilai per breakpoint dari CSS variable section rujukan (heuristic STANDAR BK, katalog 1190 sampai 1199). Geometrinya
     * dibuktikan di browser oleh alat/rujukan/banding-tinggi-section.mjs; test ini menjaga kelasnya tidak mundur.
     */
    public function test_beranda_memakai_nilai_breakpoint_rujukan(): void
    {
        $this->makeProduct(5);
        $html = $this->get('/')->assertOk()->getContent();

        $this->assertStringContainsString('min-h-[max(600px,min(164.41vw,calc(100vh-144px)))] lg:min-h-[min(57vw,calc(100vh-144px))]', $html, 'rumus tinggi hero rujukan');
        $this->assertStringContainsString('pt-18 pb-34 md:pt-20 md:pb-20 lg:pt-8 lg:pb-24', $html, 'padding desktop section pill');
        $this->assertStringNotContainsString('pt-2 lg:pt-4 flex gap-4 lg:gap-6 flex-wrap flex-row justify-center', $html, 'grup pill di luar .rte tanpa pt');
        $this->assertStringContainsString('pt-12 pb-12 lg:pb-16', $html, 'padding bawah desktop pita');
        $this->assertStringContainsString('lg:min-h-[813px]', $html, 'tinggi minimal pita');
        $this->assertSame(2, substr_count($html, '<div class="h-4" aria-hidden="true"></div>'), 'ruang pagination dua carousel');
        $this->assertStringContainsString('button button-primary w-full meganav-content-button', $html, 'varian tombol megamenu 1240 px');
        $this->assertStringContainsString('viewBox="0 0 22 20"', $html, 'panah carousel proporsi rujukan');
        $this->assertStringContainsString('viewBox="-1.2 -1 52.4 56.2"', $html, 'ilustrasi jempol tabel banding');
        // sizes kartu kategori = lebar terukur; 85vw dulu membuat HP 412 DPR 1,75 mengunduh file 1000 px (22 Okt 2026)
        // jumlah kartu ikut data kategori, jadi yang dikunci: tiap kartu memakai sizes baru dan sizes lama tidak tersisa
        $this->assertSame(substr_count($html, 'aspect-[1/1.288]'), substr_count($html, 'sizes="(min-width: 1024px) calc(33vw - 70px), (min-width: 640px) calc(50vw - 62px), calc(100vw - 84px)"'));
        $this->assertStringContainsString('calc(100vw - 84px)', $html);
        $this->assertStringNotContainsString('45vw, 85vw', $html);
    }

    /** Katalog dan halaman produk memakai kelas rujukan (STANDAR BK): grid koleksi, subjudul, dan blok produk. */
    public function test_katalog_dan_halaman_produk_memakai_kelas_rujukan(): void
    {
        $p = $this->makeProduct(5);

        $katalog = $this->get('/produk')->assertOk()->getContent();
        $this->assertStringContainsString('<ul class="grid grid-cols-2 lg:grid-cols-3 gap-x-4 sm:gap-gutter gap-y-8 sm:gap-y-10 md:gap-y-15">', $katalog, 'grid .collection-products rujukan');
        $this->assertStringContainsString('<p class="body-xl relative mt-8 max-w-3xl mx-auto text-balance">', $katalog, 'subjudul di bawah judul');

        $produk = $this->get(route('products.show', $p))->assertOk()->getContent();
        $this->assertStringContainsString('<div class="px-gutter lg:container gap-gutter grid grid-cols-1 md:grid-cols-2 xl:grid-cols-12">', $produk, 'blok div.product rujukan');
        $this->assertStringContainsString('<div class="md:self-start md:sticky md:pl-1 md:inset-x-0 md:top-0 xl:col-span-4">', $produk, 'kolom form sticky mulai 768');
        $this->assertStringNotContainsString('order-2 lg:order-1', $produk, 'di HP galeri tampil lebih dulu, seperti rujukan');
        // akordeon rule rujukan: garis bawah tiap item, celah 4 px, tanpa garis atas; isi di kotak bertepi; "+" jadi "-"
        $this->assertStringContainsString('<div class="space-y-1" x-data="{ buka: null }">', $produk);
        $this->assertGreaterThanOrEqual(3, substr_count($produk, '<div class="border-b border-primary/20">'));
        $this->assertStringContainsString('<div class="rte border border-cream-900 rounded-2xl p-4 text-sm">', $produk);
        $this->assertStringNotContainsString('divide-y divide-primary/20 border-y', $produk, 'garis atas akordeon lama');
    }
}
