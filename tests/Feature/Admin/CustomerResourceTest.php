<?php

namespace Tests\Feature\Admin;

use App\Enums\CustomerType;
use App\Enums\OrderStatus;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Customers\CustomerResource;
use App\Filament\Resources\Customers\Pages\CreateCustomer;
use App\Filament\Resources\Customers\Pages\EditCustomer;
use App\Filament\Resources\Customers\Pages\ListCustomers;
use App\Filament\Resources\Customers\RelationManagers\AddressesRelationManager;
use App\Models\Customer;
use App\Models\CustomerAddress;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class CustomerResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_list_200_untuk_owner_dan_admin_sementara_produksi_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(CustomerResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(CustomerResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di CustomerResource, tetapi 200 di CategoryResource sebagai kendali
        $this->actingAs($produksi)->get(CustomerResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_pelanggan_dengan_hp_dan_validasi_keunikan_nomor_ternormalisasi(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Pelanggan Satu',
                'phone' => '0812-3456-7890',
                'email' => 'satu@example.com',
                'type' => CustomerType::Retail->value,
                'city' => 'Bandung',
                'notes' => 'Catatan pelanggan satu',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('customers', [
            'name' => 'Pelanggan Satu',
            'phone' => '6281234567890',
            'type' => CustomerType::Retail->value,
            'city' => 'Bandung',
        ]);

        // Create kedua dengan nomor kembar format berbeda ditolak
        Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Pelanggan Dua',
                'phone' => '+62 812 3456 7890',
                'type' => CustomerType::Retail->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['phone']);

        // Format nomor HP tidak valid ditolak
        $testInvalid = Livewire::test(CreateCustomer::class)
            ->fillForm([
                'name' => 'Pelanggan Tiga',
                'phone' => '12345',
                'type' => CustomerType::Retail->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['phone']);

        $this->assertStringContainsString(
            'Nomor HP tidak valid. Contoh: 0812-3456-7890.',
            $testInvalid->errors()->first('data.phone')
        );
    }

    public function test_aturan_hapus_pelanggan_dan_pengecekan_kolom_agregat(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $customerWithOrder = Customer::query()->create([
            'name' => 'Pelanggan Berpesanan',
            'phone' => '6281111111111',
            'type' => CustomerType::Retail,
        ]);

        // Pesanan sudah dibayar
        Order::query()->create([
            'code' => 'ORD-PAID-01',
            'customer_id' => $customerWithOrder->id,
            'customer_name' => $customerWithOrder->name,
            'status' => OrderStatus::Paid,
            'total' => 75000,
            'subtotal' => 75000,
        ]);

        // Pesanan belum dibayar (tidak boleh ikut dihitung ke total belanja)
        Order::query()->create([
            'code' => 'ORD-PENDING-02',
            'customer_id' => $customerWithOrder->id,
            'customer_name' => $customerWithOrder->name,
            'status' => OrderStatus::PendingPayment,
            'total' => 50000,
            'subtotal' => 50000,
        ]);

        $emptyCustomer = Customer::query()->create([
            'name' => 'Pelanggan Kosong',
            'phone' => '6282222222222',
            'type' => CustomerType::Retail,
        ]);

        // Cek nilai kolom agregat
        Livewire::test(ListCustomers::class)
            ->assertTableColumnStateSet('orders_count', 2, $customerWithOrder)
            ->assertTableColumnStateSet('orders_sum_total', 75000, $customerWithOrder)
            ->assertTableColumnStateSet('orders_count', 0, $emptyCustomer)
            ->assertTableColumnStateSet('orders_sum_total', 0, $emptyCustomer);

        // Pelanggan dengan pesanan tidak bisa dihapus (action hidden dan data tetap utuh)
        Livewire::test(ListCustomers::class)
            ->assertTableActionHidden('delete', $customerWithOrder)
            ->assertTableActionVisible('delete', $emptyCustomer)
            ->callTableAction('delete', $emptyCustomer);

        $this->assertDatabaseHas('customers', ['id' => $customerWithOrder->id]);
        $this->assertDatabaseMissing('customers', ['id' => $emptyCustomer->id]);

        // Uji di halaman edit
        Livewire::test(EditCustomer::class, ['record' => $customerWithOrder->getKey()])
            ->assertActionHidden('delete');

        // Uji bulk delete melewati pelanggan yang punya pesanan
        $emptyCustomer2 = Customer::query()->create([
            'name' => 'Pelanggan Kosong 2',
            'phone' => '6283333333333',
            'type' => CustomerType::Retail,
        ]);

        Livewire::test(ListCustomers::class)
            ->callTableBulkAction('delete', [$customerWithOrder, $emptyCustomer2]);

        $this->assertDatabaseHas('customers', ['id' => $customerWithOrder->id]);
        $this->assertDatabaseMissing('customers', ['id' => $emptyCustomer2->id]);
    }

    public function test_relation_manager_alamat_menyimpan_alamat_kedua_sebagai_utama_membuat_alamat_pertama_bukan_utama(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $customer = Customer::query()->create([
            'name' => 'Pelanggan Alamat',
            'phone' => '6285555555555',
            'type' => CustomerType::Retail,
        ]);

        $addr1 = CustomerAddress::query()->create([
            'customer_id' => $customer->id,
            'label' => 'Rumah',
            'recipient_name' => 'Budi Rumah',
            'recipient_phone' => '6285555555555',
            'address_line' => 'Jl. Mawar No. 10',
            'city' => 'Bandung',
            'is_default' => true,
        ]);

        $this->assertTrue($addr1->fresh()->is_default);

        Livewire::test(AddressesRelationManager::class, [
            'ownerRecord' => $customer,
            'pageClass' => EditCustomer::class,
        ])
            ->callTableAction('create', data: [
                'label' => 'Kantor',
                'recipient_name' => 'Budi Kantor',
                'recipient_phone' => '0812-9876-5432',
                'address_line' => 'Jl. Melati No. 20',
                'city' => 'Jakarta',
                'is_default' => true,
            ])
            ->assertHasNoTableActionErrors();

        $this->assertFalse($addr1->fresh()->is_default);

        $addr2 = CustomerAddress::query()->where('label', 'Kantor')->firstOrFail();
        $this->assertTrue($addr2->is_default);
        $this->assertSame('6281298765432', $addr2->recipient_phone);
    }
}
