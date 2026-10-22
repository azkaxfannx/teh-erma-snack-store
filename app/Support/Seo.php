<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Product;
use Illuminate\Support\Collection;

/**
 * Teks SEO yang dirakit dari FAKTA database dan Pengaturan Toko: judul halaman, meta description, ID Google
 * Analytics, dan kunci IndexNow. Aturan (skill seo-dan-kesiapan-agen): judul paling banyak 60 karakter dan dipendekkan
 * BERTAHAP (kandidat panjang dulu), deskripsi 50 sampai 160 karakter dirangkai per KALIMAT UTUH berprioritas, tidak
 * pernah dipotong di tengah angka, dan tidak ada fakta karangan (yang tidak ada di database tidak ditulis).
 */
final class Seo
{
    public const TITLE_MAX = 60;

    public const DESC_MAX = 160;

    /**
     * Batas LEBAR cuplikan hasil pencarian, diukur dengan Arial seperti Seobility: judul 20 px maksimal 580 px, deskripsi
     * 14 px maksimal 1000 px (dipakai 920 px, titik potong cuplikan Google desktop). Batas huruf saja tidak cukup:
     * deskripsi beranda 158 huruf lolos batas 160 tetapi lebarnya 1062 px (Seobility 22 Okt 2026: "1030 pixels").
     */
    public const TITLE_MAX_PX = 580;

    public const DESC_MAX_PX = 920;

    /** Lebar huruf Arial per 1000 unit em (metrik standar Arial, dibaca dari arial.ttf), untuk serpWidth(). */
    private const ARIAL = [
        ' ' => 278, '!' => 278, '"' => 355, '#' => 556, '$' => 556, '%' => 889, '&' => 667, "'" => 191, '(' => 333, ')' => 333,
        '*' => 389, '+' => 584, ',' => 278, '-' => 333, '.' => 278, '/' => 278, '0' => 556, '1' => 556, '2' => 556, '3' => 556,
        '4' => 556, '5' => 556, '6' => 556, '7' => 556, '8' => 556, '9' => 556, ':' => 278, ';' => 278, '<' => 584, '=' => 584,
        '>' => 584, '?' => 556, '@' => 1015, 'A' => 667, 'B' => 667, 'C' => 722, 'D' => 722, 'E' => 667, 'F' => 611, 'G' => 778,
        'H' => 722, 'I' => 278, 'J' => 500, 'K' => 667, 'L' => 556, 'M' => 833, 'N' => 722, 'O' => 778, 'P' => 667, 'Q' => 778,
        'R' => 722, 'S' => 667, 'T' => 611, 'U' => 722, 'V' => 667, 'W' => 944, 'X' => 667, 'Y' => 667, 'Z' => 611, '[' => 278,
        '\\' => 278, ']' => 278, '^' => 469, '_' => 556, '`' => 333, 'a' => 556, 'b' => 556, 'c' => 500, 'd' => 556, 'e' => 556,
        'f' => 278, 'g' => 556, 'h' => 556, 'i' => 222, 'j' => 222, 'k' => 500, 'l' => 222, 'm' => 833, 'n' => 556, 'o' => 556,
        'p' => 556, 'q' => 556, 'r' => 333, 's' => 500, 't' => 278, 'u' => 556, 'v' => 500, 'w' => 722, 'x' => 500, 'y' => 500,
        'z' => 500, '{' => 334, '|' => 260, '}' => 334, '~' => 584,
    ];

    /** Taksiran lebar teks dalam piksel di halaman hasil pencarian (Arial; huruf di luar tabel dihitung 556). */
    public static function serpWidth(string $text, int $size = 14): int
    {
        $units = 0;
        foreach (mb_str_split($text) as $char) {
            $units += self::ARIAL[$char] ?? 556;
        }

        return (int) round($units * $size / 1000);
    }

    private static function fits(string $text, int $maxChars, int $maxPx, int $size): bool
    {
        return mb_strlen($text) <= $maxChars && self::serpWidth($text, $size) <= $maxPx;
    }

    /** Judul pertama yang muat di batas huruf DAN piksel; kalau tidak ada yang muat, kandidat terakhir dipotong di batas kata. */
    public static function pickTitle(string ...$candidates): string
    {
        $candidates = array_values(array_filter(array_map(fn (string $c): string => self::squish($c), $candidates)));
        foreach ($candidates as $c) {
            if (self::fits($c, self::TITLE_MAX, self::TITLE_MAX_PX, 20)) {
                return $c;
            }
        }

        return self::cutWords((string) end($candidates), self::TITLE_MAX, self::TITLE_MAX_PX, 20);
    }

    /**
     * Rangkai kalimat berurutan selama muat. Kalimat yang tidak muat dilewati (kalimat berikutnya yang lebih pendek
     * masih boleh masuk); kalau kalimat pertama saja sudah tidak muat, ia dipotong di batas kata.
     *
     * @param  list<string|null>  $sentences
     */
    public static function sentences(array $sentences, int $max = self::DESC_MAX, int $maxPx = self::DESC_MAX_PX): string
    {
        $sentences = array_values(array_filter(array_map(fn ($s): string => self::squish((string) $s), $sentences)));
        $out = '';
        foreach ($sentences as $s) {
            $candidate = $out === '' ? $s : $out.' '.$s;
            if (self::fits($candidate, $max, $maxPx, 14)) {
                $out = $candidate;
            }
        }

        return $out !== '' ? $out : self::cutWords($sentences[0] ?? '', $max, $maxPx);
    }

    /** Teks polos dari HTML: tag dibuang, entity diurai, spasi dirapikan (untuk JSON-LD dan llms.txt). */
    public static function plain(?string $html): string
    {
        $text = strip_tags(preg_replace('/<(br|\/p|\/li|\/h[1-6])\s*\/?>/i', ' ', (string) $html));

        return self::squish(html_entity_decode($text, ENT_QUOTES | ENT_HTML5, 'UTF-8'));
    }

    public static function squish(string $text): string
    {
        return trim((string) preg_replace('/\s+/u', ' ', $text));
    }

    /**
     * Potong di batas kata tanpa tanda elipsis, lalu tutup dengan titik. Dengan $maxPx kata terakhir terus dibuang sampai
     * lebarnya (Arial $size px, titik penutup ikut dihitung) muat.
     */
    public static function cutWords(string $text, int $max, ?int $maxPx = null, int $size = 14): string
    {
        $text = self::squish($text);
        if (mb_strlen($text) <= $max && ($maxPx === null || self::serpWidth($text, $size) <= $maxPx)) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');
        $cut = rtrim($space !== false && $space > $max * 0.5 ? mb_substr($cut, 0, $space) : mb_substr($text, 0, $max - 1), " ,;:.-");
        while ($maxPx !== null && self::serpWidth($cut.'.', $size) > $maxPx && ($space = mb_strrpos($cut, ' ')) !== false) {
            $cut = rtrim(mb_substr($cut, 0, $space), " ,;:.-");
        }

        return $cut.'.';
    }

    /**
     * "mulai Rp10.000" (harga termurah produk yang tayang), null kalau tidak ada produk. Selalu "mulai", walau harga di
     * database sedang seragam: owner 22 Okt 2026, tidak semua camilan 10.000 ("Harga mulai dari 10.000-an"), jadi
     * klaim "Semua camilan Rp10.000" tidak ditulis lagi di judul, deskripsi, llms.txt, maupun halaman.
     */
    public static function pricePhrase(?Collection $products = null): ?string
    {
        $prices = ($products ?? Product::query()->visible()->get(['id', 'price']))->pluck('price')->filter();
        if ($prices->isEmpty()) {
            return null;
        }

        return 'mulai '.Money::rupiah((int) $prices->min());
    }

    /**
     * Cara bayar yang benar-benar aktif, dari Pengaturan Toko (checkout.enabled_payments). Kosong = semua metode
     * Midtrans, jadi ditulis tiga kelompok yang memang disediakan Snap.
     */
    public static function paymentPhrase(): string
    {
        $enabled = array_values(array_filter((array) Settings::get('checkout.enabled_payments', [])));
        if ($enabled === []) {
            return 'QRIS, transfer bank, atau e-wallet';
        }
        $groups = [];
        foreach ($enabled as $code) {
            $groups[] = match (true) {
                in_array($code, ['gopay', 'shopeepay', 'other_qris'], true) => 'QRIS',
                str_ends_with($code, '_va') || $code === 'echannel' => 'transfer bank',
                in_array($code, ['indomaret', 'alfamart'], true) => 'minimarket',
                $code === 'credit_card' => 'kartu kredit',
                default => 'paylater',
            };
            if (in_array($code, ['gopay', 'shopeepay'], true)) {
                $groups[] = 'e-wallet';
            }
        }
        $groups = array_values(array_unique($groups));
        $last = array_pop($groups);

        // "QRIS", "QRIS atau transfer bank", "QRIS, transfer bank, atau e-wallet"
        return match (count($groups)) {
            0 => $last,
            1 => $groups[0].' atau '.$last,
            default => implode(', ', $groups).', atau '.$last,
        };
    }

    public static function city(): string
    {
        return (string) Settings::get('store.city', 'Cilacap');
    }

    /** "Judul | Nama toko", kecuali judulnya sudah memuat nama toko ("Tentang Teh Erma Snack" tidak diberi ekor lagi). */
    public static function pageTitle(string $title): string
    {
        $store = Settings::storeName();

        return str_contains(mb_strtolower($title), mb_strtolower($store))
            ? self::pickTitle($title)
            : self::pickTitle("{$title} | {$store}", $title);
    }

    public static function homeTitle(): string
    {
        $store = Settings::storeName();
        $tagline = (string) Settings::get('store.tagline');
        $price = self::pricePhrase();

        return self::pickTitle(
            $price && $tagline ? "{$store} | {$tagline}, {$price}" : '',
            $tagline ? "{$store} | {$tagline}" : '',
            $store,
        );
    }

    /**
     * Deskripsi toko (Pengaturan Toko) kalau muat 920 px; kalau tidak, kalimat pendek berisi merek, kota, jenis camilan,
     * harga mulai, dan cara pesan (856 px untuk data 22 Okt 2026).
     */
    public static function homeDescription(): string
    {
        $price = self::pricePhrase();

        return self::sentences([
            (string) Settings::get('store.description'),
            Settings::storeName().', toko camilan di '.self::city().': keripik, kerupuk, dan aneka snack'.($price ? " {$price}" : '').'.',
            'Pesan online, kirim ke seluruh Indonesia.',
            'Bayar '.self::paymentPhrase().'.',
        ]);
    }

    public static function productTitle(Product $product): string
    {
        $store = Settings::storeName();
        if (filled($product->seo_title)) {
            return self::pickTitle("{$product->seo_title} | {$store}", (string) $product->seo_title);
        }
        $price = Money::rupiah((int) $product->price);

        return self::pickTitle(
            "{$product->name} {$price} | {$store} ".self::city(),
            "{$product->name} {$price} | {$store}",
            "{$product->name} | {$store}",
            $product->name,
        );
    }

    public static function productDescription(Product $product): string
    {
        if (filled($product->seo_description)) {
            return self::cutWords((string) $product->seo_description, self::DESC_MAX, self::DESC_MAX_PX);
        }
        $price = Money::rupiah((int) $product->price);

        return self::sentences([
            $product->tagline ? rtrim((string) $product->tagline, '.').'.' : null,
            "{$product->name} {$price} per bungkus, camilan dari ".self::city().'.',
            'Bayar '.self::paymentPhrase().', dikirim ke seluruh Indonesia.',
            self::plain($product->description),
        ]);
    }

    /** @param  Collection<int, Product>  $products  produk aktif di kategori itu */
    public static function categoryTitle(Category $category, Collection $products): string
    {
        $store = Settings::storeName();
        $price = self::pricePhrase($products);
        $city = self::city();

        return self::pickTitle(
            $price ? "{$category->name} {$city} {$price} | {$store}" : '',
            "{$category->name} {$city} | {$store}",
            "{$category->name} | {$store}",
        );
    }

    /** @param  Collection<int, Product>  $products */
    public static function categoryDescription(Category $category, Collection $products): string
    {
        $own = self::plain($category->description);
        $price = self::pricePhrase($products);

        return self::sentences([
            mb_strlen($own) >= 60 ? $own : null,
            $products->isNotEmpty() ? self::listSentence($category->name.' dari '.self::city().': ', $products->pluck('name')->all()) : null,
            $price ? "Harga {$price} per bungkus, dikirim ke seluruh Indonesia." : 'Dikirim ke seluruh Indonesia.',
            'Bayar '.self::paymentPhrase().'.',
        ]);
    }

    /** @param  Collection<int, Product>  $products */
    public static function catalogTitle(Collection $products): string
    {
        $store = Settings::storeName();
        $price = self::pricePhrase($products);
        $city = self::city();

        return self::pickTitle(
            $price ? "Semua camilan {$city} {$price} | {$store}" : '',
            "Semua camilan {$city} | {$store}",
            "Semua camilan | {$store}",
        );
    }

    /** @param  Collection<int, Product>  $products */
    public static function catalogDescription(Collection $products): string
    {
        $price = self::pricePhrase($products);

        return self::sentences([
            self::listSentence($products->count().' camilan dari '.self::city().': ', $products->pluck('name')->all()),
            $price ? "Harga {$price} per bungkus." : null,
            'Pesan online, bayar '.self::paymentPhrase().', dikirim ke seluruh Indonesia.',
        ]);
    }

    /** "Awalan: A, B, C, dan lainnya." dengan daftar dipendekkan supaya kalimatnya muat sekitar 110 karakter. */
    public static function listSentence(string $prefix, array $names, int $max = 110): string
    {
        $names = array_values(array_filter($names));
        if ($names === []) {
            return '';
        }
        for ($n = count($names); $n >= 1; $n--) {
            $shown = array_slice($names, 0, $n);
            $rest = count($names) - $n;
            $text = $prefix.($rest > 0
                ? implode(', ', $shown).', dan lainnya.'
                : (count($shown) > 1 ? implode(', ', array_slice($shown, 0, -1)).', dan '.end($shown).'.' : $shown[0].'.'));
            if (mb_strlen($text) <= $max || $n === 1) {
                return $text;
            }
        }

        return '';
    }

    /** Measurement ID GA4 dari Pengaturan Toko, hanya di production dan hanya kalau formatnya sah. */
    public static function gaId(): ?string
    {
        $id = strtoupper(trim((string) Settings::get('seo.ga4_id')));

        return app()->environment('production') && preg_match('/^G-[A-Z0-9]{4,20}$/', $id) ? $id : null;
    }

    /**
     * Kunci IndexNow: 32 karakter heksadesimal, diturunkan dari APP_KEY supaya tidak butuh konfigurasi tambahan.
     * Kunci ini memang publik (disajikan di /<kunci>.txt), APP_KEY-nya tidak bisa dibalik dari hash.
     */
    public static function indexNowKey(): string
    {
        return substr(hash('sha256', 'indexnow|'.config('app.key')), 0, 32);
    }
}
