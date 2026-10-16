<?php

namespace App\Support;

use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Services\Pricing\PriceQuote;
use App\Services\Pricing\QuoteLine;

/**
 * Payload event GA4 e-commerce (view_item, add_to_cart, begin_checkout, purchase). Isinya hanya data produk dan nilai
 * pesanan: TIDAK ada nama, nomor WhatsApp, email, atau alamat pembeli, sebab kebijakan Google Analytics melarang data
 * pribadi dikirim ke Analytics. Event baru terkirim kalau gtag terpasang (production, lihat Seo::gaId).
 */
final class Analytics
{
    /** @return array<string, string|int> */
    public static function item(Product $product, int $qty = 1, ?int $price = null): array
    {
        return array_filter([
            'item_id' => $product->sku,
            'item_name' => $product->name,
            'item_brand' => Settings::storeName(),
            'item_category' => $product->category?->name,
            'price' => $price ?? (int) $product->price,
            'quantity' => $qty,
        ], fn ($v): bool => $v !== null && $v !== '');
    }

    /** @return array{currency:string, value:int, items:list<array<string, string|int>>} */
    public static function cart(PriceQuote $quote): array
    {
        return [
            'currency' => 'IDR',
            'value' => $quote->subtotal - $quote->discount,
            'items' => array_map(fn (QuoteLine $line): array => self::item($line->product, $line->qty, $line->unitPrice), $quote->lines),
        ];
    }

    /** @return array<string, mixed> */
    public static function purchase(Order $order): array
    {
        $order->loadMissing('items.product.category');

        return [
            'transaction_id' => $order->code,
            'currency' => 'IDR',
            'value' => (int) $order->total,
            'shipping' => (int) $order->shipping_cost,
            'items' => $order->items->map(fn (OrderItem $i): array => array_filter([
                'item_id' => $i->sku,
                'item_name' => $i->name,
                'item_brand' => Settings::storeName(),
                'item_category' => $i->product?->category?->name,
                'price' => (int) $i->price,
                'quantity' => (int) $i->qty,
            ], fn ($v): bool => $v !== null && $v !== ''))->values()->all(),
        ];
    }
}
