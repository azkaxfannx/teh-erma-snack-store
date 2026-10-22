<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Teks link di isi halaman dan FAQ yang sama persis dengan label menu atau footer di halaman yang sama dibuat lebih
 * deskriptif (Seobility 22 Okt 2026, Link structure: "Some anchor texts are used more than once"). Contoh: link
 * "Reseller" di halaman Tentang dan FAQ kembar dengan menu header "Reseller", dan halaman Syarat dan Ketentuan menautkan
 * tiga kebijakan masing-masing dua kali dengan teks yang sama.
 *
 * Sama seperti 2026_10_17_000100 dan 000200: hanya potongan teks bawaan yang PERSIS sama yang diganti, jadi suntingan
 * pemilik di bagian lain tidak tersentuh, dan menjalankannya dua kali tidak mengubah apa pun. Hasilnya sama persis dengan
 * ContentSeeder (dibuktikan ContentLinkTextMigrationTest).
 */
return new class extends Migration
{
    /** @var array<string, array<string, array<string, string>>> slug halaman => kolom => [teks lama => teks baru] */
    private const PAGES = [
        'tentang-kami' => [
            'body' => [
                'Daftar lewat halaman <a href="/reseller">Reseller</a>, nanti admin menghubungi lewat WhatsApp.'
                    => 'Daftar lewat <a href="/reseller">formulir pendaftaran reseller</a>, nanti admin menghubungi lewat WhatsApp.',
            ],
        ],
        'syarat-dan-ketentuan' => [
            'body' => [
                'Waktu proses dan ketentuan pengiriman lainnya ada di <a href="/pengiriman">Kebijakan Pengiriman</a>.'
                    => 'Waktu proses dan ketentuan pengiriman lainnya ada di <a href="/pengiriman">rincian kebijakan pengiriman</a>.',
                'Rinciannya di <a href="/kebijakan-pengembalian">Kebijakan Pengembalian Barang dan Dana</a>.'
                    => 'Rinciannya ada di <a href="/kebijakan-pengembalian">ketentuan penukaran dan pengembalian dana</a>.',
                'hanya untuk memproses pesanan, sesuai <a href="/kebijakan-privasi">Kebijakan Privasi</a>.'
                    => 'hanya untuk memproses pesanan, sesuai <a href="/kebijakan-privasi">kebijakan privasi kami</a>.',
            ],
        ],
    ];

    /** @var array<string, string> */
    private const FAQ_ANSWERS = [
        'Isi formulir di halaman <a href="/reseller">Reseller</a>, nanti admin'
            => 'Isi <a href="/reseller">formulir pendaftaran reseller</a>, nanti admin',
    ];

    public function up(): void
    {
        foreach (self::PAGES as $slug => $columns) {
            $page = DB::table('pages')->where('slug', $slug)->first(['id', ...array_keys($columns)]);
            if ($page) {
                foreach ($columns as $column => $swaps) {
                    $this->swap('pages', $page->id, $column, (string) $page->{$column}, $swaps);
                }
            }
        }

        foreach (DB::table('faqs')->get(['id', 'answer']) as $faq) {
            $this->swap('faqs', $faq->id, 'answer', (string) $faq->answer, self::FAQ_ANSWERS);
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
