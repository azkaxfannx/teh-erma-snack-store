<?php

namespace Tests\Feature\Admin;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\UserRole;
use App\Filament\Widgets\LowStockWidget;
use App\Filament\Widgets\PendingOrdersWidget;
use App\Filament\Widgets\SalesChartWidget;
use App\Filament\Widgets\SalesStatsWidget;
use App\Models\Product;
use App\Models\User;
use App\Services\OrderService;
use App\Support\Money;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class DashboardWidgetsTest extends TestCase
{
    use RefreshDatabase;

    private User $admin;

    private User $owner;

    private User $produksi;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->admin = User::factory()->create();
        $this->owner = User::factory()->owner()->create();
        $this->produksi = User::factory()->produksi()->create();
    }

    public function test_sales_stats_widget_menampilkan_angka_penjualan_dan_perlu_dikemas(): void
    {
        $this->actingAs($this->admin);

        $product = $this->makeProduct(50, ['price' => 75000]);

        $order = app(OrderService::class)->createManual(
            [$product->id => 2], // 150.000
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Bambang',
                'phone' => '081234567801',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);
        $order->forceFill(['paid_at' => now()])->save();

        Livewire::test(SalesStatsWidget::class)
            ->assertSee('Penjualan hari ini')
            ->assertSee(Money::rupiah(150000))
            ->assertSee('Perlu dikemas')
            ->assertSee('1') // 1 pesanan perlu dikemas
            ->assertSee('Menunggu bayar')
            ->assertSee('Penjualan bulan ini');
    }

    public function test_low_stock_widget_menampilkan_produk_tanpa_baris_stok_dan_tidak_menampilkan_stok_aman(): void
    {
        $this->actingAs($this->admin);

        // Produk dengan stok aman: on_hand 30, min_stock 5
        $safeProduct = $this->makeProduct(30, [
            'name' => 'Keripik Tempe Aman',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        // Produk stok menipis: on_hand 3, min_stock 5
        $lowProduct = $this->makeProduct(3, [
            'name' => 'Kerupuk Ikan Menipis',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        // Produk belum punya baris stok (on_hand dianggap 0), min_stock 5
        $noStockProduct = Product::factory()->create([
            'name' => 'Basreng Tanpa Stok',
            'min_stock' => 5,
            'is_active' => true,
        ]);

        Livewire::test(LowStockWidget::class)
            ->assertCanSeeTableRecords([$lowProduct, $noStockProduct])
            ->assertCanNotSeeTableRecords([$safeProduct]);
    }

    public function test_low_stock_widget_menampilkan_catatan_saat_allow_negative_aktif(): void
    {
        $this->actingAs($this->admin);

        Settings::set('stock.allow_negative', true);

        Livewire::test(LowStockWidget::class)
            ->assertSee('Stok belum diopname, angka bisa minus.');
    }

    public function test_hak_akses_widget_berdasarkan_peran(): void
    {
        // Produksi
        $this->actingAs($this->produksi);
        $this->assertFalse(SalesStatsWidget::canView());
        $this->assertFalse(SalesChartWidget::canView());
        $this->assertFalse(PendingOrdersWidget::canView());
        $this->assertTrue(LowStockWidget::canView());

        // Admin
        $this->actingAs($this->admin);
        $this->assertTrue(SalesStatsWidget::canView());
        $this->assertTrue(SalesChartWidget::canView());
        $this->assertTrue(PendingOrdersWidget::canView());
        $this->assertTrue(LowStockWidget::canView());

        // Owner
        $this->actingAs($this->owner);
        $this->assertTrue(SalesStatsWidget::canView());
        $this->assertTrue(SalesChartWidget::canView());
        $this->assertTrue(PendingOrdersWidget::canView());
        $this->assertTrue(LowStockWidget::canView());
    }

    public function test_pending_orders_widget_menampilkan_pesanan_paid_dan_processing_urut_lama_ke_baru(): void
    {
        $this->actingAs($this->admin);

        $product = $this->makeProduct(50, ['price' => 30000]);

        // Pesanan 1 (lama, Paid)
        $order1 = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Pesanan Pertama',
                'phone' => '081234567802',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order1, PaymentMethod::Cash);
        $order1->forceFill(['paid_at' => now()->subHours(3)])->save();

        // Pesanan 2 (baru, Processing)
        $order2 = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Pesanan Kedua',
                'phone' => '081234567803',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order2, PaymentMethod::Cash);
        app(OrderService::class)->markProcessing($order2);
        $order2->forceFill(['paid_at' => now()->subHour()])->save();

        // Pesanan 3 (Selesai, tidak boleh muncul)
        $order3 = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Pesanan Selesai',
                'phone' => '081234567804',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order3, PaymentMethod::Cash);
        app(OrderService::class)->markShipped($order3, 'RESI999');
        app(OrderService::class)->markCompleted($order3);
        $order3->forceFill(['paid_at' => now()->subHours(5)])->save();

        Livewire::test(PendingOrdersWidget::class)
            ->assertCanSeeTableRecords([$order1, $order2])
            ->assertCanNotSeeTableRecords([$order3]);
    }
}
