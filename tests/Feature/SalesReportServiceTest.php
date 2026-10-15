<?php

namespace Tests\Feature;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Models\Order;
use App\Models\OrderItem;
use App\Models\User;
use App\Services\OrderService;
use App\Services\SalesReportService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Carbon;
use Tests\TestCase;

class SalesReportServiceTest extends TestCase
{
    use RefreshDatabase;

    private SalesReportService $service;

    private User $admin;

    protected function setUp(): void
    {
        parent::setUp();
        $this->service = app(SalesReportService::class);
        $this->admin = User::factory()->create();
    }

    public function test_pesanan_masuk_ke_tanggal_masing_masing_menurut_paid_at(): void
    {
        $product = $this->makeProduct(50, ['price' => 20000]);

        // Pesanan kemarin
        $orderKemarin = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Budi',
                'phone' => '081234567890',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderKemarin, PaymentMethod::Cash);
        $orderKemarin->forceFill(['paid_at' => now()->subDay()->setTime(10, 0)])->save();

        // Pesanan hari ini
        $orderHariIni = app(OrderService::class)->createManual(
            [$product->id => 3],
            [
                'channel' => OrderChannel::Web->value,
                'name' => 'Siti',
                'phone' => '081234567891',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderHariIni, PaymentMethod::BankTransfer);
        $orderHariIni->forceFill(['paid_at' => now()->setTime(11, 0)])->save();

        // Laporan hari kemarin saja
        $summaryKemarin = $this->service->summary(now()->subDay(), now()->subDay());
        $this->assertSame(1, $summaryKemarin['orders_count']);
        $this->assertSame(2, $summaryKemarin['pcs']);
        $this->assertSame(40000, $summaryKemarin['omzet']);

        // Laporan hari ini saja
        $summaryHariIni = $this->service->summary(now(), now());
        $this->assertSame(1, $summaryHariIni['orders_count']);
        $this->assertSame(3, $summaryHariIni['pcs']);
        $this->assertSame(60000, $summaryHariIni['omzet']);

        // Rentang kemarin sampai hari ini
        $summaryRentang = $this->service->summary(now()->subDay(), now());
        $this->assertSame(2, $summaryRentang['orders_count']);
        $this->assertSame(5, $summaryRentang['pcs']);
        $this->assertSame(100000, $summaryRentang['omzet']);
    }

    public function test_pesanan_pending_cancelled_dan_returned_tidak_dihitung(): void
    {
        $product = $this->makeProduct(50, ['price' => 15000]);

        // Pesanan Pending (belum bayar)
        $orderPending = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Pending User',
                'phone' => '081234567892',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        $orderPending->forceFill(['paid_at' => now()])->save();

        // Pesanan Batal
        $orderCancelled = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Cancel User',
                'phone' => '081234567893',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderCancelled, PaymentMethod::Cash);
        app(OrderService::class)->cancel($orderCancelled, 'Uji batal');
        $orderCancelled->forceFill(['paid_at' => now()])->save();

        // Pesanan Retur
        $orderReturned = app(OrderService::class)->createManual(
            [$product->id => 3],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Return User',
                'phone' => '081234567894',
                'fulfillment' => Fulfillment::Delivery->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderReturned, PaymentMethod::Cash);
        app(OrderService::class)->markShipped($orderReturned, 'RESI123');
        app(OrderService::class)->markCompleted($orderReturned);
        app(OrderService::class)->markReturned($orderReturned, 'Barang rusak', true);
        $orderReturned->forceFill(['paid_at' => now()])->save();

        // Hanya pesanan Paid biasa yang dihitung
        $orderPaid = app(OrderService::class)->createManual(
            [$product->id => 4],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Valid User',
                'phone' => '081234567895',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderPaid, PaymentMethod::Cash);
        $orderPaid->forceFill(['paid_at' => now()])->save();

        $summary = $this->service->summary(now(), now());
        $this->assertSame(1, $summary['orders_count']);
        $this->assertSame(4, $summary['pcs']);
        $this->assertSame(60000, $summary['omzet']);
    }

    public function test_ongkir_tidak_masuk_omzet_dan_diskon_mengurangi_omzet(): void
    {
        $product = $this->makeProduct(50, ['price' => 50000]);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2], // subtotal 100000
            [
                'channel' => OrderChannel::Web->value,
                'name' => 'Diskon User',
                'phone' => '081234567896',
                'fulfillment' => Fulfillment::Delivery->value,
                'shipping_cost' => 15000,
                'discount' => 10000,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::BankTransfer);
        $order->forceFill(['paid_at' => now()])->save();

        $summary = $this->service->summary(now(), now());

        // subtotal 100000 - discount 10000 = 90000
        $this->assertSame(90000, $summary['omzet']);
        $this->assertSame(15000, $summary['shipping_cost']);
        $this->assertSame(1, $summary['orders_count']);
        $this->assertSame(2, $summary['pcs']);
        $this->assertSame(90000, $summary['average_order_value']);
    }

    public function test_hpp_dan_laba_kotor_benar_serta_pcs_tanpa_hpp_terhitung(): void
    {
        $productWithCost = $this->makeProduct(50, ['price' => 30000]);
        $productWithoutCost = $this->makeProduct(50, ['price' => 20000]);

        $order = app(OrderService::class)->createManual(
            [
                $productWithCost->id => 2,
                $productWithoutCost->id => 1,
            ],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'HPP Test',
                'phone' => '081234567897',
                'fulfillment' => Fulfillment::Pickup->value,
                'discount' => 0,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);
        $order->forceFill(['paid_at' => now()])->save();

        // Atur cost_price eksplisit di order_items
        $itemWithCost = $order->items()->where('product_id', $productWithCost->id)->first();
        $itemWithCost->forceFill(['cost_price' => 18000])->save();

        $itemWithoutCost = $order->items()->where('product_id', $productWithoutCost->id)->first();
        $itemWithoutCost->forceFill(['cost_price' => null])->save();

        $summary = $this->service->summary(now(), now());

        // Total pcs = 3. Baris dengan HPP: qty 2 x 18000 = 36000.
        // Omzet dari baris ber-HPP = 2 x 30000 = 60000.
        // Laba kotor = 60000 - 36000 = 24000.
        // Pcs tanpa HPP = 1.
        $this->assertSame(3, $summary['pcs']);
        $this->assertSame(36000, $summary['hpp']);
        $this->assertSame(24000, $summary['laba_kotor']);
        $this->assertSame(1, $summary['pcs_without_cost']);

        // Uji byProduct
        $byProduct = $this->service->byProduct(now(), now());
        $this->assertCount(2, $byProduct);

        $row1 = $byProduct->firstWhere('product_id', $productWithCost->id);
        $this->assertSame(60000, $row1['omzet']);
        $this->assertSame(36000, $row1['hpp']);
        $this->assertSame(24000, $row1['laba_kotor']);
        $this->assertSame(0, $row1['pcs_without_cost']);

        $row2 = $byProduct->firstWhere('product_id', $productWithoutCost->id);
        $this->assertSame(20000, $row2['omzet']);
        $this->assertSame(0, $row2['hpp']);
        $this->assertSame(1, $row2['pcs_without_cost']);
    }

    public function test_daily_mengisi_nol_untuk_hari_tanpa_penjualan(): void
    {
        $product = $this->makeProduct(50, ['price' => 25000]);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Daily Test',
                'phone' => '081234567898',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);

        // Diset 2 hari lalu
        $twoDaysAgo = now()->subDays(2)->setTime(12, 0);
        $order->forceFill(['paid_at' => $twoDaysAgo])->save();

        $from = now()->subDays(3);
        $until = now();

        $daily = $this->service->daily($from, $until);

        // Ada 4 hari
        $this->assertCount(4, $daily);
        $this->assertSame(0, $daily[$from->format('Y-m-d')]);
        $this->assertSame(50000, $daily[$twoDaysAgo->format('Y-m-d')]);
        $this->assertSame(0, $daily[now()->subDay()->format('Y-m-d')]);
        $this->assertSame(0, $daily[now()->format('Y-m-d')]);
    }

    public function test_filter_saluran_bekerja(): void
    {
        $product = $this->makeProduct(50, ['price' => 10000]);

        // Pesanan Web
        $orderWeb = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::Web->value,
                'name' => 'Web Customer',
                'phone' => '081234567899',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderWeb, PaymentMethod::BankTransfer);
        $orderWeb->forceFill(['paid_at' => now()])->save();

        // Pesanan POS
        $orderPos = app(OrderService::class)->createManual(
            [$product->id => 5],
            [
                'channel' => OrderChannel::Pos->value,
                'name' => 'POS Customer',
                'phone' => '081234567800',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderPos, PaymentMethod::Cash);
        $orderPos->forceFill(['paid_at' => now()])->save();

        // Filter Web
        $summaryWeb = $this->service->summary(now(), now(), OrderChannel::Web);
        $this->assertSame(1, $summaryWeb['orders_count']);
        $this->assertSame(20000, $summaryWeb['omzet']);

        // Filter POS
        $summaryPos = $this->service->summary(now(), now(), 'pos');
        $this->assertSame(1, $summaryPos['orders_count']);
        $this->assertSame(50000, $summaryPos['omzet']);

        // Semua saluran
        $summaryAll = $this->service->summary(now(), now());
        $this->assertSame(2, $summaryAll['orders_count']);
        $this->assertSame(70000, $summaryAll['omzet']);

        // Uji byChannel
        $byChannel = $this->service->byChannel(now(), now());
        $this->assertCount(2, $byChannel);
        $posRow = $byChannel->firstWhere('channel', OrderChannel::Pos->value);
        $this->assertSame(50000, $posRow['omzet']);
        $webRow = $byChannel->firstWhere('channel', OrderChannel::Web->value);
        $this->assertSame(20000, $webRow['omzet']);
    }
}
