<?php

namespace Tests;

use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\TestCase as BaseTestCase;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Vite;

abstract class TestCase extends BaseTestCase
{
    protected function setUp(): void
    {
        parent::setUp();

        // test tidak boleh memanggil Midtrans atau RajaOngkir sungguhan (kuota RajaOngkir 100 hit per hari)
        Http::preventStrayRequests();
        Settings::flush();
        // asset selalu dari manifest build, walau Vite dev server sedang jalan (public/hot dari composer run dev):
        // tanpa ini header Link preload kosong dan nama file entry tidak bisa diperiksa (terjadi 16 Okt 2026)
        Vite::useHotFile(storage_path('framework/testing/tanpa-vite-dev.hot'));
        // penanda statis Livewire "sudah merender komponen" (SupportAutoInjectedAssets) bertahan antar-request di satu
        // proses test: sesudah /admin/login, beranda di test berikutnya ikut disisipi livewire.js (22 Okt 2026, urutan
        // SeoPagesTest lalu LayoutTokoTest). Di production mod_php state PHP direset tiap request, jadi hanya di test
        \Livewire\Livewire::flushState();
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
