<?php

namespace Tests\Feature\Admin;

use App\Enums\StockMovementType;
use App\Filament\Resources\StockMovements\Pages\ListStockMovements;
use App\Filament\Resources\StockMovements\StockMovementResource;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockMovement;
use App\Models\StockOpname;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\StockService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockMovementResourceTest extends TestCase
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

        $this->actingAs($owner)->get(StockMovementResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(StockMovementResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(StockMovementResource::getUrl('index'))->assertStatus(200);
    }

    public function test_kolom_referensi_mutasi_menampilkan_kode_pesanan_untuk_mutasi_reservasi_pesanan(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            cart: [$product->id => 3],
            data: [
                'name' => 'Siti Aminah',
                'phone' => '081298765432',
            ],
            userId: $admin->id,
        );

        $movement = StockMovement::query()
            ->where('product_id', $product->id)
            ->where('reference_type', Order::class)
            ->where('reference_id', $order->id)
            ->firstOrFail();

        Livewire::test(ListStockMovements::class)
            ->assertTableColumnStateSet('reference', $order->code, $movement);
    }

    public function test_kolom_referensi_mutasi_menampilkan_kode_opname_untuk_mutasi_opname(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(10);

        $opname = StockOpname::create([
            'code' => 'SO-261016-01',
            'warehouse_id' => $warehouse->id,
            'counted_at' => now()->toDateString(),
            'status' => 'posted',
        ]);

        $movement = app(StockService::class)->setOnHand(
            $product,
            $warehouse->id,
            12,
            StockMovementType::Opname,
            $opname,
            "Stock opname {$opname->code}"
        );

        Livewire::test(ListStockMovements::class)
            ->assertTableColumnStateSet('reference', $opname->code, $movement);
    }

    public function test_perubahan_fisik_dan_dipesan_diformat_dengan_tanda_tambah_atau_kurang(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = Product::factory()->create();

        $movement = app(StockService::class)->receive($product, $warehouse->id, 8);

        Livewire::test(ListStockMovements::class)
            ->assertTableColumnFormattedStateSet('on_hand_change', '+8', $movement);
    }
}
