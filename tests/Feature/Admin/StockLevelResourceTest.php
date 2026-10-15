<?php

namespace Tests\Feature\Admin;

use App\Enums\StockMovementType;
use App\Filament\Resources\StockLevels\Pages\ListStockLevels;
use App\Filament\Resources\StockLevels\StockLevelResource;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockLot;
use App\Models\User;
use App\Models\Warehouse;
use App\Services\OrderService;
use App\Services\StockService;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class StockLevelResourceTest extends TestCase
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

        $this->actingAs($owner)->get(StockLevelResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(StockLevelResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(StockLevelResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_melihat_stok_masuk_tetapi_tidak_melihat_stok_keluar_dan_penyesuaian(): void
    {
        $produksi = User::factory()->produksi()->create();
        $this->actingAs($produksi);

        Livewire::test(ListStockLevels::class)
            ->assertActionVisible('stokMasuk')
            ->assertActionHidden('stokKeluar')
            ->assertActionHidden('penyesuaian')
            ->assertActionVisible('pindahLokasi');
    }

    public function test_stok_masuk_lewat_header_action_menaikkan_on_hand_dan_membuat_mutasi_serta_lot(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = Product::factory()->create(['shelf_life_days' => 30]);

        Livewire::test(ListStockLevels::class)
            ->callAction('stokMasuk', [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty' => 15,
                'has_lot' => true,
                'lot_code' => 'LOT-TEST-001',
                'produced_at' => '2026-10-16',
                'expires_at' => '2026-11-15',
                'note' => 'Penerimaan awal batch',
            ])
            ->assertHasNoActionErrors();

        $level = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(15, $level->on_hand);

        $movement = $product->stockMovements()->where('type', StockMovementType::In->value)->firstOrFail();
        $this->assertSame(15, $movement->on_hand_change);
        $this->assertSame('Penerimaan awal batch', $movement->note);

        $lot = StockLot::where('lot_code', 'LOT-TEST-001')->firstOrFail();
        $this->assertSame(15, $lot->qty_initial);
        $this->assertSame(15, $lot->qty_remaining);
        $this->assertSame('2026-11-15', $lot->expires_at->toDateString());
    }

    public function test_stok_keluar_melebihi_tersedia_ditolak_saat_guard_aktif_dan_diterima_saat_allow_negative(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(5);

        // 1. Saat stock.allow_negative bernilai false -> ditolak
        Settings::set('stock.allow_negative', false);

        Livewire::test(ListStockLevels::class)
            ->callAction('stokKeluar', [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty' => 10,
                'reason' => 'Rusak',
                'note' => 'Kemasan pecah',
            ]);

        $level = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(5, $level->on_hand);

        // 2. Saat stock.allow_negative bernilai true -> diterima dan boleh minus
        Settings::set('stock.allow_negative', true);

        Livewire::test(ListStockLevels::class)
            ->callAction('stokKeluar', [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'qty' => 10,
                'reason' => 'Rusak',
                'note' => 'Kemasan pecah',
            ])
            ->assertHasNoActionErrors();

        $level->refresh();
        $this->assertSame(-5, $level->on_hand);

        $movement = $product->stockMovements()->where('type', StockMovementType::Adjust->value)->latest('id')->firstOrFail();
        $this->assertSame(-10, $movement->on_hand_change);
        $this->assertSame('Rusak: Kemasan pecah', $movement->note);
    }

    public function test_penyesuaian_ke_7_dari_10_membuat_mutasi_adjust_dan_on_hand_7_nilai_sama_tidak_membuat_mutasi(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $warehouse = $this->makeWarehouse();
        $product = $this->makeProduct(10);

        // Sesuaikan ke 7 dari 10
        Livewire::test(ListStockLevels::class)
            ->callAction('penyesuaian', [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'counted_qty' => 7,
                'note' => 'Koreksi hitungan fisik',
            ])
            ->assertHasNoActionErrors();

        $level = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouse->id)->firstOrFail();
        $this->assertSame(7, $level->on_hand);

        $movement = $product->stockMovements()->where('type', StockMovementType::Adjust->value)->latest('id')->firstOrFail();
        $this->assertSame(-3, $movement->on_hand_change);
        $this->assertSame('Koreksi hitungan fisik', $movement->note);

        $movementCountBefore = $product->stockMovements()->count();

        // Sesuaikan ke nilai yang sama (7)
        Livewire::test(ListStockLevels::class)
            ->callAction('penyesuaian', [
                'product_id' => $product->id,
                'warehouse_id' => $warehouse->id,
                'counted_qty' => 7,
                'note' => 'Cek ulang',
            ])
            ->assertHasNoActionErrors();

        $this->assertSame($movementCountBefore, $product->stockMovements()->count());
    }

    public function test_pindah_lokasi_memindahkan_stok_dan_lokasi_sama_ditolak(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $w1 = $this->makeWarehouse();
        $w2 = Warehouse::factory()->create(['code' => 'GDG2', 'name' => 'Gudang Kedua']);
        $product = $this->makeProduct(10);

        // 1. Lokasi sama ditolak
        Livewire::test(ListStockLevels::class)
            ->callAction('pindahLokasi', [
                'product_id' => $product->id,
                'from_warehouse_id' => $w1->id,
                'to_warehouse_id' => $w1->id,
                'qty' => 4,
            ])
            ->assertHasActionErrors(['to_warehouse_id' => 'different']);

        // 2. Pindah lokasi sukses
        Livewire::test(ListStockLevels::class)
            ->callAction('pindahLokasi', [
                'product_id' => $product->id,
                'from_warehouse_id' => $w1->id,
                'to_warehouse_id' => $w2->id,
                'qty' => 4,
                'note' => 'Pindah antar gudang',
            ])
            ->assertHasNoActionErrors();

        $level1 = StockLevel::where('product_id', $product->id)->where('warehouse_id', $w1->id)->firstOrFail();
        $level2 = StockLevel::where('product_id', $product->id)->where('warehouse_id', $w2->id)->firstOrFail();

        $this->assertSame(6, $level1->on_hand);
        $this->assertSame(4, $level2->on_hand);

        $out = $product->stockMovements()->where('type', StockMovementType::TransferOut->value)->firstOrFail();
        $in = $product->stockMovements()->where('type', StockMovementType::TransferIn->value)->firstOrFail();

        $this->assertSame(-4, $out->on_hand_change);
        $this->assertSame(4, $in->on_hand_change);
    }

    public function test_nilai_kolom_tersedia_dicek_dengan_assert_table_column_state_set(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);
        $product = $this->makeProduct(10);

        // Buat pesanan manual sebanyak 4 pcs (OrderService::createManual mereservasi stok)
        app(OrderService::class)->createManual(
            cart: [$product->id => 4],
            data: [
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
            ],
            userId: $admin->id,
        );

        $level = StockLevel::where('product_id', $product->id)->firstOrFail();
        $this->assertSame(10, $level->on_hand);
        $this->assertSame(4, $level->reserved);

        Livewire::test(ListStockLevels::class)
            ->assertTableColumnStateSet('available', 6, $level);
    }
}
