<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Halaman Kebijakan Pengiriman memakai jadwal kirim dari owner (22 Okt 2026): "checkout di bawah jam 4 sore, itu
 * langsung dikirim hari itu juga". Paragraf bawaan lama ("dalam 1 sampai 2 hari kerja", Minggu dan libur nasional
 * diproses hari kerja berikutnya) diganti token {jadwal_kirim} (App\Support\ShippingSchedule), jadi halaman ini, halaman
 * produk, checkout, llms.txt, dan data terstruktur selalu sama dengan Pengaturan Toko.
 *
 * Hanya paragraf bawaan yang PERSIS sama yang diganti, jadi suntingan pemilik tidak tersentuh, dan menjalankannya dua
 * kali tidak mengubah apa pun (pola migration 2026_10_17_000100).
 */
return new class extends Migration
{
    public const OLD = '<p>Pesanan yang sudah dibayar dikemas dan diserahkan ke kurir dalam {waktu_proses}. Pesanan yang dibayar pada hari Minggu atau hari libur nasional diproses pada hari kerja berikutnya. Perkiraan lama perjalanan di halaman checkout berasal dari kurir dan bukan jaminan kami.</p>';

    public const NEW = '<p>{jadwal_kirim} Perkiraan lama perjalanan di halaman checkout berasal dari kurir dan bukan jaminan kami.</p>';

    public function up(): void
    {
        $page = DB::table('pages')->where('slug', 'pengiriman')->first(['id', 'body']);
        if (! $page) {
            return;
        }

        $body = (string) $page->body;
        if (str_contains($body, self::OLD) && ! str_contains($body, self::NEW)) {
            DB::table('pages')->where('id', $page->id)->update([
                'body' => str_replace(self::OLD, self::NEW, $body),
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // perubahan konten tidak dikembalikan otomatis: pemilik bisa saja sudah menyunting halaman sesudahnya
    }
};
