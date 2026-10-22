<?php

use Illuminate\Database\Migrations\Migration;
use Illuminate\Support\Facades\DB;

/**
 * Deskripsi produk sementara (owner 22 Okt 2026: "yang data produk asli, saat ini diisikan apa dulu ... setelah 3 mobile
 * app yang tadi jadi, baru dikostumisasi"). Deskripsi satu kalimat dari foto diperluas dengan saran penyajian, tetap
 * TANPA klaim komposisi, berat, halal, masa simpan, atau rasa yang belum dicicipi. Tujuannya juga halaman produk yang
 * tidak lagi nyaris kembar (Search Console: "Crawled - currently not indexed").
 *
 * Hanya deskripsi yang masih PERSIS sama dengan teks bawaan StoreSeeder yang diganti, jadi suntingan pemilik di panel
 * tidak tersentuh, dan menjalankannya ulang tidak mengubah apa pun. Teks baru sama dengan StoreSeeder::PRODUCTS.
 */
return new class extends Migration
{
    /** @var array<string, array{0: string, 1: string}> slug => [deskripsi bawaan lama, deskripsi baru] */
    public const DESKRIPSI = [
        'potato-stik' => [
            'Stik panjang warna krem dengan rongga di tengah. Teksturnya renyah, pas buat teman ngeteh atau ngemil santai.',
            'Stik panjang warna krem dengan rongga di tengah. Teksturnya renyah dan ringan, gampang dicomot satu per satu sambil nonton, kerja, atau ngobrol. Kantong zip-nya bisa ditutup lagi, jadi sisanya tetap aman buat besok.',
        ],
        'coco-crunch' => [
            'Keping cokelat tua berbentuk mangkuk kecil yang renyah. Praktis dimakan langsung dari kemasan.',
            'Keping cokelat tua berbentuk mangkuk kecil yang renyah. Bisa langsung dimakan dari kemasan, atau ditabur di atas susu dan yoghurt untuk sarapan cepat. Ukurannya kecil, pas jadi camilan di sela belajar.',
        ],
        'kerupuk-seblak-mix' => [
            'Campuran kerupuk warna-warni berbalut bumbu cabai, ala seblak kering. Buat yang suka camilan pedas.',
            'Campuran kerupuk warna-warni berbalut bumbu cabai, ala seblak kering. Bentuknya beragam dalam satu kantong, jadi tidak cepat bosan. Buat yang suka camilan pedas untuk teman nonton atau nongkrong.',
        ],
        'keripik-ubi-ungu' => [
            'Keripik tipis warna ungu tua dengan taburan wijen di permukaannya.',
            'Keripik tipis warna ungu tua dengan taburan wijen di permukaannya. Warnanya mencolok, cantik ditata di toples tamu atau piring camilan. Teman yang pas untuk teh atau kopi hangat.',
        ],
        'ketempling' => [
            'Keripik bulat warna kuning pucat dengan permukaan bergelombang yang renyah.',
            'Keripik bulat warna kuning pucat dengan permukaan bergelombang yang renyah. Bentuknya bundar dan kecil, gampang mengisi toples camilan di rumah atau di meja kantor.',
        ],
        'keripik-pangpang' => [
            'Keripik berbentuk bantal kecil warna oranye dengan pinggiran bergerigi.',
            'Keripik berbentuk bantal kecil warna oranye dengan pinggiran bergerigi. Bentuknya mengembang dan ringan, enak dicemil sendiri atau dibagi ramai-ramai saat kumpul keluarga.',
        ],
        'tahu-bulat' => [
            'Bola-bola warna krem yang mengembang, ringan dan renyah.',
            'Bola-bola warna krem yang mengembang, ringan dan renyah. Siap dimakan langsung dari kemasan, jadi praktis dibawa bepergian atau jadi bekal di perjalanan.',
        ],
        'keciput-wijen' => [
            'Bola kecil warna cokelat keemasan yang dibalut wijen.',
            'Bola kecil warna cokelat keemasan yang dibalut wijen. Keciput termasuk camilan klasik yang sering mengisi toples hari raya. Enak ditemani kopi atau teh.',
        ],
        'snack-kondang' => [
            'Snack berbentuk kerucut kecil warna kuning yang ringan dan renyah.',
            'Snack berbentuk kerucut kecil warna kuning yang ringan dan renyah. Pilihan tanpa bumbu balado untuk yang tidak suka pedas. Kerucutnya kecil, pas dimakan segenggam sekaligus.',
        ],
        'snack-kondang-balado' => [
            'Snack berbentuk kerucut kecil warna oranye dengan bumbu balado.',
            'Snack berbentuk kerucut kecil warna oranye dengan bumbu balado di seluruh permukaannya. Versi pedas dari Snack Kondang, buat yang suka camilan berbumbu. Cocok jadi teman nonton atau nongkrong.',
        ],
        'kerupuk-kulit' => [
            'Kerupuk kulit yang mengembang besar dan renyah.',
            'Kerupuk kulit yang mengembang besar dan renyah. Enak dimakan langsung sebagai camilan, atau jadi pelengkap makan nasi, soto, dan sayur berkuah. Tutup rapat kantong zip-nya supaya tetap renyah.',
        ],
        'basreng-ori' => [
            'Stik basreng warna krem keabuan dengan taburan bumbu halus, tanpa bumbu cabai.',
            'Stik basreng warna krem keabuan dengan taburan bumbu halus, tanpa bumbu cabai. Pilihan untuk yang tidak kuat pedas, termasuk anak-anak. Cocok jadi teman nonton atau bekal sekolah.',
        ],
        'basreng-pedas' => [
            'Stik basreng berbalut bumbu cabai warna oranye kemerahan. Buat yang suka camilan pedas.',
            'Stik basreng berbalut bumbu cabai warna oranye kemerahan. Buat penggemar camilan pedas yang suka ngemil sambil nonton atau kerja. Ingin versi tanpa cabai? Ada Basreng Ori.',
        ],
        'kuping-gajah' => [
            'Kue kuping gajah pipih dengan motif spiral warna cokelat gelap dan krem.',
            'Kue kuping gajah pipih dengan motif spiral warna cokelat gelap dan krem. Kue kering klasik yang cocok mengisi toples tamu, hantaran, atau menemani teh sore.',
        ],
        'keripik-stik-talas' => [
            'Keripik talas berbentuk stik tipis warna kuning keemasan.',
            'Keripik talas berbentuk stik tipis warna kuning keemasan. Potongannya ramping, gampang dimakan sambil beraktivitas. Cocok jadi variasi isi toples camilan di rumah.',
        ],
        'simping' => [
            'Keping simping bulat tipis warna putih krem dengan garis timbul di permukaannya.',
            'Keping simping bulat tipis warna putih krem dengan garis timbul di permukaannya. Ringan dan renyah, enak jadi teman ngeteh atau ngopi sore. Bentuknya lebar, cantik ditata di piring saji tamu.',
        ],
    ];

    public function up(): void
    {
        foreach (self::DESKRIPSI as $slug => [$lama, $baru]) {
            DB::table('products')->where('slug', $slug)->where('description', $lama)->update([
                'description' => $baru,
                'updated_at' => now(),
            ]);
        }
    }

    public function down(): void
    {
        // tidak dikembalikan otomatis: pemilik bisa saja sudah menyunting deskripsi sesudahnya
    }
};
