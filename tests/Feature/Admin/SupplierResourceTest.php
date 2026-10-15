<?php

namespace Tests\Feature\Admin;

use App\Enums\SupplierType;
use App\Filament\Resources\Suppliers\Pages\CreateSupplier;
use App\Filament\Resources\Suppliers\Pages\EditSupplier;
use App\Filament\Resources\Suppliers\Pages\ListSuppliers;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Purchase;
use App\Models\Supplier;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class SupplierResourceTest extends TestCase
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

        $this->actingAs($owner)->get(SupplierResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(SupplierResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(SupplierResource::getUrl('index'))->assertStatus(200);
    }

    public function test_peran_produksi_punya_hak_kelola_halaman_create_dan_edit(): void
    {
        $produksi = User::factory()->produksi()->create();
        $supplier = Supplier::create([
            'name' => 'Supplier Produksi',
            'type' => SupplierType::Distributor,
            'is_active' => true,
        ]);

        $this->actingAs($produksi)->get(SupplierResource::getUrl('create'))->assertStatus(200);
        $this->actingAs($produksi)->get(SupplierResource::getUrl('edit', ['record' => $supplier]))->assertStatus(200);
        $this->actingAs($produksi)->get(SupplierResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_sukses_lewat_livewire_dengan_data_valid(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateSupplier::class)
            ->fillForm([
                'name' => 'PT Rasa Gurih',
                'type' => SupplierType::Producer->value,
                'phone' => '081234567890',
                'address' => 'Jl. Bawang No. 10',
                'notes' => 'Supplier bawang merah goreng',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('suppliers', [
            'name' => 'PT Rasa Gurih',
            'type' => SupplierType::Producer->value,
            'phone' => '6281234567890',
            'address' => 'Jl. Bawang No. 10',
            'notes' => 'Supplier bawang merah goreng',
            'is_active' => 1,
        ]);
    }

    public function test_validasi_menolak_nama_kosong_dan_nomor_hp_tidak_valid(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Nama kosong
        Livewire::test(CreateSupplier::class)
            ->fillForm([
                'name' => '',
                'type' => SupplierType::Distributor->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['name' => 'required']);

        // Nomor HP tidak valid (angka terlalu pendek atau format salah)
        Livewire::test(CreateSupplier::class)
            ->fillForm([
                'name' => 'Supplier Salah HP',
                'type' => SupplierType::Distributor->value,
                'phone' => '12345',
            ])
            ->call('create')
            ->assertHasFormErrors(['phone']);
    }

    public function test_nomor_hp_tersimpan_ternormalisasi_62(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateSupplier::class)
            ->fillForm([
                'name' => 'Toko Sumber Barokah',
                'type' => SupplierType::Market->value,
                'phone' => '0812-3456-7890',
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('suppliers', [
            'name' => 'Toko Sumber Barokah',
            'phone' => '6281234567890',
        ]);
    }

    public function test_aturan_hapus_supplier_dengan_belanja_dilarang_dan_tanpa_belanja_terhapus(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Supplier dengan transaksi belanja (purchases)
        $supWithPurchases = Supplier::create([
            'name' => 'Supplier Berbelanja',
            'type' => SupplierType::Distributor,
            'is_active' => true,
        ]);
        $purchase = Purchase::create([
            'code' => 'PUR-TEST-001',
            'supplier_id' => $supWithPurchases->id,
            'purchased_at' => now(),
            'total' => 250000,
        ]);

        // Supplier tanpa belanja
        $supEmpty = Supplier::create([
            'name' => 'Supplier Baru Belum Belanja',
            'type' => SupplierType::Distributor,
            'is_active' => true,
        ]);

        Livewire::test(ListSuppliers::class)
            ->assertTableActionHidden('delete', $supWithPurchases)
            ->assertTableActionVisible('delete', $supEmpty)
            ->callTableAction('delete', $supEmpty);

        $this->assertDatabaseHas('suppliers', ['id' => $supWithPurchases->id]);
        $this->assertDatabaseHas('purchases', ['id' => $purchase->id]);
        $this->assertDatabaseMissing('suppliers', ['id' => $supEmpty->id]);

        // Uji bulk delete: melewati yang berbelanja, menghapus yang kosong
        $supEmpty2 = Supplier::create([
            'name' => 'Supplier Kosong 2',
            'type' => SupplierType::Distributor,
            'is_active' => true,
        ]);

        Livewire::test(ListSuppliers::class)
            ->callTableBulkAction('delete', [$supWithPurchases, $supEmpty2]);

        $this->assertDatabaseHas('suppliers', ['id' => $supWithPurchases->id]);
        $this->assertDatabaseMissing('suppliers', ['id' => $supEmpty2->id]);
    }
}
