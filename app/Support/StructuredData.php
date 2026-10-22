<?php

namespace App\Support;

use App\Models\Product;
use App\Models\ProductReview;
use Illuminate\Support\Carbon;
use Illuminate\Support\Collection;

/**
 * Data terstruktur schema.org (JSON-LD) toko. Daftar property dicocokkan ke tabel Required/Recommended di dokumentasi
 * resmi Google (structured-data/merchant-listing, organization, return-policy, shipping-policy, breadcrumb, faqpage;
 * dikupas 16 dan 22 Okt 2026). Semua nilai dari database dan Pengaturan Toko. Yang tidak diketahui TIDAK ditulis: GTIN,
 * koordinat, dan TARIF ongkir (dihitung RajaOngkir per tujuan dan berat, sedangkan Google cuma mendukung tujuan setingkat
 * negara untuk Indonesia). Kebijakan pengiriman ditulis global (ShippingService tanpa shippingRate, sah karena di level
 * Organization semua properti ShippingConditions "recommended"), Offer merujuknya lewat @id. Rating dan review hanya
 * dari ulasan asli pembeli yang sudah ditayangkan admin (sejak 22 Okt 2026); tanpa itu tidak ditulis.
 */
final class StructuredData
{
    public static function orgId(): string
    {
        return url('/').'#organisasi';
    }

    public static function siteId(): string
    {
        return url('/').'#website';
    }

    /** JSON untuk <script type="application/ld+json">: "<" di-escape supaya teks isian tidak bisa menutup tag script. */
    public static function encode(array $data): string
    {
        return json_encode(self::clean($data), JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE | JSON_HEX_TAG | JSON_THROW_ON_ERROR);
    }

    /** @param list<array<string, mixed>> $nodes */
    public static function graph(array $nodes): array
    {
        return ['@context' => 'https://schema.org', '@graph' => array_values(array_filter($nodes))];
    }

    /** Toko online (subtype Organization yang dianjurkan Google untuk e-commerce), dipasang di semua halaman. */
    public static function organization(): array
    {
        $phone = self::phone();
        $email = (string) Settings::get('store.email');

        return [
            '@type' => 'OnlineStore',
            '@id' => self::orgId(),
            'name' => Settings::storeName(),
            'legalName' => Settings::get('store.legal_name') ?: null,
            'url' => url('/'),
            'logo' => ['@type' => 'ImageObject', 'url' => asset('img/logo-512.png'), 'width' => 512, 'height' => 512],
            'image' => asset('img/og-default.jpg'),
            'description' => (string) Settings::get('store.description'),
            'email' => $email ?: null,
            'telephone' => $phone,
            'address' => self::address(),
            'areaServed' => ['@type' => 'Country', 'name' => 'Indonesia'],
            'contactPoint' => [[
                '@type' => 'ContactPoint',
                'contactType' => 'customer service',
                'telephone' => $phone,
                'email' => $email ?: null,
                'availableLanguage' => ['Indonesian'],
            ]],
            'sameAs' => self::sameAs() ?: null,
            'hasMerchantReturnPolicy' => self::returnPolicy(),
            'hasShippingService' => self::shippingService(),
        ];
    }

    public static function shippingServiceId(): string
    {
        return route('page.fixed', 'pengiriman').'#kebijakan-pengiriman';
    }

    /**
     * Kebijakan pengiriman global (Google shipping-policy, dikupas 22 Okt 2026): handlingTime dengan cutoffTime dan hari
     * kirim dari ShippingSchedule, tujuan seluruh Indonesia, lama perjalanan dari ETD RajaOngkir. Tanpa shippingRate:
     * ongkir dihitung per kota dan berat, dan Google tidak mendukung wilayah di bawah negara untuk Indonesia, jadi satu
     * angka tarif pasti menyesatkan sebagian pembeli.
     */
    public static function shippingService(): array
    {
        [$min, $max] = ShippingSchedule::transitDays();

        return [
            '@type' => 'ShippingService',
            '@id' => self::shippingServiceId(),
            'name' => 'Pengiriman ekspedisi',
            'description' => ShippingSchedule::policySentence().' Ongkos kirim dihitung otomatis saat checkout dari berat paket dan alamat tujuan.',
            'fulfillmentType' => 'https://schema.org/FulfillmentTypeDelivery',
            'handlingTime' => ShippingSchedule::handlingTimeLd(),
            'shippingConditions' => [[
                '@type' => 'ShippingConditions',
                'shippingDestination' => ['@type' => 'DefinedRegion', 'addressCountry' => 'ID'],
                'transitTime' => [
                    '@type' => 'ServicePeriod',
                    'duration' => ['@type' => 'QuantitativeValue', 'minValue' => $min, 'maxValue' => $max, 'unitCode' => 'DAY'],
                ],
            ]],
        ];
    }

    public static function website(): array
    {
        return [
            '@type' => 'WebSite',
            '@id' => self::siteId(),
            'url' => url('/'),
            'name' => Settings::storeName(),
            'inLanguage' => 'id-ID',
            'publisher' => ['@id' => self::orgId()],
        ];
    }

    /**
     * Kebijakan retur dari halaman Kebijakan Pengembalian: tukar atau dana kembali paling lambat N hari sejak barang
     * diterima untuk barang salah, rusak, cacat, kedaluwarsa, atau terlambat; ongkir balik ditanggung toko kecuali
     * kesalahan pembeli (salah pilih produk, salah alamat). Versi lengkap untuk Organization; Offer memakai subset-nya
     * (offerReturnPolicy).
     */
    public static function returnPolicy(): array
    {
        return [
            '@type' => 'MerchantReturnPolicy',
            'applicableCountry' => 'ID',
            'returnPolicyCountry' => 'ID',
            'returnPolicyCategory' => 'https://schema.org/MerchantReturnFiniteReturnWindow',
            'merchantReturnDays' => max(1, (int) Settings::get('returns.window_days', 2)),
            'returnMethod' => 'https://schema.org/ReturnByMail',
            // biaya retur BAWAAN: ongkir balik ditanggung toko (Search Console 22 Okt 2026: Missing field "returnFees")
            'returnFees' => 'https://schema.org/FreeReturn',
            'itemDefectReturnFees' => 'https://schema.org/FreeReturn',
            'customerRemorseReturnFees' => 'https://schema.org/ReturnFeesCustomerResponsibility',
            'refundType' => ['https://schema.org/FullRefund', 'https://schema.org/ExchangeRefund'],
            'merchantReturnLink' => route('page.fixed', 'kebijakan-pengembalian'),
        ];
    }

    /**
     * Return policy di dalam Offer: HANYA properti yang didukung Google di level Offer (tabel resmi merchant listing,
     * dibaca 22 Okt 2026: applicableCountry, returnPolicyCategory, merchantReturnDays, returnFees, returnMethod).
     * Properti lain (itemDefectReturnFees, refundType, merchantReturnLink, ...) hanya sah di level Organization.
     */
    public static function offerReturnPolicy(): array
    {
        return array_intersect_key(self::returnPolicy(), array_flip([
            '@type', 'applicableCountry', 'returnPolicyCategory', 'merchantReturnDays', 'returnFees', 'returnMethod',
        ]));
    }

    /**
     * @param  bool  $buyable  sama dengan yang dilihat pembeli: tombol tambah ke keranjang aktif atau tidak
     * @param  Collection<int, ProductReview>|null  $reviews  ulasan tayang yang TERLIHAT di halaman (syarat review snippet)
     * @param  array{rata: float, jumlah: int}|null  $summary  ringkasan semua ulasan tayang (Product::reviewSummary)
     */
    public static function product(Product $product, bool $buyable, ?Collection $reviews = null, ?array $summary = null): array
    {
        $url = route('products.show', $product);
        $offer = [
            '@type' => 'Offer',
            'url' => $url,
            'price' => (int) $product->price,
            'priceCurrency' => 'IDR',
            // tanggal mulai harga berlaku, beroffset WIB (bukan Z): Product::booted mengisinya tiap harga berubah
            'validFrom' => $product->price_valid_from?->copy()->timezone('Asia/Jakarta')->toIso8601String(),
            'priceValidUntil' => self::priceValidUntil(),
            'availability' => $buyable ? 'https://schema.org/InStock' : 'https://schema.org/OutOfStock',
            'itemCondition' => 'https://schema.org/NewCondition',
            'seller' => ['@type' => 'OnlineStore', '@id' => self::orgId(), 'name' => Settings::storeName()],
            'hasMerchantReturnPolicy' => self::offerReturnPolicy(),
            // rujukan ke kebijakan global: Google meminta HANYA hasShippingService berisi @id (merchant listing, 22 Okt 2026)
            'shippingDetails' => [
                '@type' => 'OfferShippingDetails',
                'hasShippingService' => ['@id' => self::shippingServiceId()],
            ],
        ];
        if ($product->compare_at_price && $product->compare_at_price > $product->price) {
            $offer['priceSpecification'] = [[
                '@type' => 'UnitPriceSpecification',
                'priceType' => 'https://schema.org/StrikethroughPrice',
                'price' => (int) $product->compare_at_price,
                'priceCurrency' => 'IDR',
            ]];
        }

        return [
            '@type' => 'Product',
            '@id' => $url.'#produk',
            'url' => $url,
            'name' => $product->name,
            'description' => Seo::plain($product->description) ?: ($product->tagline ?: null),
            'sku' => $product->sku,
            'image' => $product->imageUrls() ?: null,
            'brand' => ['@type' => 'Brand', 'name' => Settings::storeName()],
            'category' => $product->category?->name,
            'offers' => $offer,
            // hanya dari ulasan ASLI pembeli yang sudah ditayangkan; tanpa ulasan, dua properti ini tidak ditulis (Google: "Ratings
            // must be sourced directly from users", "Don't include fake ... reviews")
            'aggregateRating' => $summary ? [
                '@type' => 'AggregateRating',
                'ratingValue' => $summary['rata'],
                'ratingCount' => $summary['jumlah'],
                'bestRating' => 5,
                'worstRating' => 1,
            ] : null,
            'review' => $reviews && $reviews->isNotEmpty() ? $reviews->map(fn (ProductReview $r): array => [
                '@type' => 'Review',
                'author' => ['@type' => 'Person', 'name' => $r->author_name],
                'datePublished' => ($r->published_at ?? $r->created_at)->copy()->timezone('Asia/Jakarta')->toDateString(),
                'reviewRating' => ['@type' => 'Rating', 'ratingValue' => $r->rating, 'bestRating' => 5, 'worstRating' => 1],
                'reviewBody' => $r->body,
            ])->values()->all() : null,
        ];
    }

    /**
     * @param  list<array{0:string, 1:?string}>  $items  [label, url|null]; item terakhir tanpa url = halaman ini
     */
    public static function breadcrumb(array $items): array
    {
        $list = [[route('home'), 'Beranda'], ...array_map(fn (array $i): array => [$i[1] ?? url()->current(), $i[0]], $items)];

        return [
            '@context' => 'https://schema.org',
            '@type' => 'BreadcrumbList',
            'itemListElement' => array_map(fn (array $i, int $n): array => [
                '@type' => 'ListItem',
                'position' => $n + 1,
                'name' => $i[1],
                'item' => $i[0],
            ], $list, array_keys($list)),
        ];
    }

    /** @param  iterable<object{question:string, answer:string}>  $faqs  jawaban HTML; JSON-LD memakai teks UTUH yang sama */
    public static function faqPage(iterable $faqs): array
    {
        $entities = [];
        foreach ($faqs as $faq) {
            $entities[] = [
                '@type' => 'Question',
                'name' => $faq->question,
                'acceptedAnswer' => ['@type' => 'Answer', 'text' => Seo::plain($faq->answer)],
            ];
        }

        return ['@type' => 'FAQPage', '@id' => url()->current().'#faq', 'url' => url()->current(), 'mainEntity' => $entities];
    }

    /** @param  Collection<int, Product>  $products */
    public static function collectionPage(string $name, string $url, string $description, Collection $products): array
    {
        return [
            '@type' => 'CollectionPage',
            '@id' => $url.'#halaman',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'inLanguage' => 'id-ID',
            'isPartOf' => ['@id' => self::siteId()],
            'mainEntity' => [
                '@type' => 'ItemList',
                'numberOfItems' => $products->count(),
                'itemListElement' => $products->values()->map(fn (Product $p, int $i): array => [
                    '@type' => 'ListItem',
                    'position' => $i + 1,
                    'url' => route('products.show', $p),
                    'name' => $p->name,
                ])->all(),
            ],
        ];
    }

    /** Halaman informasi: AboutPage, ContactPage, atau WebPage biasa. */
    public static function webPage(string $type, string $name, string $url, ?string $description = null): array
    {
        return [
            '@type' => $type,
            '@id' => $url.'#halaman',
            'url' => $url,
            'name' => $name,
            'description' => $description,
            'inLanguage' => 'id-ID',
            'isPartOf' => ['@id' => self::siteId()],
            'about' => ['@id' => self::orgId()],
        ];
    }

    public static function address(): array
    {
        return [
            '@type' => 'PostalAddress',
            'streetAddress' => Settings::get('store.address') ?: null,
            'addressLocality' => Settings::get('store.city') ?: null,
            'addressRegion' => Settings::get('store.province') ?: null,
            'postalCode' => Settings::get('store.postal_code') ?: null,
            'addressCountry' => 'ID',
        ];
    }

    /** Nomor WhatsApp toko dalam format internasional (+62...), dipakai juga sebagai telepon kontak. */
    public static function phone(): ?string
    {
        $wa = Settings::whatsapp();

        return $wa !== '' ? '+'.ltrim($wa, '+') : null;
    }

    /** @return list<string> profil media sosial dan marketplace yang diisi pemilik di Pengaturan Toko */
    public static function sameAs(): array
    {
        return array_values(array_filter(Settings::group('social'), fn ($u): bool => is_string($u) && preg_match('#^https?://#', $u) === 1));
    }

    /**
     * Akhir bulan ke-3 dari sekarang: selalu di masa depan (Google menyembunyikan cuplikan kalau sudah lewat) dan stabil
     * sebulan penuh, jadi HTML tidak berubah tiap hari tanpa alasan.
     */
    public static function priceValidUntil(): string
    {
        return Carbon::now()->startOfMonth()->addMonthsNoOverflow(3)->endOfMonth()->toDateString();
    }

    /** Buang null dan larik kosong secara rekursif, supaya tidak ada property bernilai kosong yang terkirim. */
    public static function clean(array $data): array
    {
        $out = [];
        foreach ($data as $key => $value) {
            if (is_array($value)) {
                $value = self::clean($value);
                if ($value === []) {
                    continue;
                }
            }
            if ($value === null || $value === '') {
                continue;
            }
            $out[$key] = $value;
        }

        return array_is_list($data) ? array_values($out) : $out;
    }
}
