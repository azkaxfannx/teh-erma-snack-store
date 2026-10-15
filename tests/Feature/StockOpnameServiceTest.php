<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockOpname;
use App\Models\Warehouse;
use App\Services\StockOpnameService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockOpnameServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockOpnameService $service;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(StockOpnameService::class);
        $this->stock = app(StockService::class);
    }

    public function test_create_draft_membuat_item_untuk_semua_produk_aktif_dengan_system_qty_benar(): void
    {
        $warehouse = $this->makeWarehouse();

        $p1 = $this->makeProduct(10);
        $p2 = $this->makeProduct(0);
        $pInactive = Product::factory()->create(['is_active' => false]);

        $opname = $this->service->createDraft($warehouse->id, now()->toDateString(), 'Uji draft');

        $this->assertSame('draft', $opname->status);
        $this->assertStringStartsWith('SO-', $opname->code);
        $this->assertCount(2, $opname->items);

        $item1 = $opname->items->firstWhere('product_id', $p1->id);
        $item2 = $opname->items->firstWhere('product_id', $p2->id);

        $this->assertNotNull($item1);
        $this->assertSame(10, $item1->system_qty);
        $this->assertSame(10, $item1->counted_qty);
        $this->assertSame(0, $item1->difference);

        $this->assertNotNull($item2);
        $this->assertSame(0, $item2->system_qty);
        $this->assertSame(0, $item2->counted_qty);
        $this->assertSame(0, $item2->difference);

        $this->assertNull($opname->items->firstWhere('product_id', $pInactive->id));
    }

    public function test_post_menyamakan_on_hand_ke_counted_qty_dan_membuat_mutasi_hanya_untuk_yang_selisih(): void
    {
        $warehouse = $this->makeWarehouse();
        $p1 = $this->makeProduct(10);
        $p2 = $this->makeProduct(5);

        $opname = $this->service->createDraft($warehouse->id, now()->toDateString());

        // Ubah hasil hitung: p1 selisih (10 -> 7), p2 tetap (5 -> 5)
        $item1 = $opname->items->firstWhere('product_id', $p1->id);
        $item1->update(['counted_qty' => 7]);

        $posted = $this->service->post($opname);

        $this->assertSame('posted', $posted->status);
        $this->assertNotNull($posted->posted_at);

        // Cek stok fisik
        $level1 = StockLevel::where('product_id', $p1->id)->where('warehouse_id', $warehouse->id)->first();
        $level2 = StockLevel::where('product_id', $p2->id)->where('warehouse_id', $warehouse->id)->first();

        $this->assertSame(7, $level1->on_hand);
        $this->assertSame(5, $level2->on_hand);

        // Mutasi opname hanya dibuat untuk p1
        $movementsP1 = $p1->stockMovements()->where('type', StockMovementType::Opname->value)->get();
        $this->assertCount(1, $movementsP1);
        $m1 = $movementsP1->first();
        $this->assertSame(-3, $m1->on_hand_change);
        $this->assertSame(StockOpname::class, $m1->reference_type);
        $this->assertSame($opname->id, $m1->reference_id);

        $movementsP2 = $p2->stockMovements()->where('type', StockMovementType::Opname->value)->get();
        $this->assertCount(0, $movementsP2);
    }

    public function test_post_kedua_kali_melempar_exception_dan_tidak_membuat_mutasi_tambahan(): void
    {
        $warehouse = $this->makeWarehouse();
        $p1 = $this->makeProduct(10);

        $opname = $this->service->createDraft($warehouse->id, now()->toDateString());
        $item1 = $opname->items->firstWhere('product_id', $p1->id);
        $item1->update(['counted_qty' => 8]);

        $this->service->post($opname);
        $this->assertSame(1, $p1->stockMovements()->where('type', StockMovementType::Opname->value)->count());

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Stock opname ini sudah diposting.');

        $this->service->post($opname);

        $this->assertSame(1, $p1->stockMovements()->where('type', StockMovementType::Opname->value)->count());
    }

    public function test_penjualan_di_antara_draft_dan_post_membuat_system_qty_mengikuti_nilai_terkini_dan_stok_akhir_sesuai_counted_qty(): void
    {
        $warehouse = $this->makeWarehouse();
        $p1 = $this->makeProduct(10);

        $opname = $this->service->createDraft($warehouse->id, now()->toDateString());

        // Hitungan fisik menunjukkan ada 8 pcs
        $item1 = $opname->items->firstWhere('product_id', $p1->id);
        $item1->update(['counted_qty' => 8]);

        // Terjadi penjualan 3 pcs di antara draft dan posting
        $this->stock->issue($p1, $warehouse->id, 3, StockMovementType::Adjust, note: 'Penjualan offline');

        // Saat ini on_hand menjadi 7
        $this->assertSame(7, StockLevel::where('product_id', $p1->id)->where('warehouse_id', $warehouse->id)->value('on_hand'));

        // Posting opname
        $this->service->post($opname);

        // system_qty item diperbarui ke 7, counted_qty tetap 8, difference menjadi +1
        $item1->refresh();
        $this->assertSame(7, $item1->system_qty);
        $this->assertSame(8, $item1->counted_qty);
        $this->assertSame(1, $item1->difference);

        // Saldo akhir tetap sama dengan hasil hitung fisik (8)
        $this->assertSame(8, StockLevel::where('product_id', $p1->id)->where('warehouse_id', $warehouse->id)->value('on_hand'));
    }
}
