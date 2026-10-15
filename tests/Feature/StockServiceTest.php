<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockLot;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class StockServiceTest extends TestCase
{
    use RefreshDatabase;

    private StockService $stock;

    protected function setUp(): void
    {
        parent::setUp();
        $this->stock = app(StockService::class);
        Settings::set('stock.allow_negative', false);
    }

    private function orderFor(Product $product, int $qty): Order
    {
        $order = Order::query()->create([
            'code' => 'TES-UJI-'.fake()->unique()->numerify('####'),
            'status' => OrderStatus::PendingPayment,
            'customer_name' => 'Uji',
            'warehouse_id' => Warehouse::default()->id,
        ]);
        OrderItem::query()->create([
            'order_id' => $order->id, 'product_id' => $product->id, 'sku' => $product->sku, 'name' => $product->name,
            'price' => 10000, 'qty' => $qty, 'line_total' => 10000 * $qty,
        ]);

        return $order;
    }

    private function level(Product $product): StockLevel
    {
        return StockLevel::query()->where('product_id', $product->id)->firstOrFail();
    }

    public function test_reservasi_mengurangi_stok_tersedia_dan_idempoten(): void
    {
        $product = $this->makeProduct(10);
        $order = $this->orderFor($product, 3);

        $this->stock->reserve($order);
        $this->stock->reserve($order);

        $this->assertSame(10, $this->level($product)->on_hand);
        $this->assertSame(3, $this->level($product)->reserved);
        $this->assertSame(7, $this->stock->available($product->id));
        $this->assertSame(1, $product->stockMovements()->where('type', StockMovementType::Reserve->value)->count());
    }

    public function test_reservasi_ditolak_kalau_stok_kurang(): void
    {
        $product = $this->makeProduct(2);
        $order = $this->orderFor($product, 3);

        $this->expectException(InsufficientStockException::class);
        $this->stock->reserve($order);
    }

    public function test_reservasi_boleh_minus_kalau_pengaturan_mengizinkan(): void
    {
        Settings::set('stock.allow_negative', true);
        $product = $this->makeProduct(0);
        $order = $this->orderFor($product, 2);

        $this->stock->reserve($order);

        $this->assertSame(2, $this->level($product)->reserved);
    }

    public function test_commit_sesudah_reservasi_mengurangi_fisik_dan_reservasi_sekali_saja(): void
    {
        $product = $this->makeProduct(10);
        $order = $this->orderFor($product, 4);
        $this->stock->reserve($order);

        $this->assertFalse($this->stock->commit($order));
        $this->stock->commit($order);

        $level = $this->level($product);
        $this->assertSame(6, $level->on_hand);
        $this->assertSame(0, $level->reserved);
        $this->assertSame(1, $product->stockMovements()->where('type', StockMovementType::Sale->value)->count());
    }

    public function test_lepas_reservasi_mengembalikan_stok_dan_tidak_berlaku_sesudah_commit(): void
    {
        $product = $this->makeProduct(10);
        $order = $this->orderFor($product, 4);
        $this->stock->reserve($order);
        $this->stock->release($order);
        $this->assertSame(10, $this->stock->available($product->id));

        $order2 = $this->orderFor($product, 2);
        $this->stock->reserve($order2);
        $this->stock->commit($order2);
        $this->stock->release($order2);
        $this->assertSame(8, $this->level($product)->on_hand);
        $this->assertSame(0, $this->level($product)->reserved);
    }

    public function test_bayar_telat_sesudah_reservasi_dilepas_tetap_mengeluarkan_stok_dan_melapor_minus(): void
    {
        $product = $this->makeProduct(1);
        $order = $this->orderFor($product, 1);
        $this->stock->reserve($order);
        $this->stock->release($order);

        // orang lain membeli kantong terakhir
        $other = $this->orderFor($product, 1);
        $this->stock->reserve($other);
        $this->stock->commit($other);

        $this->assertTrue($this->stock->commit($order));
        $this->assertSame(-1, $this->level($product)->on_hand);
    }

    public function test_fefo_mengambil_lot_yang_paling_cepat_kedaluwarsa(): void
    {
        $warehouse = $this->makeWarehouse();
        $product = Product::factory()->create();
        $this->stock->receive($product, $warehouse->id, 5, StockMovementType::Production, ['lot_code' => 'B', 'expires_at' => now()->addDays(60)->toDateString()]);
        $this->stock->receive($product, $warehouse->id, 5, StockMovementType::Production, ['lot_code' => 'A', 'expires_at' => now()->addDays(10)->toDateString()]);

        $order = $this->orderFor($product, 7);
        $this->stock->reserve($order);
        $this->stock->commit($order);

        $this->assertSame(0, StockLot::query()->where('lot_code', 'A')->value('qty_remaining'));
        $this->assertSame(3, StockLot::query()->where('lot_code', 'B')->value('qty_remaining'));
    }

    public function test_samakan_stok_dengan_hitungan_fisik(): void
    {
        $product = $this->makeProduct(10);
        $movement = $this->stock->setOnHand($product, Warehouse::default()->id, 7, StockMovementType::Opname, note: 'opname');

        $this->assertSame(-3, $movement->on_hand_change);
        $this->assertSame(7, $this->level($product)->on_hand);
        $this->assertNull($this->stock->setOnHand($product, Warehouse::default()->id, 7));
    }

    public function test_mutasi_antar_lokasi(): void
    {
        $product = $this->makeProduct(10);
        $other = Warehouse::factory()->create();

        $this->stock->transfer($product, Warehouse::default()->id, $other->id, 4);

        $this->assertSame(6, $this->stock->available($product->id, Warehouse::default()->id));
        $this->assertSame(4, $this->stock->available($product->id, $other->id));
    }
}
