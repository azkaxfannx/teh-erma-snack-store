<?php

namespace Tests\Feature;

use App\Enums\MaterialType;
use App\Models\Material;
use App\Models\Production;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\StockLot;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\MaterialService;
use App\Services\ProductionService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ProductionServiceTest extends TestCase
{
    use RefreshDatabase;

    private ProductionService $service;

    private MaterialService $materialService;

    private StockService $stockService;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(ProductionService::class);
        $this->materialService = app(MaterialService::class);
        $this->stockService = app(StockService::class);
    }

    public function test_production_service_draft_and_posting_with_hpp_and_stock(): void
    {
        $warehouse = $this->makeWarehouse();

        // Produk dengan shelf_life_days 30 hari
        $product = Product::query()->create([
            'sku' => 'TEST-SNACK-1',
            'name' => 'Keripik Tempe Super',
            'slug' => 'keripik-tempe-super',
            'price' => 15000,
            'shelf_life_days' => 30,
            'is_active' => true,
        ]);

        // Bahan A 1000 gram per batch @ Rp15
        $materialA = Material::query()->create([
            'name' => 'Bahan A',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 5000,
            'avg_cost' => 15,
            'is_active' => true,
        ]);

        // Plastik 1 pcs per kemasan @ Rp200
        $materialPlastik = Material::query()->create([
            'name' => 'Plastik Zip',
            'type' => MaterialType::Packaging,
            'unit' => 'pcs',
            'stock' => 500,
            'avg_cost' => 200,
            'is_active' => true,
        ]);

        // Resep yield 100 pcs per batch, tenaga Rp50.000 dan overhead Rp20.000 per batch
        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Tempe 100 pcs',
            'yield_qty' => 100,
            'labor_cost' => 50000,
            'overhead_cost' => 20000,
            'is_active' => true,
        ]);

        $recipe->items()->create([
            'material_id' => $materialA->id,
            'qty' => 1000,
            'basis' => 'batch',
        ]);

        $recipe->items()->create([
            'material_id' => $materialPlastik->id,
            'qty' => 1,
            'basis' => 'pcs',
        ]);

        // Test estimatedUnitCost di Recipe
        // (1000 * 15 + 1 * 200 * 100 + 50000 + 20000) / 100 = (15000 + 20000 + 50000 + 20000) / 100 = 105000 / 100 = 1050
        $this->assertEquals(1050, $recipe->estimatedUnitCost());

        // Draft 2 batch -> planned 200, item A 2000 gram, plastik 200 pcs
        $draft = $this->service->createDraft($recipe, 2, $warehouse->id, '2026-10-16');

        $this->assertSame('draft', $draft->status);
        $this->assertStringStartsWith('PRD-261016-', $draft->code);
        $this->assertSame(200, $draft->planned_qty);
        $this->assertSame(200, $draft->actual_qty);
        $this->assertEquals('2026-11-15', $draft->expires_at?->toDateString());
        $this->assertSame(100000, $draft->labor_cost);
        $this->assertSame(40000, $draft->overhead_cost);

        $items = $draft->items;
        $this->assertCount(2, $items);
        $itemA = $items->firstWhere('material_id', $materialA->id);
        $itemPlastik = $items->firstWhere('material_id', $materialPlastik->id);

        $this->assertEquals(2000, (float) $itemA->qty);
        $this->assertEquals(200, (float) $itemPlastik->qty);

        // post dengan hasil 190
        // material_cost = 2000*15 + 200*200 = 30.000 + 40.000 = 70.000
        // total = material + 100.000 + 40.000 = 210.000
        // unit_cost = total / 190 (dua desimal) = 210.000 / 190 = 1105.26
        $posted = $this->service->post($draft, 190);

        $this->assertSame('posted', $posted->status);
        $this->assertSame(190, $posted->actual_qty);
        $this->assertSame(70000, $posted->material_cost);
        $this->assertSame(210000, $posted->total_cost);
        $this->assertEquals(1105.26, (float) $posted->unit_cost);

        // stok produk naik 190 dengan satu lot berkode produksi dan expires_at sesuai masa simpan
        $stockLevel = StockLevel::query()->where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->first();
        $this->assertNotNull($stockLevel);
        $this->assertSame(190, $stockLevel->on_hand);

        $lot = StockLot::query()->where('production_id', $posted->id)->first();
        $this->assertNotNull($lot);
        $this->assertSame($posted->code, $lot->lot_code);
        $this->assertSame(190, $lot->qty_initial);
        $this->assertEquals('2026-11-15', $lot->expires_at?->toDateString());

        // stok bahan turun
        $materialA->refresh();
        $materialPlastik->refresh();
        $this->assertEquals(3000, (float) $materialA->stock);
        $this->assertEquals(300, (float) $materialPlastik->stock);

        // post kedua melempar exception tanpa mutasi tambahan
        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Produksi ini sudah diposting.');
        $this->service->post($posted, 190);
    }
}
