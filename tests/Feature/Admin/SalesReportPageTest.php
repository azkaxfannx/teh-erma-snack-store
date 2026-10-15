<?php

namespace Tests\Feature\Admin;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\PaymentMethod;
use App\Filament\Pages\SalesReport;
use App\Models\User;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Symfony\Component\HttpFoundation\StreamedResponse;
use Tests\TestCase;

class SalesReportPageTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    private User $admin;

    private User $produksi;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));

        $this->owner = User::factory()->owner()->create();
        $this->admin = User::factory()->create();
        $this->produksi = User::factory()->produksi()->create();
    }

    public function test_akses_halaman_laporan_owner_dan_admin_200_produksi_403(): void
    {
        $this->actingAs($this->owner)->get(SalesReport::getUrl())->assertStatus(200);
        $this->actingAs($this->admin)->get(SalesReport::getUrl())->assertStatus(200);
        $this->actingAs($this->produksi)->get(SalesReport::getUrl())->assertStatus(403);
    }

    public function test_tabel_per_produk_berisi_produk_yang_laku_dengan_pcs_benar(): void
    {
        $this->actingAs($this->admin);

        $product1 = $this->makeProduct(50, ['name' => 'Keripik Singkong Balado', 'price' => 15000]);
        $product2 = $this->makeProduct(50, ['name' => 'Kerupuk Tenggiri Super', 'price' => 25000]);

        $order = app(OrderService::class)->createManual(
            [
                $product1->id => 4,
                $product2->id => 2,
            ],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'name' => 'Pak Joko',
                'phone' => '081234567805',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::Cash);
        $order->forceFill(['paid_at' => now()])->save();

        Livewire::test(SalesReport::class)
            ->assertSee('Keripik Singkong Balado')
            ->assertSee('4') // 4 pcs
            ->assertSee('Kerupuk Tenggiri Super')
            ->assertSee('2'); // 2 pcs
    }

    public function test_download_csv_mengembalikan_header_nama_file_dan_data_pesanan_dalam_rentang(): void
    {
        $this->actingAs($this->admin);

        $product = $this->makeProduct(50, ['price' => 10000]);

        // Pesanan dalam rentang (hari ini)
        $orderDalam = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::Web->value,
                'name' => 'Pembeli Dalam Rentang',
                'phone' => '081234567806',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderDalam, PaymentMethod::BankTransfer);
        $orderDalam->forceFill(['paid_at' => now()])->save();

        // Pesanan di luar rentang (3 bulan lalu)
        $orderLuar = app(OrderService::class)->createManual(
            [$product->id => 3],
            [
                'channel' => OrderChannel::Web->value,
                'name' => 'Pembeli Luar Rentang',
                'phone' => '081234567807',
                'fulfillment' => Fulfillment::Pickup->value,
            ],
            $this->admin->id
        );
        app(OrderService::class)->confirmManualPayment($orderLuar, PaymentMethod::BankTransfer);
        $orderLuar->forceFill(['paid_at' => now()->subMonths(3)])->save();

        $from = now()->startOfMonth()->toDateString();
        $until = now()->toDateString();
        $expectedFilename = sprintf('penjualan-%s-%s.csv', $from, $until);

        $test = Livewire::test(SalesReport::class)
            ->set('from', $from)
            ->set('until', $until);

        /** @var StreamedResponse $response */
        $response = $test->instance()->exportCsv();

        $this->assertInstanceOf(StreamedResponse::class, $response);
        $this->assertStringContainsString('text/csv', (string) $response->headers->get('Content-Type'));
        $this->assertStringContainsString($expectedFilename, (string) $response->headers->get('Content-Disposition'));

        // Tangkap isi CSV
        ob_start();
        $response->sendContent();
        $content = ob_get_clean();

        // Verifikasi BOM UTF-8
        $this->assertStringStartsWith("\xEF\xBB\xBF", $content);

        // Header kolom CSV
        $this->assertStringContainsString('Kode', $content);
        $this->assertStringContainsString('Tanggal Bayar', $content);
        $this->assertStringContainsString('Saluran;Pelanggan;Subtotal;Diskon;Ongkir;Total;Status', $content);

        // Kode pesanan dalam rentang ada, luar rentang TIDAK ada
        $this->assertStringContainsString($orderDalam->code, $content);
        $this->assertStringNotContainsString($orderLuar->code, $content);
    }
}
