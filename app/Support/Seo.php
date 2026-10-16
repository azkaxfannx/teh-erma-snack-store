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

    /** Judul pertama yang muat di batas; kalau tidak ada yang muat, kandidat terakhir dipotong di batas kata. */
    public static function pickTitle(string ...$candidates): string
    {
        $candidates = array_values(array_filter(array_map(fn (string $c): string => self::squish($c), $candidates)));
        foreach ($candidates as $c) {
            if (mb_strlen($c) <= self::TITLE_MAX) {
                return $c;
            }
        }

        return self::cutWords((string) end($candidates), self::TITLE_MAX);
    }

    /**
     * Rangkai kalimat berurutan selama muat. Kalimat yang tidak muat dilewati (kalimat berikutnya yang lebih pendek
     * masih boleh masuk); kalau kalimat pertama saja sudah tidak muat, ia dipotong di batas kata.
     *
     * @param  list<string|null>  $sentences
     */
    public static function sentences(array $sentences, int $max = self::DESC_MAX): string
    {
        $sentences = array_values(array_filter(array_map(fn ($s): string => self::squish((string) $s), $sentences)));
        $out = '';
        foreach ($sentences as $s) {
            $candidate = $out === '' ? $s : $out.' '.$s;
            if (mb_strlen($candidate) <= $max) {
                $out = $candidate;
            }
        }

        return $out !== '' ? $out : self::cutWords($sentences[0] ?? '', $max);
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

    /** Potong di batas kata tanpa tanda elipsis, lalu tutup dengan titik. */
    public static function cutWords(string $text, int $max): string
    {
        $text = self::squish($text);
        if (mb_strlen($text) <= $max) {
            return $text;
        }
        $cut = mb_substr($text, 0, $max);
        $space = mb_strrpos($cut, ' ');
        $cut = $space !== false && $space > $max * 0.5 ? mb_substr($cut, 0, $space) : mb_substr($text, 0, $max - 1);

        return rtrim($cut, " ,;:.-").'.';
    }

    /** "Rp10.000" kalau semua produk aktif satu harga, "mulai Rp8.000" kalau harganya beragam, null kalau tidak ada produk. */
    public static function pricePhrase(?Collection $products = null): ?string
    {
        $prices = ($products ?? Product::query()->visible()->get(['id', 'price']))->pluck('price')->filter()->unique();
        if ($prices->isEmpty()) {
            return null;
        }

        return $prices->count() === 1 ? Money::rupiah((int) $prices->first()) : 'mulai '.Money::rupiah((int) $prices->min());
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

    public static function homeDescription(): string
    {
        $price = self::pricePhrase();

        return self::sentences([
            (string) Settings::get('store.description'),
            'Keripik, kerupuk, dan aneka snack dari '.self::city().'.',
            $price ? "Semua camilan {$price} per bungkus." : null,
            'Pesan online tanpa akun, bayar '.self::paymentPhrase().'.',
            'Dikirim ke seluruh Indonesia.',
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
            return self::cutWords((string) $product->seo_description, self::DESC_MAX);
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
            $price ? "Semua {$price} per bungkus, dikirim ke seluruh Indonesia." : 'Dikirim ke seluruh Indonesia.',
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
            $price ? "Semua {$price} per bungkus." : null,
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
