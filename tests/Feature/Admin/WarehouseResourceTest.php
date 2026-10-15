<?php

namespace Tests\Feature\Admin;

use App\Filament\Resources\Warehouses\Pages\CreateWarehouse;
use App\Filament\Resources\Warehouses\Pages\EditWarehouse;
use App\Filament\Resources\Warehouses\Pages\ListWarehouses;
use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\User;
use App\Models\Warehouse;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class WarehouseResourceTest extends TestCase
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

        $this->actingAs($owner)->get(WarehouseResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(WarehouseResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(WarehouseResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_dapat_403_di_halaman_create_dan_edit_sementara_list_200(): void
    {
        $produksi = User::factory()->produksi()->create();
        $warehouse = Warehouse::factory()->create();

        $this->actingAs($produksi)->get(WarehouseResource::getUrl('create'))->assertStatus(403);
        $this->actingAs($produksi)->get(WarehouseResource::getUrl('edit', ['record' => $warehouse]))->assertStatus(403);
        $this->actingAs($produksi)->get(WarehouseResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_sukses_lewat_livewire_dengan_data_valid(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateWarehouse::class)
            ->fillForm([
                'code' => 'gdg baru',
                'name' => 'Gudang Baru',
                'address' => 'Jl. Produksi No. 5',
                'is_default' => false,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('warehouses', [
            'code' => 'GDGBARU',
            'name' => 'Gudang Baru',
            'address' => 'Jl. Produksi No. 5',
            'is_default' => 0,
            'is_active' => 1,
        ]);
    }

    public function test_validasi_menolak_nama_kosong_dan_kode_kembar(): void
    {
        $admin = User::factory()->create();
        Warehouse::factory()->create(['code' => 'KEMBAR']);

        $this->actingAs($admin);

        Livewire::test(CreateWarehouse::class)
            ->fillForm([
                'code' => 'GUDANG1',
                'name' => '',
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        Livewire::test(CreateWarehouse::class)
            ->fillForm([
                'code' => 'KEMBAR',
                'name' => 'Gudang Lain',
            ])
            ->call('create')
            ->assertHasFormErrors(['code' => 'unique']);
    }

    public function test_menyimpan_lokasi_kedua_sebagai_bawaan_membuat_lokasi_pertama_bukan_bawaan(): void
    {
        $admin = User::factory()->create();

        $w1 = Warehouse::factory()->create(['code' => 'LOK1', 'name' => 'Lokasi 1', 'is_default' => true]);
        $this->assertTrue($w1->fresh()->is_default);

        $this->actingAs($admin);

        Livewire::test(CreateWarehouse::class)
            ->fillForm([
                'code' => 'LOK2',
                'name' => 'Lokasi 2',
                'is_default' => true,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $w2 = Warehouse::query()->where('code', 'LOK2')->firstOrFail();

        $this->assertFalse($w1->fresh()->is_default);
        $this->assertTrue($w2->fresh()->is_default);

        // Uji juga via model save langsung (di luar panel)
        $w3 = Warehouse::create([
            'code' => 'LOK3',
            'name' => 'Lokasi 3',
            'is_default' => true,
            'is_active' => true,
        ]);

        $this->assertFalse($w2->fresh()->is_default);
        $this->assertTrue($w3->fresh()->is_default);
    }

    public function test_kode_disimpan_huruf_besar_tanpa_spasi(): void
    {
        $admin = User::factory()->create();

        $this->actingAs($admin);

        Livewire::test(CreateWarehouse::class)
            ->fillForm([
                'code' => 'gudang pusat',
                'name' => 'Gudang Pusat',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('warehouses', ['code' => 'GUDANGPUSAT']);

        $w = Warehouse::create([
            'code' => 'toko cabang 1',
            'name' => 'Toko Cabang 1',
            'is_active' => true,
        ]);

        $this->assertEquals('TOKOCABANG1', $w->fresh()->code);
    }

    public function test_lokasi_bawaan_tidak_boleh_dinonaktifkan(): void
    {
        $w = Warehouse::factory()->create([
            'code' => 'BAWAAN',
            'name' => 'Gudang Bawaan',
            'is_default' => true,
            'is_active' => true,
        ]);

        // Percobaan menonaktifkan via model update
        $w->update(['is_active' => false]);
        $this->assertTrue($w->fresh()->is_active);

        // Percobaan menonaktifkan via panel edit
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(EditWarehouse::class, ['record' => $w->getKey()])
            ->fillForm(['is_active' => false])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue($w->fresh()->is_active);
    }

    public function test_aturan_hapus_lokasi_stok(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // 1. Lokasi bawaan: dilarang hapus
        $defaultWarehouse = Warehouse::factory()->create([
            'code' => 'DEF',
            'name' => 'Lokasi Bawaan',
            'is_default' => true,
        ]);

        // 2. Lokasi punya stok on_hand > 0: dilarang hapus
        $stockedWarehouse = Warehouse::factory()->create([
            'code' => 'STK',
            'name' => 'Lokasi Berstok',
            'is_default' => false,
        ]);
        $product = Product::factory()->create();
        StockLevel::create([
            'product_id' => $product->id,
            'warehouse_id' => $stockedWarehouse->id,
            'on_hand' => 15,
            'reserved' => 0,
        ]);

        // 3. Lokasi tanpa stok dan bukan bawaan: boleh hapus
        $emptyWarehouse = Warehouse::factory()->create([
            'code' => 'EMP',
            'name' => 'Lokasi Kosong',
            'is_default' => false,
        ]);

        Livewire::test(ListWarehouses::class)
            ->assertTableActionHidden('delete', $defaultWarehouse)
            ->assertTableActionHidden('delete', $stockedWarehouse)
            ->assertTableActionVisible('delete', $emptyWarehouse)
            ->callTableAction('delete', $emptyWarehouse);

        $this->assertDatabaseHas('warehouses', ['id' => $defaultWarehouse->id]);
        $this->assertDatabaseHas('warehouses', ['id' => $stockedWarehouse->id]);
        $this->assertDatabaseMissing('warehouses', ['id' => $emptyWarehouse->id]);

        // Uji bulk delete: melewati default & berstok, menghapus yang kosong
        $emptyWarehouse2 = Warehouse::factory()->create([
            'code' => 'EMP2',
            'name' => 'Lokasi Kosong 2',
            'is_default' => false,
        ]);

        Livewire::test(ListWarehouses::class)
            ->callTableBulkAction('delete', [$defaultWarehouse, $stockedWarehouse, $emptyWarehouse2]);

        $this->assertDatabaseHas('warehouses', ['id' => $defaultWarehouse->id]);
        $this->assertDatabaseHas('warehouses', ['id' => $stockedWarehouse->id]);
        $this->assertDatabaseMissing('warehouses', ['id' => $emptyWarehouse2->id]);
    }
}
