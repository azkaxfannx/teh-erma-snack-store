<?php

namespace Tests\Feature\Admin;

use App\Enums\MaterialType;
use App\Filament\Resources\Productions\Pages\CreateProduction;
use App\Filament\Resources\Productions\Pages\EditProduction;
use App\Filament\Resources\Productions\Pages\ListProductions;
use App\Filament\Resources\Productions\Pages\ViewProduction;
use App\Filament\Resources\Productions\ProductionResource;
use App\Models\Material;
use App\Models\Product;
use App\Models\Production;
use App\Models\Recipe;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\ProductionService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductionResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_list_200_untuk_owner_admin_dan_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(ProductionResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(ProductionResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(ProductionResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kasir_tidak_bisa_akses_panel_produksi(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(ProductionResource::getUrl('index'))->assertStatus(403);
    }

    public function test_create_produksi_mengarah_ke_edit_dan_item_terisi(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $warehouse = $this->makeWarehouse();

        $product = Product::query()->create([
            'sku' => 'TES-PRD-P1',
            'name' => 'Keripik Tahu Balado',
            'slug' => 'keripik-tahu-balado',
            'price' => 10000,
            'shelf_life_days' => 60,
            'is_active' => true,
        ]);

        $material = Material::query()->create([
            'name' => 'Tahu Mentah',
            'type' => MaterialType::Ingredient,
            'unit' => 'pcs',
            'stock' => 500,
            'avg_cost' => 500,
            'is_active' => true,
        ]);

        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Keripik Tahu',
            'yield_qty' => 50,
            'labor_cost' => 20000,
            'overhead_cost' => 5000,
            'is_active' => true,
        ]);

        $recipe->items()->create([
            'material_id' => $material->id,
            'qty' => 50,
            'basis' => 'batch',
        ]);

        $test = Livewire::test(CreateProduction::class)
            ->fillForm([
                'recipe_id' => $recipe->id,
                'batches' => 2,
                'warehouse_id' => $warehouse->id,
                'produced_at' => '2026-10-16',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $production = Production::query()->where('recipe_id', $recipe->id)->firstOrFail();
        $test->assertRedirect(ProductionResource::getUrl('edit', ['record' => $production]));

        $this->assertSame(100, $production->planned_qty);
        $this->assertCount(1, $production->items);
        $item = $production->items->first();
        $this->assertSame($material->id, $item->material_id);
        $this->assertEquals(100, (float) $item->qty);
    }

    public function test_isi_jumlah_di_form_edit_lalu_langsung_posting_tanpa_simpan_dan_cek_hpp(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $warehouse = $this->makeWarehouse();

        $product = Product::query()->create([
            'sku' => 'TES-PRD-P2',
            'name' => 'Kerupuk Bawang Renyah',
            'slug' => 'kerupuk-bawang-renyah',
            'price' => 15000,
            'is_active' => true,
        ]);

        $material = Material::query()->create([
            'name' => 'Tepung Bawang',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 10000,
            'avg_cost' => 20,
            'is_active' => true,
        ]);

        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Bawang 100pcs',
            'yield_qty' => 100,
            'labor_cost' => 25000,
            'overhead_cost' => 15000,
            'is_active' => true,
        ]);

        $recipe->items()->create([
            'material_id' => $material->id,
            'qty' => 1000,
            'basis' => 'batch',
        ]);

        $production = app(ProductionService::class)->createDraft($recipe, 1, $warehouse->id, '2026-10-16');

        // Buka form edit, ubah pemakaian bahan di item (misal ditambah dari 1000 ke 1500 gram), lalu langsung klik posting
        // Biaya: bahan 1500 * 20 = 30.000, tenaga 25.000, overhead 15.000 -> Total 70.000.
        // Actual qty = 70 pcs -> HPP = 70.000 / 70 = 1000
        $itemId = $production->items->first()->id;
        Livewire::test(EditProduction::class, ['record' => $production->getKey()])
            ->fillForm([
                'items' => [
                    [
                        'material_id' => $material->id,
                        'qty' => 1500,
                    ],
                ],
            ])
            ->callAction('posting', [
                'actual_qty' => 70,
            ])
            ->assertHasNoActionErrors();

        $production->refresh();
        $this->assertTrue($production->isPosted());
        $this->assertSame(70, $production->actual_qty);
        $this->assertSame(30000, $production->material_cost);
        $this->assertSame(70000, $production->total_cost);
        $this->assertEquals(1000, (float) $production->unit_cost);

        // Stok bahan berkurang 1500
        $material->refresh();
        $this->assertEquals(8500, (float) $material->stock);

        // NILAI kolom HPP per pcs dicek dengan assertTableColumnStateSet
        Livewire::test(ListProductions::class)
            ->assertTableColumnStateSet('unit_cost', 1000, $production);
    }

    public function test_sesudah_posting_di_view_tombol_posting_hilang_dan_tidak_bisa_diedit_atau_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $warehouse = $this->makeWarehouse();

        $product = Product::query()->create([
            'sku' => 'TES-PRD-P3',
            'name' => 'Snack Jagung Bakar',
            'slug' => 'snack-jagung-bakar',
            'price' => 10000,
            'is_active' => true,
        ]);

        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Jagung',
            'yield_qty' => 50,
            'is_active' => true,
        ]);

        $production = app(ProductionService::class)->createDraft($recipe, 1, $warehouse->id, '2026-10-16');
        app(ProductionService::class)->post($production, 50);

        $production->refresh();
        $this->assertTrue($production->isPosted());

        // Tombol posting hilang di view
        Livewire::test(ViewProduction::class, ['record' => $production->getKey()])
            ->assertActionHidden('posting');

        // Tombol delete hilang di tabel
        Livewire::test(ListProductions::class)
            ->assertActionHidden(TestAction::make('delete')->table($production));

        // Mengakses edit menghasilkan 403
        $this->get(ProductionResource::getUrl('edit', ['record' => $production]))
            ->assertStatus(403);
    }
}
