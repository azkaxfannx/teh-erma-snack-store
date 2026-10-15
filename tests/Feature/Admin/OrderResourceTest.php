<?php

namespace Tests\Feature\Admin;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Orders\Pages\CreateOrder;
use App\Filament\Resources\Orders\Pages\ListOrders;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\Payment;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\OrderService;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class OrderResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_list_pesanan_200_untuk_owner_admin_dan_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(OrderResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(OrderResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(OrderResource::getUrl('index'))->assertStatus(200);
    }

    public function test_produksi_403_di_halaman_create_dan_visibilitas_action_di_view(): void
    {
        $produksi = User::factory()->produksi()->create();
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        // Produksi 403 di halaman create
        $this->actingAs($produksi)->get(OrderResource::getUrl('create'))->assertStatus(403);

        // Buat pesanan Paid
        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Agus',
                'phone' => '081234567890',
                'fulfillment' => Fulfillment::Delivery->value,
                'address_line' => 'Jl. Melati 1',
                'city' => 'Cilacap',
            ],
            $admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::BankTransfer);
        $order->refresh();
        $this->assertEquals(OrderStatus::Paid, $order->status);

        // Produksi melihat Kemas pada pesanan Paid, tetapi TIDAK melihat Batalkan dan Konfirmasi bayar
        $this->actingAs($produksi);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->assertActionVisible(TestAction::make('markProcessing'))
            ->assertActionHidden(TestAction::make('cancel'))
            ->assertActionHidden(TestAction::make('confirmPayment'));
    }

    public function test_create_pesanan_manual_lewat_livewire(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $this->actingAs($admin);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Budi Santoso',
                'phone' => '0812-3456-7890',
                'items' => [
                    ['product_id' => $product->id, 'qty' => 2],
                ],
                'fulfillment' => Fulfillment::Delivery->value,
                'address_line' => 'Jl. Kenanga 12',
                'city' => 'Cilacap',
                'courier_name' => 'JNE',
                'courier_service' => 'REG',
                'shipping_cost' => 10000,
                'discount' => 2000,
            ])
            ->call('create')
            ->assertHasNoFormErrors()
            ->assertNotified();

        $order = Order::query()->where('customer_phone', '6281234567890')->first();
        $this->assertNotNull($order);
        $this->assertEquals('Budi Santoso', $order->customer_name);
        $this->assertEquals(OrderStatus::PendingPayment, $order->status);

        // Cek total dan items
        $this->assertCount(1, $order->items);
        $this->assertEquals(2, $order->items->first()->qty);
        $this->assertEquals(10000, $order->shipping_cost);
        $this->assertEquals(2000, $order->discount);
        $this->assertEquals(($product->price * 2) - 2000 + 10000, $order->total);

        // Stok ter-reservasi
        $level = StockLevel::query()->where('product_id', $product->id)->first();
        $this->assertEquals(2, $level->reserved);
    }

    public function test_create_ditolak_saat_stok_kurang_dan_allow_negative_false(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(2);
        Settings::set('stock.allow_negative', false);

        $this->actingAs($admin);

        Livewire::test(CreateOrder::class)
            ->fillForm([
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Kurang Stok',
                'phone' => '0812-9999-8888',
                'items' => [
                    ['product_id' => $product->id, 'qty' => 5],
                ],
                'fulfillment' => Fulfillment::Pickup->value,
            ])
            ->call('create')
            ->assertNotified();

        $this->assertDatabaseMissing('orders', [
            'customer_name' => 'Kurang Stok',
        ]);
    }

    public function test_alur_penuh_view_order_konfirmasi_bayar_kemas_kirim_selesai(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Hendra',
                'phone' => '081234567890',
                'address_line' => 'Jl. Dahlia No. 4',
                'city' => 'Cilacap',
                'courier_name' => 'JNE',
            ],
            $admin->id
        );

        $this->actingAs($admin);

        // 1. Konfirmasi bayar
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('confirmPayment'), [
                'method' => PaymentMethod::BankTransfer->value,
                'note' => 'Transfer via BCA',
            ])
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Paid, $order->status);
        $this->assertNotNull($order->paidPayment());
        $this->assertEquals(PaymentStatus::Paid, $order->paidPayment()->status);

        // 2. Kemas
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('markProcessing'))
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Processing, $order->status);
        $this->assertNotNull($order->processed_at);

        // 3. Kirim dengan resi
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('markShipped'), [
                'tracking_number' => 'JNEREG123456789',
                'courier_name' => 'JNE',
                'courier_service' => 'REG',
            ])
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Shipped, $order->status);
        $this->assertEquals('JNEREG123456789', $order->tracking_number);
        $this->assertNotNull($order->shipped_at);

        // 4. Selesai
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('markCompleted'))
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Completed, $order->status);
        $this->assertNotNull($order->completed_at);
    }

    public function test_batalkan_pesanan_belum_dibayar_melepas_reservasi_stok(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 3],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Pickup->value,
                'name' => 'Joko',
                'phone' => '081234567890',
            ],
            $admin->id
        );

        $level = StockLevel::query()->where('product_id', $product->id)->first();
        $this->assertEquals(3, $level->reserved);

        $this->actingAs($admin);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('cancel'), [
                'reason' => 'Salah pesan',
            ])
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Cancelled, $order->status);
        $this->assertEquals('Salah pesan', $order->cancel_reason);

        // Reservasi dilepas
        $level->refresh();
        $this->assertEquals(0, $level->reserved);
    }

    public function test_batalkan_pesanan_sudah_dibayar_lalu_tandai_dana_dikembalikan(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Pickup->value,
                'name' => 'Luki',
                'phone' => '081234567890',
            ],
            $admin->id
        );

        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);
        $order->refresh();
        $this->assertEquals(OrderStatus::Paid, $order->status);

        $this->actingAs($admin);

        // Batalkan
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('cancel'), [
                'reason' => 'Pembeli batal datang',
            ])
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Cancelled, $order->status);

        // Tandai dana dikembalikan
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('markRefunded'), [
                'note' => 'Uang tunai dikembalikan langsung',
            ])
            ->assertNotified();

        $payment = $order->paidPayment();
        $this->assertNull($payment); // paidPayment hanya cari status Paid
        $refundedPayment = $order->payments()->where('status', PaymentStatus::Refunded)->first();
        $this->assertNotNull($refundedPayment);
        $this->assertEquals('Uang tunai dikembalikan langsung', $refundedPayment->notes);
    }

    public function test_retur_dengan_restock_menambah_on_hand(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Maya',
                'phone' => '081234567890',
                'address_line' => 'Jl. Flamboyan',
                'city' => 'Cilacap',
            ],
            $admin->id
        );

        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::BankTransfer);
        app(OrderService::class)->markShipped($order, 'RESI-TEST');

        $level = StockLevel::query()->where('product_id', $product->id)->first();
        $onHandBefore = $level->on_hand;

        $this->actingAs($admin);

        // Retur dengan restock true
        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('markReturned'), [
                'reason' => 'Kemasan utuh tapi salah alamat',
                'restock' => true,
            ])
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Returned, $order->status);

        $level->refresh();
        $this->assertEquals($onHandBefore + 2, $level->on_hand);

        // Buat order kedua untuk uji restock false
        $order2 = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Maya 2',
                'phone' => '081234567891',
                'address_line' => 'Jl. Flamboyan 2',
                'city' => 'Cilacap',
            ],
            $admin->id
        );
        app(OrderService::class)->confirmManualPayment($order2, PaymentMethod::BankTransfer);
        app(OrderService::class)->markShipped($order2, 'RESI-TEST-2');

        $level->refresh();
        $onHandBefore2 = $level->on_hand;

        // Retur dengan restock false
        Livewire::test(ViewOrder::class, ['record' => $order2->id])
            ->callAction(TestAction::make('markReturned'), [
                'reason' => 'Barang rusak di jalan',
                'restock' => false,
            ])
            ->assertNotified();

        $level->refresh();
        $this->assertEquals($onHandBefore2, $level->on_hand);
    }

    public function test_cek_status_midtrans_di_view_order_dengan_settlement(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Nugroho', 'phone' => '081234567890'],
            $admin->id
        );

        Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::MidtransSnap,
            'reference' => 'MID-TEST-ORD-001',
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
        ]);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'gross_amount' => (string) $order->total,
                'payment_type' => 'bank_transfer',
            ]),
        ]);

        $this->actingAs($admin);

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('syncMidtrans'))
            ->assertNotified();

        $order->refresh();
        $this->assertEquals(OrderStatus::Paid, $order->status);
    }

    public function test_tab_perlu_dikemas_hanya_berisi_pesanan_paid(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $orderPending = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Pesanan Belum Bayar', 'phone' => '081234567891'],
            $admin->id
        );

        $orderPaid = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Pesanan Sudah Bayar', 'phone' => '081234567892'],
            $admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderPaid, PaymentMethod::BankTransfer);

        $this->actingAs($admin);

        Livewire::test(ListOrders::class)
            ->set('activeTab', 'Perlu dikemas')
            ->assertCanSeeTableRecords([$orderPaid])
            ->assertCanNotSeeTableRecords([$orderPending]);
    }

    public function test_pencarian_nomor_hp_dengan_awalan_08_menemukan_nomor_62(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $orderTarget = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Target Search', 'phone' => '085292812328'],
            $admin->id
        );

        $orderOther = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Orang Lain', 'phone' => '087711223344'],
            $admin->id
        );

        $this->actingAs($admin);

        Livewire::test(ListOrders::class)
            ->searchTable('085292812328')
            ->assertCanSeeTableRecords([$orderTarget])
            ->assertCanNotSeeTableRecords([$orderOther]);
    }

    public function test_nilai_kolom_total_dan_latest_payment_status_dicek(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            ['name' => 'Cek Kolom', 'phone' => '081234567890'],
            $admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);
        $order->refresh();

        $this->actingAs($admin);

        Livewire::test(ListOrders::class)
            ->assertTableColumnStateSet('total', $order->total, $order)
            ->assertTableColumnStateSet('latestPayment.status', PaymentStatus::Paid, $order);
    }
}
