<?php

namespace Tests\Feature;

use App\Enums\MaterialMovementType;
use App\Enums\MaterialType;
use App\Models\Material;
use App\Services\MaterialService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class MaterialServiceTest extends TestCase
{
    use RefreshDatabase;

    private MaterialService $service;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(MaterialService::class);
    }

    public function test_material_service_receive_weighted_average_and_consume(): void
    {
        // stok 0 menerima 1000 gram @ Rp10 lalu 1000 gram @ Rp20 -> stok 2000, avg 15
        $material = Material::query()->create([
            'name' => 'Tepung Terigu',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 0,
            'avg_cost' => 0,
            'min_stock' => 100,
            'is_active' => true,
        ]);

        $m1 = $this->service->receive($material, 1000, 10, MaterialMovementType::Purchase, null, 'Penerimaan awal');
        $material->refresh();
        $this->assertEquals(1000, (float) $material->stock);
        $this->assertEquals(10, (float) $material->avg_cost);
        $this->assertEquals(1000, (float) $m1->qty_change);
        $this->assertEquals(10, (float) $m1->unit_cost);

        $m2 = $this->service->receive($material, 1000, 20, MaterialMovementType::Purchase, null, 'Penerimaan kedua');
        $material->refresh();
        $this->assertEquals(2000, (float) $material->stock);
        $this->assertEquals(15, (float) $material->avg_cost);
        $this->assertEquals(15, (float) $m2->avg_cost_after);

        // consume 500 -> stok 1500, avg tetap 15, mutasi unit_cost 15
        $m3 = $this->service->consume($material, 500, null, 'Pakai adonan');
        $material->refresh();
        $this->assertEquals(1500, (float) $material->stock);
        $this->assertEquals(15, (float) $material->avg_cost);
        $this->assertEquals(-500, (float) $m3->qty_change);
        $this->assertEquals(15, (float) $m3->unit_cost);

        // consume melewati stok -> stok minus diizinkan
        $m4 = $this->service->consume($material, 2000, null, 'Pakai lebih');
        $material->refresh();
        $this->assertEquals(-500, (float) $material->stock);
        $this->assertEquals(15, (float) $material->avg_cost);
        $this->assertEquals(-2000, (float) $m4->qty_change);

        // stok minus lalu receive -> avg = harga baru
        $m5 = $this->service->receive($material, 1000, 25, MaterialMovementType::Purchase, null, 'Restock setelah minus');
        $material->refresh();
        $this->assertEquals(500, (float) $material->stock);
        $this->assertEquals(25, (float) $material->avg_cost);
        $this->assertEquals(25, (float) $m5->avg_cost_after);

        // adjust ke nilai sama -> null
        $adjNull = $this->service->adjust($material, 500, 'Hitung sama');
        $this->assertNull($adjNull);

        // adjust dengan selisih -> movement dibuat
        $adj = $this->service->adjust($material, 600, 'Opname fisik');
        $this->assertNotNull($adj);
        $material->refresh();
        $this->assertEquals(600, (float) $material->stock);
        $this->assertEquals(25, (float) $material->avg_cost);
        $this->assertEquals(100, (float) $adj->qty_change);
        $this->assertEquals(MaterialMovementType::Adjust, $adj->type);
    }
}
