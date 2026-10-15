<?php

namespace Tests\Feature\Admin;

use App\Enums\MaterialType;
use App\Filament\Resources\Recipes\Pages\CreateRecipe;
use App\Filament\Resources\Recipes\Pages\EditRecipe;
use App\Filament\Resources\Recipes\Pages\ListRecipes;
use App\Filament\Resources\Recipes\Pages\ViewRecipe;
use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\Material;
use App\Models\Product;
use App\Models\Recipe;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class RecipeResourceTest extends TestCase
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

        $this->actingAs($owner)->get(RecipeResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(RecipeResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(RecipeResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kasir_tidak_bisa_akses_panel_resep(): void
    {
        $kasir = User::factory()->kasir()->create();

        $this->actingAs($kasir)->get(RecipeResource::getUrl('index'))->assertStatus(403);
    }

    public function test_create_resep_sukses_lewat_livewire(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $product = Product::query()->create([
            'sku' => 'TES-RESEP-P1',
            'name' => 'Keripik Tempe Aneka',
            'slug' => 'keripik-tempe-aneka',
            'price' => 12000,
            'is_active' => true,
        ]);

        $material = Material::query()->create([
            'name' => 'Kedelai Super',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 10000,
            'avg_cost' => 10,
            'is_active' => true,
        ]);

        Livewire::test(CreateRecipe::class)
            ->fillForm([
                'product_id' => $product->id,
                'name' => 'Resep Tempe Standar 100pcs',
                'yield_qty' => 100,
                'labor_cost' => 30000,
                'overhead_cost' => 10000,
                'is_active' => true,
                'items' => [
                    [
                        'material_id' => $material->id,
                        'qty' => 2000,
                        'basis' => 'batch',
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('recipes', [
            'product_id' => $product->id,
            'name' => 'Resep Tempe Standar 100pcs',
            'yield_qty' => 100,
            'labor_cost' => 30000,
            'overhead_cost' => 10000,
        ]);

        $this->assertDatabaseHas('recipe_items', [
            'material_id' => $material->id,
            'qty' => 2000,
            'basis' => 'batch',
        ]);
    }

    public function test_nilai_kolom_perkiraan_hpp_dicek_dengan_assert_table_column_state_set(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $product = Product::query()->create([
            'sku' => 'TES-RESEP-P2',
            'name' => 'Keripik Singkong Renyah',
            'slug' => 'keripik-singkong-renyah',
            'price' => 15000,
            'is_active' => true,
        ]);

        $materialA = Material::query()->create([
            'name' => 'Singkong Mentah',
            'type' => MaterialType::Ingredient,
            'unit' => 'gram',
            'stock' => 10000,
            'avg_cost' => 5,
            'is_active' => true,
        ]);

        $materialB = Material::query()->create([
            'name' => 'Plastik Kemasan',
            'type' => MaterialType::Packaging,
            'unit' => 'pcs',
            'stock' => 500,
            'avg_cost' => 250,
            'is_active' => true,
        ]);

        // yield 100 pcs:
        // Singkong 4000 gram @ Rp5 (per batch) = 20.000
        // Plastik 1 pcs @ Rp250 (per pcs) = 250 x 100 = 25.000
        // Tenaga 35.000, Overhead 15.000
        // Total per batch = 20.000 + 25.000 + 35.000 + 15.000 = 95.000
        // Per pcs = 95.000 / 100 = 950
        $recipe = Recipe::query()->create([
            'product_id' => $product->id,
            'name' => 'Resep Singkong Renyah 100pcs',
            'yield_qty' => 100,
            'labor_cost' => 35000,
            'overhead_cost' => 15000,
            'is_active' => true,
        ]);

        $recipe->items()->create([
            'material_id' => $materialA->id,
            'qty' => 4000,
            'basis' => 'batch',
        ]);

        $recipe->items()->create([
            'material_id' => $materialB->id,
            'qty' => 1,
            'basis' => 'pcs',
        ]);

        Livewire::test(ListRecipes::class)
            ->assertTableColumnStateSet('estimated_unit_cost', 950, $recipe);
    }
}
