<?php

namespace App\Support;

use App\Models\Product;
use App\Services\Pricing\OrderPricing;
use App\Services\Pricing\PriceQuote;
use App\Services\StockService;
use Illuminate\Support\Facades\Session;

/**
 * Keranjang tamu di session: hanya product_id => qty. Harga selalu dihitung ulang dari database lewat
 * OrderPricing, jadi keranjang tidak pernah menyimpan angka uang.
 *
 * Tampilan keranjang hidup di browser (store Alpine "keranjang", resources/js/keranjang.js): tambah dan ubah jumlah
 * langsung terlihat, lalu dikirim ke replace() lewat PUT /keranjang. payload() adalah keadaan awal store itu.
 */
final class Cart
{
    private const KEY = 'cart.v1';

    /** @return array<int,int> */
    public static function items(): array
    {
        $items = Session::get(self::KEY, []);

        return is_array($items) ? array_map('intval', $items) : [];
    }

    public static function add(int $productId, int $qty = 1): void
    {
        $items = self::items();
        $items[$productId] = min(self::maxQty(), ($items[$productId] ?? 0) + max(1, $qty));
        Session::put(self::KEY, $items);
    }

    public static function set(int $productId, int $qty): void
    {
        $items = self::items();
        if ($qty <= 0) {
            unset($items[$productId]);
        } else {
            $items[$productId] = min(self::maxQty(), $qty);
        }
        Session::put(self::KEY, $items);
    }

    public static function remove(int $productId): void
    {
        self::set($productId, 0);
    }

    public static function clear(): void
    {
        Session::forget(self::KEY);
    }

    public static function count(): int
    {
        return array_sum(self::items());
    }

    public static function quote(int $shippingCost = 0): PriceQuote
    {
        $quote = app(OrderPricing::class)->quote(self::items(), shippingCost: $shippingCost);

        // produk yang disembunyikan atau dihapus sesudah masuk keranjang ikut dibuang dari session
        $valid = [];
        foreach ($quote->lines as $line) {
            $valid[$line->product->id] = $line->qty;
        }
        if (count($valid) !== count(self::items())) {
            Session::put(self::KEY, $valid);
        }

        return $quote;
    }

    public static function maxQty(): int
    {
        return max(1, (int) Settings::get('checkout.max_qty_per_item', 200));
    }

    /** Batas jumlah satu produk di keranjang: batas per produk, dan stok kalau toko tidak menjual melebihi stok. */
    public static function limitFor(?int $available): int
    {
        if (Settings::get('stock.allow_negative', false)) {
            return self::maxQty();
        }

        return max(0, min(self::maxQty(), (int) $available));
    }

    /**
     * Data produk yang dibutuhkan store keranjang di browser untuk menampilkan baris tanpa bertanya ke server.
     *
     * @return array{id:int, nama:string, url:string, gambar:?string, harga:int, maks:int, ga:array<string, mixed>}
     */
    public static function itemData(Product $product, ?int $available = null): array
    {
        $available ??= app(StockService::class)->available($product->id);

        return [
            'id' => $product->id,
            'nama' => $product->name,
            'url' => route('products.show', $product),
            'gambar' => $product->image_url ? $product->thumbUrl() : null,
            'harga' => (int) $product->price,
            'maks' => self::limitFor($available),
            'ga' => Analytics::item($product),
        ];
    }

    /**
     * Keadaan keranjang untuk store di browser: baris berikut harga dari OrderPricing (sumber yang sama dengan checkout).
     *
     * @return array{items: list<array<string, mixed>>, jumlah: int}
     */
    public static function payload(): array
    {
        if (self::items() === []) {
            return ['items' => [], 'jumlah' => 0];
        }
        $quote = self::quote();
        $stock = app(StockService::class)->availableMap(array_map(fn ($line) => $line->product->id, $quote->lines));
        $items = [];
        foreach ($quote->lines as $line) {
            $items[] = [...self::itemData($line->product, $stock[$line->product->id] ?? 0), 'harga' => (int) $line->unitPrice, 'qty' => (int) $line->qty];
        }

        return ['items' => $items, 'jumlah' => array_sum(array_column($items, 'qty'))];
    }

    /**
     * Ganti seluruh isi keranjang dengan keadaan dari browser (id => qty, urutan dipertahankan). Produk yang tidak dijual
     * dibuang dan jumlah di atas stok dipotong; kalimatnya dikembalikan supaya browser bisa menjelaskannya.
     *
     * @param  array<int|string, mixed>  $wanted
     * @return list<string>
     */
    public static function replace(array $wanted): array
    {
        $ids = array_values(array_filter(array_map('intval', array_keys($wanted)), fn (int $id): bool => $id > 0));
        $products = Product::query()->visible()->whereIn('id', $ids)->get()->keyBy('id');
        $stock = app(StockService::class)->availableMap($ids);
        $items = [];
        $notices = [];
        foreach ($wanted as $id => $qty) {
            $id = (int) $id;
            $qty = (int) $qty;
            if ($id <= 0 || $qty <= 0) {
                continue;
            }
            $product = $products[$id] ?? null;
            if (! $product) {
                $notices[] = 'Ada produk yang sedang tidak dijual, jadi dikeluarkan dari keranjang.';

                continue;
            }
            $limit = self::limitFor($stock[$id] ?? 0);
            if ($limit <= 0) {
                $notices[] = "Stok {$product->name} sedang habis.";

                continue;
            }
            if ($qty > $limit) {
                $qty = $limit;
                $notices[] = "Stok {$product->name} tinggal {$limit}.";
            }
            $items[$id] = $qty;
        }
        Session::put(self::KEY, $items);

        return array_values(array_unique($notices));
    }
}
