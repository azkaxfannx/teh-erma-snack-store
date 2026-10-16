<?php

namespace Tests\Feature\Shop;

use App\Models\Faq;
use App\Models\Page;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Migrasi konten 2026_10_17_000100: database production berisi teks bawaan LAMA (seeder firstOrCreate tidak
 * menimpanya). Yang diganti hanya potongan bawaan yang persis sama, dan menjalankannya ulang tidak mengubah apa pun.
 */
class ContentMigrationTest extends TestCase
{
    use RefreshDatabase;

    private const PRIVASI_LAMA = '<ul>
<li><strong>Data teknis:</strong> alamat IP dan cookie sesi yang dibutuhkan supaya keranjang dan formulir bekerja. Kami tidak memasang iklan atau pelacak pihak ketiga.</li>
</ul>
<ul>
<li>menghubungimu soal pesanan, pembayaran, pengiriman, dan pengaduan;</li>
<li>memenuhi kewajiban hukum, termasuk pencatatan transaksi dan pajak.</li>
</ul>
<p>Dasar pemrosesannya adalah pelaksanaan perjanjian jual beli yang kamu buat saat memesan dan pemenuhan kewajiban hukum. Kalau kelak kami ingin mengirim promosi, kami akan meminta persetujuanmu lebih dulu dan kamu bisa menariknya kapan saja.</p>
<ul>
<li><strong>perusahaan kurir</strong> yang kamu pilih, sebatas nama, nomor, dan alamat penerima;</li>
<li><strong>penyedia server</strong> tempat situs ini berjalan.</li>
</ul>';

    private function migrate(): void
    {
        (require database_path('migrations/2026_10_17_000100_update_content_for_analytics_and_return_token.php'))->up();
    }

    private function page(string $slug, string $body): Page
    {
        return Page::query()->create(['slug' => $slug, 'title' => $slug, 'body' => $body, 'is_published' => true]);
    }

    public function test_teks_bawaan_lama_diganti_dan_menjalankan_ulang_tidak_mengubah_apa_pun(): void
    {
        $privasi = $this->page('kebijakan-privasi', self::PRIVASI_LAMA);
        $retur = $this->page('kebijakan-pengembalian', '<p>Kamu bisa meminta penukaran barang atau pembatalan pembelian paling lambat <strong>2 hari kerja sejak barang diterima</strong> kalau:</p>');
        $kirim = $this->page('pengiriman', '<p>Kalau paket datang rusak, hubungi kami paling lambat 2 hari kerja sesudah paket diterima. Foto mempercepat.</p>');
        $syarat = $this->page('syarat-dan-ketentuan', '<p>Kamu bisa meminta penukaran barang atau pembatalan pembelian paling lambat 2 hari kerja sejak barang diterima kalau barang salah.</p>');
        $faq = Faq::query()->create(['question' => 'Paket rusak?', 'answer' => '<p>Hubungi kami paling lambat 2 hari kerja sejak paket diterima, sertakan fotonya.</p>', 'group' => 'kirim', 'is_published' => true]);
        $faqLain = Faq::query()->create(['question' => 'Cara pesan?', 'answer' => '<p>Pilih produk.</p>', 'group' => 'Grup buatan pemilik', 'is_published' => true]);

        $this->migrate();

        $body = $privasi->fresh()->body;
        $this->assertStringNotContainsString('pelacak pihak ketiga', $body);
        $this->assertStringContainsString('<li><strong>Statistik kunjungan:</strong> kami memakai Google Analytics', $body);
        $this->assertStringContainsString('<li><strong>Google</strong>, penyedia Google Analytics, sebatas statistik kunjungan di atas;</li>', $body);
        $this->assertStringContainsString('<li>menghitung statistik kunjungan dan penjualan supaya toko ini bisa diperbaiki;</li>', $body);
        $this->assertStringContainsString('<h2>Menolak statistik kunjungan</h2>', $body);
        $this->assertStringContainsString('<strong>{batas_retur} sejak barang diterima</strong>', $retur->fresh()->body);
        $this->assertStringContainsString('paling lambat {batas_retur} sesudah paket diterima', $kirim->fresh()->body);
        $this->assertStringContainsString('paling lambat {batas_retur} sejak barang diterima', $syarat->fresh()->body);
        $this->assertStringContainsString('paling lambat {batas_retur} sejak paket diterima', $faq->fresh()->answer);
        $this->assertSame('Pengiriman', $faq->fresh()->group);
        $this->assertSame('Grup buatan pemilik', $faqLain->fresh()->group);

        $sesudah = [$privasi->fresh()->body, $retur->fresh()->body, $kirim->fresh()->body, $syarat->fresh()->body, $faq->fresh()->answer];
        $this->migrate();
        $this->assertSame($sesudah, [$privasi->fresh()->body, $retur->fresh()->body, $kirim->fresh()->body, $syarat->fresh()->body, $faq->fresh()->answer]);
        $this->assertSame(1, substr_count($privasi->fresh()->body, 'Menolak statistik kunjungan'));
        $this->assertSame(1, substr_count($privasi->fresh()->body, '<strong>Google</strong>'));
    }

    public function test_halaman_yang_sudah_disunting_pemilik_tidak_disentuh(): void
    {
        $tulisanPemilik = '<p>Kebijakan privasi versi pemilik, ditulis ulang sendiri.</p>';
        $privasi = $this->page('kebijakan-privasi', $tulisanPemilik);
        $retur = $this->page('kebijakan-pengembalian', '<p>Retur dalam 3 hari kerja.</p>');

        $this->migrate();

        $this->assertSame($tulisanPemilik, $privasi->fresh()->body);
        $this->assertSame('<p>Retur dalam 3 hari kerja.</p>', $retur->fresh()->body);
    }
}
