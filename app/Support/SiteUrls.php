<?php

namespace App\Support;

use App\Models\Category;
use App\Models\Faq;
use App\Models\Page;
use App\Models\Product;
use DateTimeInterface;

/**
 * Semua URL publik yang boleh diindeks, berikut lastmod dan gambarnya. SATU sumber untuk sitemap.xml, llms.txt,
 * IndexNow, dan test SEO, supaya keempatnya tidak pernah menyimpang. Halaman noindex (keranjang, checkout, cek
 * pesanan, status pesanan, kasir, panel) tidak pernah masuk, dan kategori tanpa produk aktif juga tidak.
 */
final class SiteUrls
{
    /** @return list<array{loc:string, lastmod:?string, images:list<string>, kind:string}> */
    public static function all(): array
    {
        $products = Product::query()->visible()->with('category')->get();
        $lastProduct = $products->max('updated_at');

        $urls = [
            self::row(route('home'), $lastProduct, [asset('img/desain/hero-desktop.webp')], 'home'),
            self::row(route('products.index'), $lastProduct, [], 'catalog'),
        ];

        foreach (Category::query()->active()->get() as $category) {
            $own = $products->where('category_id', $category->id);
            if ($own->isEmpty()) {
                continue;
            }
            $urls[] = self::row(route('categories.show', $category), max($own->max('updated_at'), $category->updated_at), [], 'category');
        }

        foreach ($products as $product) {
            $urls[] = self::row(route('products.show', $product), $product->updated_at, $product->imageUrls(), 'product');
        }

        $urls[] = self::row(route('reseller'), null, [], 'reseller');
        $urls[] = self::row(route('faq'), Faq::query()->published()->max('updated_at'), [], 'faq');
        $urls[] = self::row(route('contact'), null, [], 'contact');

        foreach (Page::query()->published()->get() as $page) {
            $urls[] = self::row($page->url(), $page->updated_at, [], 'page');
        }

        return $urls;
    }

    /** @return list<string> */
    public static function locs(): array
    {
        return array_column(self::all(), 'loc');
    }

    /** @param list<string> $images */
    private static function row(string $loc, DateTimeInterface|string|null $lastmod, array $images, string $kind): array
    {
        if (is_string($lastmod)) {
            $lastmod = \Illuminate\Support\Carbon::parse($lastmod);
        }

        return [
            'loc' => $loc,
            // offset zona waktu aplikasi (+07:00), bukan bentuk Z (skill seo-dan-kesiapan-agen bab 2)
            'lastmod' => $lastmod?->format(DateTimeInterface::ATOM),
            'images' => array_values($images),
            'kind' => $kind,
        ];
    }
}
