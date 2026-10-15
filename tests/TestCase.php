<?php

namespace Tests;

use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // test tidak boleh memanggil Midtrans atau RajaOngkir sungguhan (kuota RajaOngkir 100 hit per hari)
        Http::preventStrayRequests();
        Settings::flush();
    }

    protected function makeWarehouse(): Warehouse
    {
        return Warehouse::factory()->default()->create();
    }

    /** Produk dengan stok awal di lokasi bawaan. */
    protected function makeProduct(int $stock = 10, array $attributes = []): Product
    {
        $warehouse = Warehouse::query()->where('is_default', true)->first() ?? $this->makeWarehouse();
        $product = Product::factory()->create($attributes);
        if ($stock > 0) {
            app(StockService::class)->receive($product, $warehouse->id, $stock);
        }

        return $product;
    }
}
