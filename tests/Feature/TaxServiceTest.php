<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Models\Consignment;
use App\Models\Customer;
use App\Models\Order;
use App\Models\TaxPayment;
use App\Models\Warehouse;
use App\Services\TaxService;
use App\Support\Settings;
use Carbon\Carbon;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class TaxServiceTest extends TestCase
{
    use RefreshDatabase;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::flush();
    }

    private function createOrder(
        int $year,
        int $month,
        int $day,
        int $subtotal,
        int $discount = 0,
        int $shipping = 15000,
        OrderStatus $status = OrderStatus::Paid
    ): Order {
        $this->seq++;
        $paidAt = Carbon::create($year, $month, $day, 10, 0, 0);

        return Order::query()->create([
            'code' => 'TES-TAX-'.str_pad((string) $this->seq, 3, '0', STR_PAD_LEFT),
            'channel' => 'web',
            'status' => $status,
            'fulfillment' => 'delivery',
            'customer_name' => 'Pelanggan Tax',
            'customer_phone' => '628123456789',
            'subtotal' => $subtotal,
            'discount' => $discount,
            'shipping_cost' => $shipping,
            'total' => $subtotal - $discount + $shipping,
            'paid_at' => $status === OrderStatus::Cancelled ? null : $paidAt,
        ]);
    }

    public function test_omzet_bulan_dihitung_tanpa_ongkir_dan_tanpa_pesanan_batal(): void
    {
        $service = app(TaxService::class);

        // Pesanan 1 lunas di Jan 2026: subtotal 100k, diskon 10k, ongkir 15k -> omzet = 90k
        $this->createOrder(2026, 1, 5, 100000, 10000, 15000, OrderStatus::Paid);

        // Pesanan 2 selesai di Jan 2026: subtotal 50k, diskon 0, ongkir 10k -> omzet = 50k
        $this->createOrder(2026, 1, 10, 50000, 0, 10000, OrderStatus::Completed);

        // Pesanan 3 batal di Jan 2026: tidak boleh dihitung
        $this->createOrder(2026, 1, 12, 80000, 0, 10000, OrderStatus::Cancelled);

        // Pesanan 4 lunas tapi di Feb 2026: tidak boleh masuk Jan
        $this->createOrder(2026, 2, 2, 200000, 0, 10000, OrderStatus::Paid);

        $summaryJan = $service->summary(2026, 1);

        $this->assertEquals(140000, $summaryJan['gross_revenue']); // 90k + 50k
        $this->assertEquals(0, $summaryJan['ytd_before']);
    }

    public function test_omzet_menyertakan_titip_jual_yang_settle_di_bulan_itu(): void
    {
        $service = app(TaxService::class);
        $wh = $this->makeWarehouse();
        $cust = Customer::factory()->create();
        $account = CashAccount::query()->create([
            'name' => 'Kas',
            'type' => 'cash',
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $consignment = Consignment::query()->create([
            'code' => 'TJ-2601-01',
            'customer_id' => $cust->id,
            'warehouse_id' => $wh->id,
            'consigned_at' => '2026-01-01',
            'status' => 'settled',
        ]);

        CashTransaction::query()->create([
            'cash_account_id' => $account->id,
            'type' => 'in',
            'amount' => 60000,
            'occurred_at' => '2026-01-15',
            'description' => 'Titip jual TJ-2601-01',
            'reference_type' => $consignment->getMorphClass(),
            'reference_id' => $consignment->id,
        ]);

        $summaryJan = $service->summary(2026, 1);
        $this->assertEquals(60000, $summaryJan['gross_revenue']);
    }

    public function test_perhitungan_pajak_dengan_batas_bebas_dan_kumulatif(): void
    {
        $service = app(TaxService::class);

        // Set threshold ke 1.000.000 dan rate 0.5%
        Settings::set('tax.exempt_threshold', 1000000);
        Settings::set('tax.rate_percent', 0.5);

        // Bulan 1 (Jan): omzet 600.000 -> kumulatif 600.000 <= 1.000.000 -> dasar pajak 0, pajak 0
        $this->createOrder(2026, 1, 15, 600000, 0, 0, OrderStatus::Paid);
        $summaryJan = $service->summary(2026, 1);
        $this->assertEquals(600000, $summaryJan['gross_revenue']);
        $this->assertEquals(0, $summaryJan['ytd_before']);
        $this->assertEquals(0, $summaryJan['taxable_base']);
        $this->assertEquals(0, $summaryJan['tax_amount']);

        // Bulan 2 (Feb): omzet 800.000 -> ytd_before 600k, kumulatif 1.400.000 (> 1.000.000)
        // Bagian yang lewat = 1.400.000 - 1.000.000 = 400.000. Pajak = 400.000 * 0.5% = 2.000
        $this->createOrder(2026, 2, 10, 800000, 0, 0, OrderStatus::Paid);
        $summaryFeb = $service->summary(2026, 2);
        $this->assertEquals(800000, $summaryFeb['gross_revenue']);
        $this->assertEquals(600000, $summaryFeb['ytd_before']);
        $this->assertEquals(400000, $summaryFeb['taxable_base']);
        $this->assertEquals(2000, $summaryFeb['tax_amount']);

        // Bulan 3 (Mar): omzet 500.000 -> ytd_before 1.400k (sudah lewat 1.000k)
        // Semua omzet kena pajak: dasar = 500.000, pajak = 500.000 * 0.5% = 2.500
        $this->createOrder(2026, 3, 5, 500000, 0, 0, OrderStatus::Paid);
        $summaryMar = $service->summary(2026, 3);
        $this->assertEquals(500000, $summaryMar['gross_revenue']);
        $this->assertEquals(1400000, $summaryMar['ytd_before']);
        $this->assertEquals(500000, $summaryMar['taxable_base']);
        $this->assertEquals(2500, $summaryMar['tax_amount']);
    }

    public function test_catat_pembayaran_pajak_tersimpan_di_database(): void
    {
        $service = app(TaxService::class);
        $this->createOrder(2026, 4, 1, 1500000, 0, 0, OrderStatus::Paid);

        Settings::set('tax.exempt_threshold', 1000000);
        Settings::set('tax.rate_percent', 0.5);

        $summary = $service->summary(2026, 4);

        $record = TaxPayment::query()->updateOrCreate(
            ['year' => 2026, 'month' => 4],
            [
                'gross_revenue' => $summary['gross_revenue'],
                'taxable_base' => $summary['taxable_base'],
                'tax_amount' => $summary['tax_amount'],
                'paid_at' => '2026-05-10',
                'receipt_number' => 'NTPN-12345678',
                'notes' => 'Disetor lewat bank',
            ]
        );

        $this->assertDatabaseHas('tax_payments', [
            'year' => 2026,
            'month' => 4,
            'gross_revenue' => 1500000,
            'taxable_base' => 500000,
            'tax_amount' => 2500,
            'receipt_number' => 'NTPN-12345678',
        ]);
    }
}
