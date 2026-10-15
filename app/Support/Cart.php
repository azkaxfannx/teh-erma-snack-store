<?php

namespace App\Support;

use App\Services\Pricing\OrderPricing;
use App\Services\Pricing\PriceQuote;
use Illuminate\Support\Facades\Session;

/**
 * Keranjang tamu di session: hanya product_id => qty. Harga selalu dihitung ulang dari database lewat
 * OrderPricing, jadi keranjang tidak pernah menyimpan angka uang.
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
}
