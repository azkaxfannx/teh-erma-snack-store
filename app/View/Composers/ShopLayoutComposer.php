<?php

namespace App\View\Composers;

use App\Models\Category;
use App\Models\Page;
use App\Models\Product;
use App\Support\Cart;
use App\Support\Phone;
use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\View\View;

/** Data bersama untuk layout toko: menu, favorit di meganav, footer, kontak, jumlah keranjang. */
class ShopLayoutComposer
{
    /** Naikkan versinya tiap bentuk data berubah, supaya cache lama di server tidak dipakai dengan bentuk baru. */
    private const KUNCI = 'shop.layout.v3';

    public function compose(View $view): void
    {
        $shared = Cache::remember(self::KUNCI, now()->addMinutes(10), function (): array {
            $products = Product::query()->visible()->with('category:id,name')
                ->get(['id', 'category_id', 'name', 'slug', 'image', 'price', 'is_featured', 'sort_order']);
            $prices = $products->pluck('price')->unique();

            return [
                'navCategories' => Category::query()->active()->get(['id', 'name', 'slug'])->toArray(),
                // kategori untuk pill kartu favorit meganav (rujukan: pill di bawah gambar produk)
                'navFavorites' => $products->where('is_featured', true)->take(3)->map(fn (Product $p) => [
                    'name' => $p->name, 'slug' => $p->slug, 'image' => $p->thumbUrl(), 'price' => $p->price,
                    'category' => $p->category?->name,
                ])->values()->all(),
                'footerPages' => Page::query()->published()->get(['slug', 'title', 'footer_group'])->groupBy('footer_group')->toArray(),
                'minPrice' => $prices->isNotEmpty() ? (int) $prices->min() : null,
            ];
        });

        $wa = Settings::whatsapp();
        $view->with([
            'store' => [
                'name' => Settings::storeName(),
                'tagline' => (string) Settings::get('store.tagline'),
                'email' => (string) Settings::get('store.email'),
                'wa' => $wa,
                'waDisplay' => Phone::display($wa),
                'waLink' => Phone::waLink($wa, 'Halo '.Settings::storeName().', saya mau tanya soal camilan.'),
                'address' => Settings::fullAddress(),
                'hours' => Settings::get('store.opening_hours'),
                'social' => array_filter(Settings::group('social')),
            ],
            'announcement' => Settings::get('home.announcement')
                // pendek seperti bilah rujukan (2 baris di HP 390 px): kalimat + tautan "Belanja sekarang". Teks persis dari
                // owner 22 Okt 2026 ("Harga mulai dari 10.000-an", tidak semua camilan 10.000), angkanya harga termurah
                // yang tayang; dulu "Semua camilan Rp10.000 per bungkus."
                ?: ($shared['minPrice'] ? 'Harga mulai dari '.number_format($shared['minPrice'], 0, ',', '.').'-an' : 'Bayar QRIS, transfer bank, atau e-wallet.'),
            'navCategories' => $shared['navCategories'],
            'navFavorites' => $shared['navFavorites'],
            'footerPages' => $shared['footerPages'],
            'cartCount' => Cart::count(),
        ]);
    }

    public static function forget(): void
    {
        Cache::forget(self::KUNCI);
    }
}
