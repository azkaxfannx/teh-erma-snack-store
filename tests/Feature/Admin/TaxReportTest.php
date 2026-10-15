<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Filament\Pages\TaxReport;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Order;
use App\Models\TaxPayment;
use App\Models\User;
use App\Support\Settings;
use Carbon\Carbon;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class TaxReportTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        Settings::flush();
    }

    public function test_akses_halaman_200_untuk_owner_dan_admin_403_untuk_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(TaxReport::getUrl())->assertStatus(200);
        $this->actingAs($admin)->get(TaxReport::getUrl())->assertStatus(200);

        // Produksi 403 di laporan pajak, 200 di kategori produk
        $this->actingAs($produksi)->get(TaxReport::getUrl())->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_tabel_menampilkan_bulan_dan_omzet(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $now = now();
        $year = (int) $now->year;
        $month = (int) $now->month;

        // Buat pesanan bulan berjalan
        Order::query()->create([
            'code' => 'TES-TAX-01',
            'channel' => 'web',
            'status' => OrderStatus::Paid,
            'fulfillment' => 'delivery',
            'customer_name' => 'Pelanggan Tax',
            'customer_phone' => '628123456789',
            'subtotal' => 500000,
            'discount' => 50000,
            'shipping_cost' => 15000,
            'total' => 465000,
            'paid_at' => Carbon::create($year, $month, 5, 12, 0, 0),
        ]);

        $test = Livewire::test(TaxReport::class);

        // Pastikan tabel dapat dirender tanpa error dan memuat teks penjelasan
        $test->assertSee('Hitungan bantu PPh final UMKM');
    }

    public function test_action_catat_pembayaran_pajak_berhasil(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $now = now();
        $year = (int) $now->year;
        $month = (int) $now->month;

        Settings::set('tax.exempt_threshold', 1000000);
        Settings::set('tax.rate_percent', 0.5);

        // Buat omzet 1.500.000 di bulan ini
        Order::query()->create([
            'code' => 'TES-TAX-02',
            'channel' => 'web',
            'status' => OrderStatus::Paid,
            'fulfillment' => 'delivery',
            'customer_name' => 'Pelanggan Tax 2',
            'customer_phone' => '628123456789',
            'subtotal' => 1500000,
            'discount' => 0,
            'shipping_cost' => 0,
            'total' => 1500000,
            'paid_at' => Carbon::create($year, $month, 2, 10, 0, 0),
        ]);

        $virtualId = $year * 100 + $month;

        Livewire::test(TaxReport::class)
            ->callTableAction('recordPayment', (string) $virtualId, [
                'paid_at' => '2026-10-15',
                'receipt_number' => 'NTPN-88776655',
                'notes' => 'Lunas via Teller',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertDatabaseHas('tax_payments', [
            'year' => $year,
            'month' => $month,
            'gross_revenue' => 1500000,
            'taxable_base' => 500000,
            'tax_amount' => 2500,
            'paid_at' => '2026-10-15 00:00:00',
            'receipt_number' => 'NTPN-88776655',
        ]);
    }
}
