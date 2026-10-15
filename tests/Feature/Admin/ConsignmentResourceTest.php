<?php

namespace Tests\Feature\Admin;

use App\Enums\StockMovementType;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\Consignments\ConsignmentResource;
use App\Filament\Resources\Consignments\Pages\CreateConsignment;
use App\Filament\Resources\Consignments\Pages\ListConsignments;
use App\Filament\Resources\Consignments\Pages\ViewConsignment;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\StockService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ConsignmentResourceTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private Customer $customer;

    private Product $product;

    private CashAccount $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->warehouse = $this->makeWarehouse();
        $this->customer = Customer::factory()->create(['name' => 'Toko Barokah']);
        $this->product = $this->makeProduct(25);

        $this->cashAccount = CashAccount::query()->create([
            'name' => 'Kas Toko',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        CashCategory::query()->create([
            'name' => 'Penjualan',
            'type' => 'income',
            'is_system' => true,
        ]);
    }

    public function test_akses_halaman_200_untuk_owner_dan_admin_403_untuk_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(ConsignmentResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(ConsignmentResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di titip jual, 200 di kategori produk
        $this->actingAs($produksi)->get(ConsignmentResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_create_titip_jual_mengurangi_stok_dan_mencatat_mutasi_consignment_out(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        Livewire::test(CreateConsignment::class)
            ->fillForm([
                'customer_id' => $this->customer->id,
                'warehouse_id' => $this->warehouse->id,
                'consigned_at' => now()->toDateString(),
                'items' => [
                    [
                        'product_id' => $this->product->id,
                        'qty_consigned' => 10,
                        'price' => 12000,
                    ],
                ],
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $consignment = Consignment::query()->where('customer_id', $this->customer->id)->first();
        $this->assertNotNull($consignment);
        $this->assertStringStartsWith('TJ-', $consignment->code);
        $this->assertEquals('open', $consignment->status);

        // Stok awal 25 - 10 = 15
        $stock = app(StockService::class)->available($this->product->id, $this->warehouse->id);
        $this->assertEquals(15, $stock);

        $movement = StockMovement::query()
            ->where('reference_type', $consignment->getMorphClass())
            ->where('reference_id', $consignment->id)
            ->where('type', StockMovementType::ConsignmentOut->value)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(-10, $movement->on_hand_change);
    }

    public function test_header_action_setor_hasil_menambah_stok_retur_dan_mencatat_kas_masuk(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        // Buat titip jual 10 pcs
        $consignment = Consignment::query()->create([
            'code' => 'TJ-261016-01',
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'consigned_at' => now()->toDateString(),
            'status' => 'open',
        ]);

        $item = $consignment->items()->create([
            'product_id' => $this->product->id,
            'qty_consigned' => 10,
            'qty_sold' => 0,
            'qty_returned' => 0,
            'price' => 15000,
        ]);

        app(StockService::class)->issue(
            $this->product,
            $this->warehouse->id,
            10,
            StockMovementType::ConsignmentOut,
            $consignment
        );

        // Sisa stok saat ini 25 - 10 = 15
        $this->assertEquals(15, app(StockService::class)->available($this->product->id, $this->warehouse->id));

        // Panggil header action 'settle' di ViewConsignment: sold 6, returned 4
        Livewire::test(ViewConsignment::class, ['record' => $consignment->id])
            ->callAction('settle', [
                'items' => [
                    $item->id => ['sold' => 6, 'returned' => 4],
                ],
                'cash_account_id' => $this->cashAccount->id,
            ])
            ->assertHasNoActionErrors();

        $consignment->refresh();
        $item->refresh();

        $this->assertEquals('settled', $consignment->status);
        $this->assertEquals(6, $item->qty_sold);
        $this->assertEquals(4, $item->qty_returned);

        // Stok bertambah 4 dari retur: 15 + 4 = 19
        $this->assertEquals(19, app(StockService::class)->available($this->product->id, $this->warehouse->id));

        // Kas masuk: 6 x 15000 = 90000
        $tx = CashTransaction::query()
            ->where('reference_type', $consignment->getMorphClass())
            ->where('reference_id', $consignment->id)
            ->first();

        $this->assertNotNull($tx);
        $this->assertEquals('in', $tx->type);
        $this->assertEquals(90000, $tx->amount);
        $this->assertEquals($this->cashAccount->id, $tx->cash_account_id);
    }

    public function test_header_action_cancel_mengembalikan_semua_stok(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $consignment = Consignment::query()->create([
            'code' => 'TJ-261016-02',
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'consigned_at' => now()->toDateString(),
            'status' => 'open',
        ]);

        $consignment->items()->create([
            'product_id' => $this->product->id,
            'qty_consigned' => 10,
            'qty_sold' => 0,
            'qty_returned' => 0,
            'price' => 10000,
        ]);

        app(StockService::class)->issue(
            $this->product,
            $this->warehouse->id,
            10,
            StockMovementType::ConsignmentOut,
            $consignment
        );

        $this->assertEquals(15, app(StockService::class)->available($this->product->id, $this->warehouse->id));

        Livewire::test(ViewConsignment::class, ['record' => $consignment->id])
            ->callAction('cancel')
            ->assertHasNoActionErrors();

        $consignment->refresh();
        $this->assertEquals('cancelled', $consignment->status);

        // Stok kembali utuh 25
        $this->assertEquals(25, app(StockService::class)->available($this->product->id, $this->warehouse->id));
    }
}
