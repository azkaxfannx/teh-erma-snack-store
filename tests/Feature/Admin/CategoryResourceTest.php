<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Categories\Pages\CreateCategory;
use App\Filament\Resources\Categories\Pages\EditCategory;
use App\Filament\Resources\Categories\Pages\ListCategories;
use App\Models\Category;
use App\Models\Product;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CategoryResourceTest extends TestCase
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

        $this->actingAs($owner)->get(CategoryResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(CategoryResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_dapat_403_di_halaman_create_dan_edit_sementara_list_200(): void
    {
        $produksi = User::factory()->produksi()->create();
        $category = Category::factory()->create();

        $this->actingAs($produksi)->get(CategoryResource::getUrl('create'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('edit', ['record' => $category]))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_sukses_lewat_livewire_dengan_data_valid(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => 'Keripik Tempe',
                'slug' => 'keripik-tempe',
                'description' => 'Keripik tempe gurih renyah',
                'sort_order' => 1,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('categories', [
            'name' => 'Keripik Tempe',
            'slug' => 'keripik-tempe',
            'description' => 'Keripik tempe gurih renyah',
            'sort_order' => 1,
            'is_active' => 1,
        ]);
    }

    public function test_validasi_menolak_nama_kosong_dan_slug_kembar(): void
    {
        $admin = User::factory()->create();
        Category::factory()->create(['slug' => 'keripik-singkong']);

        $this->actingAs($admin);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => '',
                'slug' => 'keripik-baru',
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        Livewire::test(CreateCategory::class)
            ->fillForm([
                'name' => 'Keripik Singkong Lain',
                'slug' => 'keripik-singkong',
            ])
            ->call('create')
            ->assertHasFormErrors(['slug' => 'unique']);
    }

    public function test_slug_terisi_otomatis_dari_nama_saat_create(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateCategory::class)
            ->set('data.name', 'Keripik Pisang Cokelat')
            ->assertSet('data.slug', 'keripik-pisang-cokelat');
    }

    public function test_aturan_hapus_kategori_dengan_produk_dilarang_dan_tanpa_produk_terhapus(): void
    {
        $admin = User::factory()->create();
        $this->makeWarehouse();

        $catWithProd = Category::factory()->create(['name' => 'Ada Produk', 'slug' => 'ada-produk']);
        $product = Product::factory()->create([
            'category_id' => $catWithProd->id,
            'sku' => 'PRD-TEST-1',
            'name' => 'Produk Tes',
            'slug' => 'produk-tes',
        ]);

        $catEmpty = Category::factory()->create(['name' => 'Kosong', 'slug' => 'kosong']);

        $this->actingAs($admin);

        Livewire::test(ListCategories::class)
            ->assertTableActionHidden('delete', $catWithProd);

        $this->assertDatabaseHas('categories', ['id' => $catWithProd->id]);
        $this->assertDatabaseHas('products', ['id' => $product->id]);

        Livewire::test(ListCategories::class)
            ->assertTableActionVisible('delete', $catEmpty)
            ->callTableAction('delete', $catEmpty);

        $this->assertDatabaseMissing('categories', ['id' => $catEmpty->id]);

        $catEmpty2 = Category::factory()->create(['name' => 'Kosong 2', 'slug' => 'kosong-2']);
        Livewire::test(ListCategories::class)
            ->callTableBulkAction('delete', [$catWithProd, $catEmpty2]);

        $this->assertDatabaseHas('categories', ['id' => $catWithProd->id]);
        $this->assertDatabaseMissing('categories', ['id' => $catEmpty2->id]);
    }

    public function test_toggle_tampil_di_toko_hanya_bisa_diubah_peran_manage(): void
    {
        $category = Category::factory()->create(['is_active' => true]);
        $produksi = User::factory()->produksi()->create();
        $admin = User::factory()->create();

        $this->actingAs($produksi);
        Livewire::test(ListCategories::class)
            ->call('updateTableColumnState', 'is_active', (string) $category->getKey(), false);
        $this->assertTrue($category->fresh()->is_active);

        $this->actingAs($admin);
        Livewire::test(ListCategories::class)
            ->call('updateTableColumnState', 'is_active', (string) $category->getKey(), false);
        $this->assertFalse($category->fresh()->is_active);
    }
}
