<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Perbarui konten bawaan yang SUDAH tersimpan di database production (ContentSeeder memakai firstOrCreate, jadi seeder
 * baru tidak menimpa baris lama):
 *
 * 1. Kebijakan Privasi: situs kini memakai Google Analytics, jadi kalimat "tidak memasang pelacak pihak ketiga" diganti
 *    pengungkapan statistik kunjungan, Google masuk daftar penerima, dasar pemrosesan, dan cara menolaknya.
 * 2. Batas waktu retur ditulis lewat token {batas_retur} (nilai Pengaturan Toko returns.window_days), supaya halaman,
 *    data terstruktur kebijakan pengembalian, dan llms.txt selalu sama.
 * 3. Nama kelompok FAQ bawaan tampil sebagai judul ("pesan" jadi "Pemesanan").
 *
 * Hanya potongan teks bawaan yang PERSIS sama yang diganti, jadi suntingan pemilik di bagian lain tidak tersentuh, dan
 * menjalankannya dua kali tidak mengubah apa pun.
 */
return new class extends Migration
{
    /** @var array<string, array<string, string>> slug halaman => [teks lama => teks baru] */
    private const PAGES = [
        'kebijakan-privasi' => [
            '<li><strong>Data teknis:</strong> alamat IP dan cookie sesi yang dibutuhkan supaya keranjang dan formulir bekerja. Kami tidak memasang iklan atau pelacak pihak ketiga.</li>'
                => "<li><strong>Data teknis:</strong> alamat IP dan cookie sesi yang dibutuhkan supaya keranjang dan formulir bekerja.</li>\n"
                .'<li><strong>Statistik kunjungan:</strong> kami memakai Google Analytics untuk menghitung kunjungan dan pembelian secara keseluruhan: halaman yang dibuka, produk yang dilihat atau dibeli beserta nomor pesanannya, jenis perangkat dan browser, perkiraan lokasi sampai tingkat kota, dan dari mana kunjungan datang. Google Analytics memasang cookie <code>_ga</code> di browsermu. Nama, nomor WhatsApp, email, dan alamatmu tidak kami kirim ke Google. Kami tidak memasang iklan.</li>',
            '<li>memenuhi kewajiban hukum, termasuk pencatatan transaksi dan pajak.</li>'
                => "<li>menghitung statistik kunjungan dan penjualan supaya toko ini bisa diperbaiki;</li>\n"
                .'<li>memenuhi kewajiban hukum, termasuk pencatatan transaksi dan pajak.</li>',
            'kami akan meminta persetujuanmu lebih dulu dan kamu bisa menariknya kapan saja.</p>'
                => 'kami akan meminta persetujuanmu lebih dulu dan kamu bisa menariknya kapan saja. Statistik kunjungan diproses berdasarkan kepentingan yang sah untuk memperbaiki toko ini, dan kamu bisa menolaknya kapan saja.</p>'
                ."\n<h2>Menolak statistik kunjungan</h2>\n"
                .'<p>Blokir atau hapus cookie situs ini di pengaturan browser, atau pasang <a href="https://tools.google.com/dlpage/gaoptout" rel="noopener">Google Analytics Opt-out Browser Add-on</a>. Belanja tetap bisa dilakukan seperti biasa.</p>',
            '<li><strong>penyedia server</strong> tempat situs ini berjalan.</li>'
                => "<li><strong>Google</strong>, penyedia Google Analytics, sebatas statistik kunjungan di atas;</li>\n"
                .'<li><strong>penyedia server</strong> tempat situs ini berjalan.</li>',
        ],
        'pengiriman' => [
            'hubungi kami paling lambat 2 hari kerja sesudah paket diterima' => 'hubungi kami paling lambat {batas_retur} sesudah paket diterima',
        ],
        'kebijakan-pengembalian' => [
            'paling lambat <strong>2 hari kerja sejak barang diterima</strong>' => 'paling lambat <strong>{batas_retur} sejak barang diterima</strong>',
        ],
        'syarat-dan-ketentuan' => [
            'pembatalan pembelian paling lambat 2 hari kerja sejak barang diterima' => 'pembatalan pembelian paling lambat {batas_retur} sejak barang diterima',
        ],
    ];

    /** @var array<string, string> */
    private const FAQ_ANSWERS = [
        'Hubungi kami paling lambat 2 hari kerja sejak paket diterima' => 'Hubungi kami paling lambat {batas_retur} sejak paket diterima',
    ];

    /** @var array<string, string> */
    private const FAQ_GROUPS = ['pesan' => 'Pemesanan', 'bayar' => 'Pembayaran', 'kirim' => 'Pengiriman', 'reseller' => 'Reseller'];

    public function up(): void
    {
        foreach (self::PAGES as $slug => $swaps) {
            $page = DB::table('pages')->where('slug', $slug)->first(['id', 'body']);
            if ($page) {
                $this->swap('pages', $page->id, 'body', (string) $page->body, $swaps);
            }
        }

        foreach (DB::table('faqs')->get(['id', 'answer']) as $faq) {
            $this->swap('faqs', $faq->id, 'answer', (string) $faq->answer, self::FAQ_ANSWERS);
        }

        foreach (self::FAQ_GROUPS as $old => $new) {
            DB::table('faqs')->where('group', $old)->update(['group' => $new, 'updated_at' => now()]);
        }
    }

    public function down(): void
    {
        // perubahan konten tidak dikembalikan otomatis: pemilik bisa saja sudah menyunting halaman sesudahnya
    }

    /** @param array<string, string> $swaps */
    private function swap(string $table, int $id, string $column, string $text, array $swaps): void
    {
        $new = $text;
        foreach ($swaps as $old => $replacement) {
            if (str_contains($new, $old) && ! str_contains($new, $replacement)) {
                $new = str_replace($old, $replacement, $new);
            }
        }
        if ($new !== $text) {
            DB::table($table)->where('id', $id)->update([$column => $new, 'updated_at' => now()]);
        }
    }
};
