<?php

namespace Tests\Feature\Admin;

use App\Enums\MaterialMovementType;
use App\Enums\MaterialType;
use App\Filament\Resources\Materials\MaterialResource;
use App\Filament\Resources\Materials\Pages\CreateMaterial;
use App\Filament\Resources\Materials\Pages\EditMaterial;
use App\Filament\Resources\Materials\Pages\ListMaterials;
use App\Filament\Resources\Materials\Pages\ViewMaterial;
use App\Models\Material;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use App\Services\MaterialService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class MaterialResourceTest extends TestCase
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

        $this->actingAs($owner)->get(MaterialResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(MaterialResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(MaterialResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kasir_tidak_bisa_akses_panel_material(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(MaterialResource::getUrl('index'))->assertStatus(403);
    }

    public function test_create_material_sukses_lewat_livewire(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateMaterial::class)
            ->fillForm([
                'name' => 'Tepung Tapioka Premium',
                'type' => MaterialType::Ingredient->value,
                'unit' => 'gram',
                'min_stock' => 500,
                'is_active' => true,
                'notes' => 'Tepung khusus kemasan 250g',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('materials', [
            'name' => 'Tepung Tapioka Premium',
            'type' => 'ingredient',
            'unit' => 'gram',
            'min_stock' => 500,
            'is_active' => 1,
        ]);
    }

    public function test_action_baris_stok_masuk_dan_sesuaikan_pada_tabel(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $material = Material::query()->create([
            'name' => 'Garam Halus',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 100,
            'avg_cost' => 5,
            'is_active' => true,
        ]);

        // Action stok masuk
        Livewire::test(ListMaterials::class)
            ->callAction(TestAction::make('receive')->table($material), [
                'qty' => 400,
                'unit_cost' => 10,
                'note' => 'Tambah garam',
            ])
            ->assertHasNoActionErrors();

        $material->refresh();
        $this->assertEquals(500, (float) $material->stock);
        // avg = (100*5 + 400*10) / 500 = (500 + 4000) / 500 = 4500 / 500 = 9
        $this->assertEquals(9, (float) $material->avg_cost);

        // Action sesuaikan
        Livewire::test(ListMaterials::class)
            ->callAction(TestAction::make('adjust')->table($material), [
                'counted' => 450,
                'note' => 'Penyesuaian fisik berkurang',
            ])
            ->assertHasNoActionErrors();

        $material->refresh();
        $this->assertEquals(450, (float) $material->stock);
        $this->assertEquals(9, (float) $material->avg_cost);
    }

    public function test_nilai_kolom_stok_dan_nilai_stok_dicek_dengan_assert_table_column_state_set(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $material = Material::query()->create([
            'name' => 'Bumbu Balado Spesial',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 2000,
            'avg_cost' => 15,
            'is_active' => true,
        ]);

        Livewire::test(ListMaterials::class)
            ->assertTableColumnStateSet('stock', 2000, $material)
            ->assertTableColumnStateSet('stock_value', 30000, $material);
    }

    public function test_bahan_yang_dipakai_resep_tidak_bisa_dihapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $material = Material::query()->create([
            'name' => 'Minyak Goreng Sawit',
            'type' => MaterialType::Ingredient,
            'unit' => 'ml',
            'stock' => 1000,
            'avg_cost' => 20,
            'is_active' => true,
        ]);

        $product = Product::query()->create([
            'sku' => 'TES-RESEP-1',
            'name' => 'Kerupuk Ikan',
            'slug' => 'kerupuk-ikan',
            'price' => 10000,
            'is_active' => true,
        ]);

        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Kerupuk Ikan',
            'yield_qty' => 50,
            'is_active' => true,
        ]);

        $recipe->items()->create([
            'material_id' => $material->id,
            'qty' => 500,
            'basis' => 'batch',
        ]);

        $this->assertTrue($material->isUsed());
        $this->assertFalse(MaterialResource::canDelete($material));

        // Tombol delete disembunyikan di tabel dan edit
        Livewire::test(ListMaterials::class)
            ->assertActionHidden(TestAction::make('delete')->table($material));

        Livewire::test(EditMaterial::class, ['record' => $material->getKey()])
            ->assertActionHidden('delete');
    }
}
