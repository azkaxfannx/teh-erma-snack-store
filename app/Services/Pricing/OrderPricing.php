<?php

namespace App\Services\Pricing;

use App\Enums\CustomerType;
use App\Models\PriceTier;
use App\Models\Product;
use App\Support\Settings;
use Illuminate\Support\Collection;

/**
 * Satu-satunya fungsi yang menghitung harga dan total pesanan, dipakai keranjang, checkout, Midtrans, kasir,
 * dan nota. Harga selalu dibaca dari database, tidak pernah dari angka yang dikirim browser.
 */
class OrderPricing
{
    /**
     * @param  array<int|string,int>  $quantities  product_id => qty (qty <= 0 diabaikan)
     * @param  bool  $onlyVisible  true untuk toko online: produk yang disembunyikan tidak bisa dibeli
     */
    public function quote(
        array $quantities,
        CustomerType $customerType = CustomerType::Retail,
        int $shippingCost = 0,
        int $discount = 0,
        bool $onlyVisible = true,
    ): PriceQuote {
        $quantities = array_filter(
            array_map('intval', $quantities),
            fn (int $qty): bool => $qty > 0,
        );

        $products = Product::query()
            ->whereIn('id', array_keys($quantities))
            ->when($onlyVisible, fn ($q) => $q->where('is_active', true))
            ->get()
            ->keyBy('id');

        $tiers = $this->tiersFor($customerType, $products->keys()->all());

        $lines = [];
        $subtotal = 0;
        $weight = 0;
        $count = 0;
        foreach ($quantities as $productId => $qty) {
            /** @var Product|null $product */
            $product = $products->get((int) $productId);
            if (! $product) {
                continue;
            }

            $unit = $this->unitPrice($product, $qty, $tiers);
            $lineTotal = $unit * $qty;
            $lineWeight = $product->chargeableWeightGram() * $qty;

            $lines[] = new QuoteLine($product, $qty, $unit, $lineTotal, $lineWeight);
            $subtotal += $lineTotal;
            $weight += $lineWeight;
            $count += $qty;
        }

        if ($weight > 0) {
            $weight += (int) Settings::get('shipping.packaging_weight_gram', 0);
        }

        $discount = max(0, min($discount, $subtotal));
        $shippingCost = max(0, $shippingCost);

        return new PriceQuote(
            lines: $lines,
            subtotal: $subtotal,
            discount: $discount,
            shippingCost: $shippingCost,
            total: $subtotal - $discount + $shippingCost,
            weightGram: $weight,
            itemCount: $count,
        );
    }

    /** Harga per pcs: tier reseller atau agen terbaik yang memenuhi jumlah minimal, kalau tidak ada pakai harga ecer. */
    public function unitPrice(Product $product, int $qty, ?Collection $tiers = null, CustomerType $customerType = CustomerType::Retail): int
    {
        $tiers ??= $this->tiersFor($customerType, [$product->id]);

        $best = (int) $product->price;
        foreach ($tiers as $tier) {
            /** @var PriceTier $tier */
            if ($tier->product_id !== null && $tier->product_id !== $product->id) {
                continue;
            }
            if ($qty < $tier->min_qty) {
                continue;
            }
            $best = min($best, $tier->priceFor($product));
        }

        return max(0, $best);
    }

    /** @param list<int> $productIds */
    private function tiersFor(CustomerType $customerType, array $productIds): Collection
    {
        if ($customerType === CustomerType::Retail || $productIds === []) {
            return collect();
        }

        return PriceTier::query()
            ->where('is_active', true)
            ->where('customer_type', $customerType->value)
            ->where(fn ($q) => $q->whereNull('product_id')->orWhereIn('product_id', $productIds))
            ->get();
    }
}
