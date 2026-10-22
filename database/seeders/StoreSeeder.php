<?php

namespace Database\Seeders;

use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\Category;
use App\Models\Product;
use App\Models\Warehouse;
use App\Support\Settings;
use Illuminate\Database\Seeder;
use Illuminate\Support\Facades\Storage;

/**
 * Data awal toko. Idempoten dan TIDAK menimpa data yang sudah diubah pemilik: semua memakai firstOrCreate,
 * jadi aman dijalankan ulang di production.
 */
class StoreSeeder extends Seeder
{
    /**
     * 16 produk dari foto katalog: 11 pertama (nama dari owner, 15 Okt 2026) dan 5 terakhir dari foto yang dinamai owner
     * 22 Okt 2026. Harga dari owner 22 Okt 2026: semua Rp10.000, kecuali Keciput Wijen Rp20.000, Potato Stik dan Coco
     * Crunch Rp5.000 ('price' hanya ditulis kalau bukan 10.000). Deskripsi menyebut yang TERLIHAT di foto plus saran
     * penyajian (owner 22 Okt 2026: "saat ini diisikan apa dulu", dikustomisasi sesudah app jadi; teks sama dengan
     * migration 2026_10_22_000200); komposisi, berat bersih, halal, dan masa simpan diisi pemilik lewat panel.
     *
     * @var list<array{sku:string, slug:string, name:string, category:string, tagline:string, description:string, price?:int}>
     */
    private const PRODUCTS = [
        ['sku' => 'TES-P01', 'slug' => 'potato-stik', 'name' => 'Potato Stik', 'category' => 'aneka-snack', 'price' => 5000,
            'tagline' => 'Stik panjang renyah warna krem',
            'description' => 'Stik panjang warna krem dengan rongga di tengah. Teksturnya renyah dan ringan, gampang dicomot satu per satu sambil nonton, kerja, atau ngobrol. Kantong zip-nya bisa ditutup lagi, jadi sisanya tetap aman buat besok.'],
        ['sku' => 'TES-P02', 'slug' => 'coco-crunch', 'name' => 'Coco Crunch', 'category' => 'aneka-snack', 'price' => 5000,
            'tagline' => 'Keping cokelat bentuk mangkuk kecil',
            'description' => 'Keping cokelat tua berbentuk mangkuk kecil yang renyah. Bisa langsung dimakan dari kemasan, atau ditabur di atas susu dan yoghurt untuk sarapan cepat. Ukurannya kecil, pas jadi camilan di sela belajar.'],
        ['sku' => 'TES-P03', 'slug' => 'kerupuk-seblak-mix', 'name' => 'Kerupuk Seblak Mix', 'category' => 'kerupuk',
            'tagline' => 'Kerupuk warna-warni berbumbu cabai',
            'description' => 'Campuran kerupuk warna-warni berbalut bumbu cabai, ala seblak kering. Bentuknya beragam dalam satu kantong, jadi tidak cepat bosan. Buat yang suka camilan pedas untuk teman nonton atau nongkrong.'],
        ['sku' => 'TES-P04', 'slug' => 'keripik-ubi-ungu', 'name' => 'Keripik Ubi Ungu', 'category' => 'keripik',
            'tagline' => 'Keripik tipis ungu bertabur wijen',
            'description' => 'Keripik tipis warna ungu tua dengan taburan wijen di permukaannya. Warnanya mencolok, cantik ditata di toples tamu atau piring camilan. Teman yang pas untuk teh atau kopi hangat.'],
        ['sku' => 'TES-P05', 'slug' => 'ketempling', 'name' => 'Ketempling', 'category' => 'keripik',
            'tagline' => 'Keripik bulat bergelombang',
            'description' => 'Keripik bulat warna kuning pucat dengan permukaan bergelombang yang renyah. Bentuknya bundar dan kecil, gampang mengisi toples camilan di rumah atau di meja kantor.'],
        ['sku' => 'TES-P06', 'slug' => 'keripik-pangpang', 'name' => 'Keripik Pangpang', 'category' => 'keripik',
            'tagline' => 'Bantal kecil oranye bergerigi',
            'description' => 'Keripik berbentuk bantal kecil warna oranye dengan pinggiran bergerigi. Bentuknya mengembang dan ringan, enak dicemil sendiri atau dibagi ramai-ramai saat kumpul keluarga.'],
        ['sku' => 'TES-P07', 'slug' => 'tahu-bulat', 'name' => 'Tahu Bulat', 'category' => 'aneka-snack',
            'tagline' => 'Bola-bola krem yang mengembang',
            'description' => 'Bola-bola warna krem yang mengembang, ringan dan renyah. Siap dimakan langsung dari kemasan, jadi praktis dibawa bepergian atau jadi bekal di perjalanan.'],
        ['sku' => 'TES-P08', 'slug' => 'keciput-wijen', 'name' => 'Keciput Wijen', 'category' => 'aneka-snack', 'price' => 20000,
            'tagline' => 'Bola kecil berbalut wijen',
            'description' => 'Bola kecil warna cokelat keemasan yang dibalut wijen. Keciput termasuk camilan klasik yang sering mengisi toples hari raya. Enak ditemani kopi atau teh.'],
        ['sku' => 'TES-P09A', 'slug' => 'snack-kondang', 'name' => 'Snack Kondang', 'category' => 'aneka-snack',
            'tagline' => 'Snack kerucut warna kuning',
            'description' => 'Snack berbentuk kerucut kecil warna kuning yang ringan dan renyah. Pilihan tanpa bumbu balado untuk yang tidak suka pedas. Kerucutnya kecil, pas dimakan segenggam sekaligus.'],
        ['sku' => 'TES-P09B', 'slug' => 'snack-kondang-balado', 'name' => 'Snack Kondang Balado', 'category' => 'aneka-snack',
            'tagline' => 'Snack kerucut bumbu balado',
            'description' => 'Snack berbentuk kerucut kecil warna oranye dengan bumbu balado di seluruh permukaannya. Versi pedas dari Snack Kondang, buat yang suka camilan berbumbu. Cocok jadi teman nonton atau nongkrong.'],
        ['sku' => 'TES-P10', 'slug' => 'kerupuk-kulit', 'name' => 'Kerupuk Kulit', 'category' => 'kerupuk',
            'tagline' => 'Kerupuk kulit yang mengembang besar',
            'description' => 'Kerupuk kulit yang mengembang besar dan renyah. Enak dimakan langsung sebagai camilan, atau jadi pelengkap makan nasi, soto, dan sayur berkuah. Tutup rapat kantong zip-nya supaya tetap renyah.'],
        ['sku' => 'TES-P11', 'slug' => 'basreng-ori', 'name' => 'Basreng Ori', 'category' => 'aneka-snack',
            'tagline' => 'Stik basreng tanpa bumbu cabai',
            'description' => 'Stik basreng warna krem keabuan dengan taburan bumbu halus, tanpa bumbu cabai. Pilihan untuk yang tidak kuat pedas, termasuk anak-anak. Cocok jadi teman nonton atau bekal sekolah.'],
        ['sku' => 'TES-P12', 'slug' => 'basreng-pedas', 'name' => 'Basreng Pedas', 'category' => 'aneka-snack',
            'tagline' => 'Stik basreng berbalut bumbu cabai',
            'description' => 'Stik basreng berbalut bumbu cabai warna oranye kemerahan. Buat penggemar camilan pedas yang suka ngemil sambil nonton atau kerja. Ingin versi tanpa cabai? Ada Basreng Ori.'],
        ['sku' => 'TES-P13', 'slug' => 'kuping-gajah', 'name' => 'Kuping Gajah', 'category' => 'aneka-snack',
            'tagline' => 'Kue kering motif spiral',
            'description' => 'Kue kuping gajah pipih dengan motif spiral warna cokelat gelap dan krem. Kue kering klasik yang cocok mengisi toples tamu, hantaran, atau menemani teh sore.'],
        ['sku' => 'TES-P14', 'slug' => 'keripik-stik-talas', 'name' => 'Keripik Stik Talas', 'category' => 'keripik',
            'tagline' => 'Stik talas tipis kuning keemasan',
            'description' => 'Keripik talas berbentuk stik tipis warna kuning keemasan. Potongannya ramping, gampang dimakan sambil beraktivitas. Cocok jadi variasi isi toples camilan di rumah.'],
        ['sku' => 'TES-P15', 'slug' => 'simping', 'name' => 'Simping', 'category' => 'kerupuk',
            'tagline' => 'Keping bulat tipis bergaris',
            'description' => 'Keping simping bulat tipis warna putih krem dengan garis timbul di permukaannya. Ringan dan renyah, enak jadi teman ngeteh atau ngopi sore. Bentuknya lebar, cantik ditata di piring saji tamu.'],
    ];

    private const CATEGORIES = [
        ['slug' => 'keripik', 'name' => 'Keripik', 'sort_order' => 1],
        ['slug' => 'kerupuk', 'name' => 'Kerupuk', 'sort_order' => 2],
        ['slug' => 'aneka-snack', 'name' => 'Aneka snack', 'sort_order' => 3],
    ];

    public function run(): void
    {
        $warehouse = Warehouse::query()->firstOrCreate(
            ['code' => 'TOKO'],
            ['name' => 'Toko Cilacap', 'address' => 'Jl. Yos Sudarso, Cilacap', 'is_default' => true, 'is_active' => true],
        );

        $categories = [];
        foreach (self::CATEGORIES as $c) {
            $categories[$c['slug']] = Category::query()->firstOrCreate(
                ['slug' => $c['slug']],
                ['name' => $c['name'], 'sort_order' => $c['sort_order'], 'is_active' => true],
            );
        }

        foreach (self::PRODUCTS as $i => $p) {
            $image = $this->installImage($p['slug']);
            Product::withTrashed()->firstOrCreate(
                ['sku' => $p['sku']],
                [
                    'category_id' => $categories[$p['category']]->id,
                    'name' => $p['name'],
                    'slug' => $p['slug'],
                    'tagline' => $p['tagline'],
                    'description' => $p['description'],
                    'price' => $p['price'] ?? 10000,
                    'weight_gram' => 250,
                    'image' => $image,
                    'is_active' => true,
                    'is_featured' => $i < 4,
                    'sort_order' => $i + 1,
                    'min_stock' => 5,
                ],
            );
        }

        // stok awal belum diketahui: toko boleh menjual walau stok 0 sampai pemilik mengisi stock opname pertama
        if (! \App\Models\Setting::query()->where('key', 'stock.allow_negative')->exists()) {
            Settings::set('stock.allow_negative', true);
        }

        foreach ([['Kas toko', 'cash'], ['Rekening bank', 'bank'], ['Saldo Midtrans', 'midtrans']] as [$name, $type]) {
            CashAccount::query()->firstOrCreate(['name' => $name], ['type' => $type, 'opening_balance' => 0, 'is_active' => true]);
        }

        $categoriesCash = [
            ['Penjualan', 'income', true], ['Pendapatan lain', 'income', false],
            ['Belanja bahan', 'expense', true], ['Kemasan', 'expense', false], ['Ongkos kirim', 'expense', false],
            ['Gaji dan upah', 'expense', false], ['Listrik, air, gas', 'expense', false], ['Biaya pembayaran', 'expense', true],
            ['Pemasaran', 'expense', false], ['Pajak', 'expense', false], ['Lain-lain', 'expense', false],
        ];
        foreach ($categoriesCash as [$name, $type, $system]) {
            CashCategory::query()->firstOrCreate(['name' => $name, 'type' => $type], ['is_system' => $system]);
        }
    }

    /** Salin foto WebP dari repo ke disk public kalau belum ada. Kembali path relatif di disk public. */
    private function installImage(string $slug): ?string
    {
        $source = database_path("seeders/assets/produk/{$slug}.webp");
        if (! is_file($source)) {
            return null;
        }

        $target = "produk/{$slug}.webp";
        $disk = Storage::disk('public');
        if (! $disk->exists($target)) {
            $disk->put($target, (string) file_get_contents($source));
        }

        $small = database_path("seeders/assets/produk/{$slug}-600.webp");
        if (is_file($small) && ! $disk->exists("produk/{$slug}-600.webp")) {
            $disk->put("produk/{$slug}-600.webp", (string) file_get_contents($small));
        }

        return $target;
    }
}
