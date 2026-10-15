<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PermitType;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Products\Pages\CreateProduct;
use App\Filament\Resources\Products\Pages\EditProduct;
use App\Filament\Resources\Products\Pages\ListProducts;
use App\Filament\Resources\Products\ProductResource;
use App\Filament\Resources\Products\RelationManagers\PermitsRelationManager;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ProductResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->makeWarehouse();
    }

    private function orderFor(Product $product, int $qty): Order
    {
        $warehouse = Warehouse::query()->where('is_default', true)->first() ?? $this->makeWarehouse();

        $order = Order::query()->create([
            'code' => 'TES-UJI-'.fake()->unique()->numerify('####'),
            'status' => OrderStatus::PendingPayment,
            'customer_name' => 'Uji',
            'warehouse_id' => $warehouse->id,
        ]);

        OrderItem::query()->create([
            'order_id' => $order->id,
            'product_id' => $product->id,
            'sku' => $product->sku,
            'name' => $product->name,
            'price' => (int) $product->price,
            'qty' => $qty,
            'line_total' => (int) $product->price * $qty,
        ]);

        return $order;
    }

    public function test_halaman_list_200_untuk_owner_admin_dan_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(ProductResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(ProductResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(ProductResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_dapat_403_di_halaman_create_dan_edit_sementara_list_200(): void
    {
        $produksi = User::factory()->produksi()->create();
        $product = Product::factory()->create();

        $this->actingAs($produksi)->get(ProductResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(ProductResource::getUrl('create'))->assertStatus(403);
        $urlEdit = ProductResource::getUrl('edit', ['record' => $product]);
        $this->actingAs($produksi)->get($urlEdit)->assertStatus(403);
    }

    public function test_create_produk_lewat_livewire_sukses_dan_slug_sku_harga_tersimpan(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateProduct::class)
            ->set('data.name', 'Keripik Tempe Renyah')
            ->assertSet('data.slug', 'keripik-tempe-renyah')
            ->fillForm([
                'name' => 'Keripik Tempe Renyah',
                'slug' => 'keripik-tempe-renyah',
                'sku' => '  tmp 001 a  ',
                'price' => 12000,
                'weight_gram' => 250,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('products', [
            'name' => 'Keripik Tempe Renyah',
            'slug' => 'keripik-tempe-renyah',
            'sku' => 'TMP001A',
            'price' => 12000,
            'is_active' => 1,
        ]);
    }

    public function test_validasi_menolak_nama_kosong_sku_kembar_termasuk_soft_deleted_dan_harga_coret_lebih_murah(): void
    {
        $admin = User::factory()->create();

        $existing = Product::factory()->create([
            'sku' => 'SKU-ADA',
            'slug' => 'sku-ada',
        ]);

        $this->actingAs($admin);

        // 1. Nama kosong
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => '',
                'slug' => 'produk-baru',
                'sku' => 'SKU-BARU',
                'price' => 10000,
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        // 2. SKU kembar dengan produk aktif
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Produk Lain',
                'slug' => 'produk-lain',
                'sku' => 'SKU-ADA',
                'price' => 10000,
            ])
            ->call('create')
            ->assertHasFormErrors(['sku' => 'unique']);

        // 3. SKU kembar dengan produk yang sudah dihapus lunak
        $existing->delete();
        $this->assertSoftDeleted('products', ['id' => $existing->id]);

        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Produk Baru Lagi',
                'slug' => 'produk-baru-lagi',
                'sku' => 'SKU-ADA',
                'price' => 10000,
            ])
            ->call('create')
            ->assertHasFormErrors(['sku' => 'unique']);

        // 4. Harga coret lebih murah dari harga ecer
        Livewire::test(CreateProduct::class)
            ->fillForm([
                'name' => 'Produk Diskon Salah',
                'slug' => 'produk-diskon-salah',
                'sku' => 'SKU-DISKON',
                'price' => 20000,
                'compare_at_price' => 15000,
            ])
            ->call('create')
            ->assertHasFormErrors(['compare_at_price']);
    }

    public function test_nilai_kolom_stok_menampilkan_stok_tersedia_di_lokasi_bawaan(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);
        $order = $this->orderFor($product, 3);

        app(StockService::class)->reserve($order);

        $this->actingAs($admin);

        Livewire::test(ListProducts::class)
            ->assertTableColumnStateSet('stock', 7, $product);
    }

    public function test_toggle_column_tampil_di_toko_mengubah_is_active_di_database_untuk_admin(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        Livewire::test(ListProducts::class)
            ->call('updateTableColumnState', 'is_active', (string) $product->getKey(), false);

        $this->assertFalse($product->fresh()->is_active);
    }

    public function test_hapus_lunak_dan_restore_serta_force_delete_tidak_ada_di_tabel(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['is_active' => true]);

        $this->actingAs($admin);

        $this->assertTrue(Product::visible()->where('id', $product->id)->exists());

        Livewire::test(ListProducts::class)
            ->assertTableActionVisible('delete', $product)
            ->assertActionDoesNotExist(\Filament\Actions\Testing\TestAction::make('forceDelete')->table($product))
            ->assertActionDoesNotExist(\Filament\Actions\Testing\TestAction::make('forceDelete')->table(true)->bulk())
            ->callTableAction('delete', $product);

        $this->assertSoftDeleted('products', ['id' => $product->id]);
        $this->assertFalse(Product::visible()->where('id', $product->id)->exists());

        Livewire::test(ListProducts::class)
            ->callTableAction('restore', $product);

        $this->assertNotSoftDeleted('products', ['id' => $product->id]);
        $this->assertTrue(Product::visible()->where('id', $product->id)->exists());
    }

    public function test_duplikat_membuat_salinan_dengan_slug_sku_berakhiran_salinan_dan_is_active_false(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create([
            'slug' => 'keripik-singkong-pedas',
            'sku' => 'KRP-PEDAS',
            'is_active' => true,
            'is_featured' => true,
        ]);

        $this->actingAs($admin);

        Livewire::test(ListProducts::class)
            ->callTableAction('replicate', $product);

        $replica = Product::query()->where('slug', 'keripik-singkong-pedas-salinan')->first();

        $this->assertNotNull($replica);
        $this->assertSame('KRP-PEDAS-SALINAN', $replica->sku);
        $this->assertFalse($replica->is_active);
        $this->assertFalse($replica->is_featured);
    }

    public function test_izin_edar_create_lewat_relation_manager_tersimpan_dan_expires_at_sebelum_issued_at_ditolak(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create();

        $this->actingAs($admin);

        // 1. Create tersimpan
        Livewire::test(PermitsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditProduct::class,
        ])
            ->callTableAction('create', data: [
                'type' => PermitType::Pirt->value,
                'number' => 'P-IRT 206320101001-26',
                'issued_at' => '2026-01-10',
                'expires_at' => '2031-01-10',
                'notes' => 'Izin edar resmi Dinkes',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('product_permits', [
            'product_id' => $product->id,
            'type' => PermitType::Pirt->value,
            'number' => 'P-IRT 206320101001-26',
        ]);

        // 2. expires_at sebelum issued_at ditolak
        Livewire::test(PermitsRelationManager::class, [
            'ownerRecord' => $product,
            'pageClass' => EditProduct::class,
        ])
            ->callTableAction('create', data: [
                'type' => PermitType::Halal->value,
                'number' => 'ID3211000001234',
                'issued_at' => '2026-05-10',
                'expires_at' => '2026-05-01',
            ])
            ->assertHasTableActionErrors(['expires_at']);
    }
}
