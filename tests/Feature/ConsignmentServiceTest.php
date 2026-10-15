<?php

namespace Tests\Feature;

use App\Enums\StockMovementType;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Models\Customer;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Services\ConsignmentService;
use App\Services\StockService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class ConsignmentServiceTest extends TestCase
{
    use RefreshDatabase;

    private Warehouse $warehouse;

    private Customer $customer;

    private Product $product;

    private CashAccount $cashAccount;

    protected function setUp(): void
    {
        parent::setUp();

        $this->warehouse = $this->makeWarehouse();
        $this->customer = Customer::factory()->create(['name' => 'Warung Berkah']);
        $this->product = $this->makeProduct(20); // 20 pcs awal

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

    private function createConsignment(int $qty = 10, int $price = 15000): Consignment
    {
        $c = Consignment::query()->create([
            'code' => 'TJ-261016-01',
            'customer_id' => $this->customer->id,
            'warehouse_id' => $this->warehouse->id,
            'consigned_at' => now()->toDateString(),
            'due_at' => now()->addDays(7)->toDateString(),
            'status' => 'open',
        ]);

        $c->items()->create([
            'product_id' => $this->product->id,
            'qty_consigned' => $qty,
            'qty_sold' => 0,
            'qty_returned' => 0,
            'price' => $price,
        ]);

        return $c;
    }

    public function test_send_mengurangi_stok_dan_mencatat_mutasi_consignment_out(): void
    {
        $c = $this->createConsignment(10, 15000);
        $service = app(ConsignmentService::class);

        $service->send($c);

        $stock = app(StockService::class)->available($this->product->id, $this->warehouse->id);
        $this->assertEquals(10, $stock); // 20 - 10 = 10

        $movement = StockMovement::query()
            ->where('reference_type', $c->getMorphClass())
            ->where('reference_id', $c->id)
            ->first();

        $this->assertNotNull($movement);
        $this->assertEquals(StockMovementType::ConsignmentOut, $movement->type);
        $this->assertEquals(-10, $movement->on_hand_change);
        $this->assertEquals('open', $c->fresh()->status);
    }

    public function test_settle_sold_6_returned_4_dari_10_menambah_stok_4_dan_kas_masuk_6_kali_harga(): void
    {
        $c = $this->createConsignment(10, 15000);
        $service = app(ConsignmentService::class);
        $service->send($c);

        $item = $c->items->first();

        $tx = $service->settle(
            $c,
            [$item->id => ['sold' => 6, 'returned' => 4]],
            $this->cashAccount->id
        );

        $c->refresh();
        $item->refresh();

        $this->assertEquals('settled', $c->status);
        $this->assertEquals(6, $item->qty_sold);
        $this->assertEquals(4, $item->qty_returned);
        $this->assertEquals(0, $item->remaining());

        // Stok bertambah 4 dari retur (10 sisa + 4 = 14)
        $stock = app(StockService::class)->available($this->product->id, $this->warehouse->id);
        $this->assertEquals(14, $stock);

        // Ada mutasi consignment_return sebesar +4
        $returnMovement = StockMovement::query()
            ->where('reference_type', $c->getMorphClass())
            ->where('reference_id', $c->id)
            ->where('type', StockMovementType::ConsignmentReturn->value)
            ->first();

        $this->assertNotNull($returnMovement);
        $this->assertEquals(4, $returnMovement->on_hand_change);

        // Kas masuk = 6 x 15.000 = 90.000
        $this->assertNotNull($tx);
        $this->assertEquals('in', $tx->type);
        $this->assertEquals(90000, $tx->amount);
        $this->assertEquals($this->cashAccount->id, $tx->cash_account_id);
        $this->assertStringContainsString('Titip jual TJ-261016-01 Warung Berkah', $tx->description);
    }

    public function test_settle_dengan_jumlah_sold_dan_returned_tidak_sama_dengan_sisa_melempar_exception(): void
    {
        $c = $this->createConsignment(10, 15000);
        $service = app(ConsignmentService::class);
        $service->send($c);

        $item = $c->items->first();

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessageMatches('/harus sama dengan sisa/i');

        // Total 5 + 3 = 8 (padahal sisa 10)
        $service->settle(
            $c,
            [$item->id => ['sold' => 5, 'returned' => 3]],
            $this->cashAccount->id
        );

        // Pastikan tidak ada perubahan
        $c->refresh();
        $this->assertEquals('open', $c->status);
        $this->assertEquals(0, CashTransaction::query()->count());
    }

    public function test_settle_kedua_kali_melempar_exception_titip_jual_sudah_ditutup(): void
    {
        $c = $this->createConsignment(10, 15000);
        $service = app(ConsignmentService::class);
        $service->send($c);

        $item = $c->items->first();

        $service->settle(
            $c,
            [$item->id => ['sold' => 10, 'returned' => 0]],
            $this->cashAccount->id
        );

        $this->expectException(\InvalidArgumentException::class);
        $this->expectExceptionMessage('Titip jual ini sudah ditutup.');

        $service->settle(
            $c,
            [$item->id => ['sold' => 0, 'returned' => 0]],
            $this->cashAccount->id
        );
    }

    public function test_cancel_mengembalikan_semua_stok_ke_lokasi(): void
    {
        $c = $this->createConsignment(10, 15000);
        $service = app(ConsignmentService::class);
        $service->send($c);

        $this->assertEquals(10, app(StockService::class)->available($this->product->id, $this->warehouse->id));

        $service->cancel($c);

        $c->refresh();
        $this->assertEquals('cancelled', $c->status);

        // Stok kembali utuh ke 20
        $this->assertEquals(20, app(StockService::class)->available($this->product->id, $this->warehouse->id));

        $returnMovement = StockMovement::query()
            ->where('reference_type', $c->getMorphClass())
            ->where('reference_id', $c->id)
            ->where('type', StockMovementType::ConsignmentReturn->value)
            ->first();

        $this->assertNotNull($returnMovement);
        $this->assertEquals(10, $returnMovement->on_hand_change);
    }
}
