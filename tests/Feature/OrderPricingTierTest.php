<?php

namespace Tests\Feature;

use App\Enums\CustomerType;
use App\Models\PriceTier;
use App\Services\Pricing\OrderPricing;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Aturan harga reseller: aturan khusus produk menggantikan aturan "semua produk", termurah di antara yang berlaku. */
class OrderPricingTierTest extends TestCase
{
    use RefreshDatabase;

    public function test_aturan_khusus_produk_mengalahkan_aturan_semua_produk_walau_lebih_mahal(): void
    {
        $x = $this->makeProduct(0, ['price' => 10000]);
        $y = $this->makeProduct(0, ['price' => 10000]);
        PriceTier::query()->create(['product_id' => null, 'customer_type' => 'reseller', 'min_qty' => 1, 'discount_percent' => 10, 'is_active' => true]);
        PriceTier::query()->create(['product_id' => $x->id, 'customer_type' => 'reseller', 'min_qty' => 1, 'price' => 9500, 'is_active' => true]);

        $pricing = app(OrderPricing::class);
        $this->assertSame(9500, $pricing->unitPrice($x, 12, null, CustomerType::Reseller));
        $this->assertSame(9000, $pricing->unitPrice($y, 12, null, CustomerType::Reseller));
    }

    public function test_tingkat_jumlah_dipilih_termurah_yang_minimal_belinya_terpenuhi(): void
    {
        $x = $this->makeProduct(0, ['price' => 10000]);
        PriceTier::query()->create(['product_id' => $x->id, 'customer_type' => 'reseller', 'min_qty' => 10, 'price' => 9000, 'is_active' => true]);
        PriceTier::query()->create(['product_id' => $x->id, 'customer_type' => 'reseller', 'min_qty' => 50, 'price' => 8500, 'is_active' => true]);

        $pricing = app(OrderPricing::class);
        $this->assertSame(10000, $pricing->unitPrice($x, 5, null, CustomerType::Reseller));
        $this->assertSame(9000, $pricing->unitPrice($x, 10, null, CustomerType::Reseller));
        $this->assertSame(8500, $pricing->unitPrice($x, 60, null, CustomerType::Reseller));
        $this->assertSame(10000, $pricing->unitPrice($x, 60, null, CustomerType::Retail));
    }

    public function test_quote_banyak_produk_memakai_aturan_masing_masing(): void
    {
        $x = $this->makeProduct(0, ['price' => 10000]);
        $y = $this->makeProduct(0, ['price' => 10000]);
        PriceTier::query()->create(['product_id' => null, 'customer_type' => 'reseller', 'min_qty' => 1, 'discount_percent' => 20, 'is_active' => true]);
        PriceTier::query()->create(['product_id' => $x->id, 'customer_type' => 'reseller', 'min_qty' => 1, 'price' => 9500, 'is_active' => true]);

        $quote = app(OrderPricing::class)->quote([$x->id => 2, $y->id => 2], CustomerType::Reseller, 0, 0, onlyVisible: false);

        $this->assertSame(2 * 9500 + 2 * 8000, $quote->subtotal);
    }
}
