<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Nama penyedia pembayaran tidak disebut lagi di halaman info, halaman legal, dan FAQ (arahan pemilik 16 Okt 2026:
 * cukup disebut saat pembayaran, yaitu di halaman checkout dan halaman pesanan). Cara bayar ditulis lewat token
 * {cara_bayar} (Pengaturan Toko checkout.enabled_payments), sama seperti accordion produk dan llms.txt.
 *
 * Sama seperti 2026_10_17_000100: hanya potongan teks bawaan yang PERSIS sama yang diganti, jadi suntingan pemilik di
 * bagian lain tidak tersentuh, dan menjalankannya dua kali tidak mengubah apa pun. Hasilnya sama persis dengan
 * ContentSeeder (dibuktikan ContentVendorMigrationTest).
 */
return new class extends Migration
{
    /** @var array<string, array<string, array<string, string>>> slug halaman => kolom => [teks lama => teks baru] */
    private const PAGES = [
        'tentang-kami' => [
            'meta_description' => [
                'Pesan online, bayar lewat Midtrans, dikirim ke seluruh Indonesia.' => 'Pesan online tanpa akun, dikirim ke seluruh Indonesia.',
            ],
            'body' => [
                'isi alamat, lalu bayar lewat Midtrans. Harga, foto,' => 'isi alamat, lalu bayar lewat {cara_bayar}. Harga, foto,',
            ],
        ],
        'cara-pesan' => [
            'meta_description' => [
                'checkout tanpa akun, bayar lewat Midtrans, pantau status pesanan.' => 'checkout tanpa akun, bayar online, pantau status pesanan.',
            ],
            'body' => [
                '<li><strong>Bayar lewat Midtrans.</strong> Tekan <em>Bayar sekarang</em>, lalu pilih metode yang tersedia di halaman pembayaran Midtrans (contohnya QRIS, transfer virtual account bank, atau e-wallet). Batas waktu bayar tertulis di halaman pesanan.</li>'
                    => '<li><strong>Bayar online.</strong> Tekan <em>Buat pesanan dan bayar</em>, lalu pilih cara bayar di halaman pembayaran: {cara_bayar}. Batas waktu bayar tertulis di halaman pesanan.</li>',
            ],
        ],
        'kebijakan-pengembalian' => [
            'body' => [
                'dikembalikan lewat Midtrans ke metode pembayaran yang kamu pakai. Lama dana sampai mengikuti penerbitnya; menurut Midtrans contohnya'
                    => 'dikembalikan ke metode pembayaran yang kamu pakai. Lama dana sampai mengikuti penerbitnya, contohnya',
                'metode ini tidak punya fitur refund di Midtrans, jadi kami transfer' => 'metode ini tidak bisa di-refund otomatis, jadi kami transfer',
            ],
        ],
        'syarat-dan-ketentuan' => [
            'meta_description' => [
                'harga, pembayaran lewat Midtrans, pengiriman,' => 'harga, pembayaran, pengiriman,',
            ],
            'body' => [
                '<li>Pembayaran diproses oleh Midtrans. Metode yang tersedia tampil di halaman pembayaran. Data kartu atau rekening kamu dimasukkan langsung di halaman Midtrans dan tidak tersimpan di sistem kami.</li>'
                    => '<li>Pembayaran diproses oleh penyedia pembayaran (payment gateway). Cara bayar yang tersedia tampil di halaman pembayaran. Data kartu atau rekening kamu dimasukkan langsung di halaman pembayaran dan tidak tersimpan di sistem kami.</li>',
                'Pesanan dianggap lunas sesudah Midtrans mengonfirmasi pembayarannya.' => 'Pesanan dianggap lunas sesudah penyedia pembayaran mengonfirmasi pembayarannya.',
            ],
        ],
        'kebijakan-privasi' => [
            'body' => [
                'dan nomor referensi dari Midtrans. Nomor kartu, PIN, dan kata sandi bank tidak pernah kami terima atau simpan; semuanya dimasukkan langsung di halaman Midtrans.</li>'
                    => 'dan nomor referensi dari penyedia pembayaran. Nomor kartu, PIN, dan password bank tidak pernah kami terima atau simpan; semuanya dimasukkan langsung di halaman pembayaran.</li>',
                '<li><strong>Midtrans</strong>, untuk memproses pembayaran;</li>' => '<li><strong>penyedia pembayaran</strong> (payment gateway), untuk memproses pembayaran;</li>',
                'dan data pembayaran diproses oleh Midtrans.' => 'dan data kartu atau rekening diproses langsung oleh penyedia pembayaran, tidak lewat server kami.',
            ],
        ],
    ];

    /** @var array<string, string> */
    private const FAQ_ANSWERS = [
        '<p>Pembayaran diproses Midtrans. Metode yang tersedia tampil di halaman pembayaran, contohnya QRIS, transfer virtual account bank, dan e-wallet.</p>'
            => '<p>Bisa bayar lewat {cara_bayar}. Pilih caranya di halaman pembayaran sesudah checkout.</p>',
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
