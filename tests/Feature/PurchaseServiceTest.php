<?php

namespace Tests\Feature;

use App\Enums\MaterialType;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Material;
use App\Models\Product;
use App\Models\Purchase;
use App\Models\StockLevel;
use App\Models\StockLot;
use App\Models\Supplier;
use App\Services\MaterialService;
use App\Services\PurchaseService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class PurchaseServiceTest extends TestCase
{
    use RefreshDatabase;

    private PurchaseService $service;

    private MaterialService $materialService;

    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(PurchaseService::class);
        $this->materialService = app(MaterialService::class);
        $this->stockService = app(StockService::class);
    }

    public function test_purchase_service_posting_with_other_cost_allocation_stock_and_cash(): void
    {
        $warehouse = $this->makeWarehouse();

        $supplier = Supplier::query()->create([
            'name' => 'Supplier Berkah',
            'type' => 'distributor',
            'is_active' => true,
        ]);

        $cashAccount = CashAccount::query()->create([
            'name' => 'Kas Toko Utama',
            'type' => 'cash',
            'opening_balance' => 10000000,
            'is_active' => true,
        ]);

        CashCategory::query()->firstOrCreate(
            ['name' => 'Belanja bahan', 'type' => 'expense'],
            ['is_system' => true],
        );

        // Dua item bahan:
        // A 2 karung factor 25.000 @ Rp300.000 (total line: 600.000)
        // B 10 kg factor 1.000 @ Rp20.000 (total line: 200.000)
        // Ongkos lain Rp10.000 -> Subtotal 800.000, Total 810.000
        // Alokasi ongkos: A dapat 10.000 * 600.000 / 800.000 = 7.500
        // Base qty A = 2 * 25.000 = 50.000 gram. Cost A = (600.000 + 7.500) / 50.000 = 607.500 / 50.000 = 12,15 / gram
        // B dapat 10.000 * 200.000 / 800.000 = 2.500
        // Base qty B = 10 * 1.000 = 10.000 gram. Cost B = (200.000 + 2.500) / 10.000 = 202.500 / 10.000 = 20,25 / gram
        $materialA = Material::query()->create([
            'name' => 'Tepung Terigu Karung',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 0,
            'avg_cost' => 0,
            'is_active' => true,
        ]);

        $materialB = Material::query()->create([
            'name' => 'Bumbu Tabur Balado',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 0,
            'avg_cost' => 0,
            'is_active' => true,
        ]);

        $purchase = Purchase::query()->create([
            'code' => 'BLJ-261016-01',
            'supplier_id' => $supplier->id,
            'purchased_at' => '2026-10-16',
            'subtotal' => 800000,
            'other_cost' => 10000,
            'total' => 810000,
            'payment_status' => 'paid',
            'paid_amount' => 810000,
            'status' => 'draft',
        ]);

        $purchase->items()->create([
            'material_id' => $materialA->id,
            'description' => 'Tepung 2 karung',
            'qty' => 2,
            'unit_name' => 'karung',
            'unit_factor' => 25000,
            'unit_price' => 300000,
            'line_total' => 600000,
        ]);

        $purchase->items()->create([
            'material_id' => $materialB->id,
            'description' => 'Bumbu 10 kg',
            'qty' => 10,
            'unit_name' => 'kg',
            'unit_factor' => 1000,
            'unit_price' => 20000,
            'line_total' => 200000,
        ]);

        // Post purchase
        $posted = $this->service->post($purchase, $cashAccount->id);

        $this->assertSame('posted', $posted->status);
        $this->assertSame(800000, $posted->subtotal);
        $this->assertSame(810000, $posted->total);
        $this->assertSame(810000, $posted->paid_amount);

        // Check material A
        $materialA->refresh();
        $this->assertEquals(50000, (float) $materialA->stock);
        $this->assertEquals(12.15, (float) $materialA->avg_cost);

        // Check material B
        $materialB->refresh();
        $this->assertEquals(10000, (float) $materialB->stock);
        $this->assertEquals(20.25, (float) $materialB->avg_cost);

        // Lunas dengan akun kas -> satu cash_transactions out sebesar total
        $cashTrx = CashTransaction::query()
            ->where('reference_type', Purchase::class)
            ->where('reference_id', $purchase->id)
            ->first();
        $this->assertNotNull($cashTrx);
        $this->assertSame('out', $cashTrx->type);
        $this->assertSame(810000, $cashTrx->amount);
        $this->assertSame($cashAccount->id, $cashTrx->cash_account_id);
        $this->assertStringContainsString('BLJ-261016-01', $cashTrx->description);
        $this->assertStringContainsString('Supplier Berkah', $cashTrx->description);

        // posting kedua -> exception
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Belanja ini sudah diposting.');
        $this->service->post($posted, $cashAccount->id);
    }

    public function test_purchase_product_item_and_unpaid_validation(): void
    {
        $warehouse = $this->makeWarehouse();

        $product = Product::query()->create([
            'sku' => 'PROD-BELI-1',
            'name' => 'Snack Kemas Ulang',
            'slug' => 'snack-kemas-ulang',
            'price' => 20000,
            'is_active' => true,
        ]);

        // Purchase produk jadi
        $purchase = Purchase::query()->create([
            'code' => 'BLJ-261016-02',
            'supplier_name' => 'Toko Sumber Jaya',
            'purchased_at' => '2026-10-16',
            'subtotal' => 100000,
            'other_cost' => 0,
            'total' => 100000,
            'payment_status' => 'paid',
            'status' => 'draft',
        ]);

        $purchase->items()->create([
            'product_id' => $product->id,
            'description' => 'Snack 10 pcs',
            'qty' => 10,
            'unit_name' => 'pcs',
            'unit_factor' => 1,
            'unit_price' => 10000,
            'line_total' => 100000,
            'expires_at' => '2026-12-31',
        ]);

        // Lunas TANPA akun kas -> exception
        try {
            $this->service->post($purchase, null);
            $this->fail('Harus melempar exception bila lunas tanpa akun kas');
        } catch (\InvalidArgumentException $e) {
            $this->assertStringContainsString('Akun kas wajib diisi', $e->getMessage());
        }

        // Post dengan akun kas
        $cashAccount = CashAccount::query()->create([
            'name' => 'Kas Toko Cadangan',
            'type' => 'cash',
            'opening_balance' => 1000000,
            'is_active' => true,
        ]);

        $posted = $this->service->post($purchase, $cashAccount->id);

        $this->assertSame('posted', $posted->status);

        // Item produk jadi menambah stok produk dengan lot expires_at
        $stockLevel = StockLevel::query()->where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->first();
        $this->assertNotNull($stockLevel);
        $this->assertSame(10, $stockLevel->on_hand);

        $lot = StockLot::query()->where('product_id', $product->id)->first();
        $this->assertNotNull($lot);
        $this->assertSame('BLJ-261016-02', $lot->lot_code);
        $this->assertEquals('2026-12-31', $lot->expires_at?->toDateString());
    }
}
