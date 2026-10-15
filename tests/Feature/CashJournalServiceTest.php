<?php

namespace Tests\Feature;

use App\Enums\CashAccountType;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Models\CashAccount;
use App\Models\CashCategory;
use App\Models\CashTransaction;
use App\Models\Order;
use App\Models\Payment;
use App\Services\CashJournalService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class CashJournalServiceTest extends TestCase
{
    use RefreshDatabase;

    private CashAccount $bankAccount;

    private CashAccount $cashAccount;

    private CashAccount $midtransAccount;

    private CashCategory $salesCategory;

    private int $seq = 0;

    protected function setUp(): void
    {
        parent::setUp();

        $this->bankAccount = CashAccount::query()->create([
            'name' => 'Rekening BCA',
            'type' => CashAccountType::Bank,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $this->cashAccount = CashAccount::query()->create([
            'name' => 'Kas Toko',
            'type' => CashAccountType::Cash,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $this->midtransAccount = CashAccount::query()->create([
            'name' => 'Saldo Midtrans',
            'type' => CashAccountType::Midtrans,
            'opening_balance' => 0,
            'is_active' => true,
        ]);

        $this->salesCategory = CashCategory::query()->create([
            'name' => 'Penjualan',
            'type' => 'income',
            'is_system' => true,
        ]);
    }

    private function createOrderAndPayment(
        PaymentStatus $status = PaymentStatus::Paid,
        PaymentMethod $method = PaymentMethod::BankTransfer,
        int $amount = 100000,
    ): Payment {
        $this->seq++;
        $code = 'TES-261016-'.str_pad((string) $this->seq, 2, '0', STR_PAD_LEFT);

        $order = Order::query()->create([
            'code' => $code,
            'channel' => 'web',
            'status' => $status === PaymentStatus::Paid ? OrderStatus::Paid : OrderStatus::PendingPayment,
            'fulfillment' => 'delivery',
            'customer_name' => 'Budi Santoso',
            'customer_phone' => '6281234567890',
            'subtotal' => $amount,
            'discount' => 0,
            'shipping_cost' => 10000,
            'total' => $amount + 10000,
            'paid_at' => $status === PaymentStatus::Paid ? now() : null,
        ]);

        return Payment::query()->create([
            'order_id' => $order->id,
            'method' => $method,
            'status' => $status,
            'amount' => $amount,
            'fee' => 0,
            'paid_at' => $status === PaymentStatus::Paid ? now() : null,
            'payment_type' => 'bank_transfer',
            'payment_channel' => 'bca',
        ]);
    }

    public function test_payment_paid_metode_transfer_mencatat_kas_masuk_di_bank_kategori_penjualan(): void
    {
        $service = app(CashJournalService::class);
        $payment = $this->createOrderAndPayment(PaymentStatus::Paid, PaymentMethod::BankTransfer, 75000);

        $tx = $service->recordPayment($payment);

        $this->assertNotNull($tx);
        $this->assertEquals('in', $tx->type);
        $this->assertEquals(75000, $tx->amount);
        $this->assertEquals($this->bankAccount->id, $tx->cash_account_id);
        $this->assertEquals($this->salesCategory->id, $tx->cash_category_id);
        $this->assertEquals($payment->getMorphClass(), $tx->reference_type);
        $this->assertEquals($payment->id, $tx->reference_id);
        $this->assertStringContainsString('Pembayaran TES-261016-01', $tx->description);
    }

    public function test_record_payment_idempoten_dipanggil_dua_kali_tetap_satu(): void
    {
        $service = app(CashJournalService::class);
        $payment = $this->createOrderAndPayment(PaymentStatus::Paid, PaymentMethod::BankTransfer, 50000);

        $tx1 = $service->recordPayment($payment);
        $tx2 = $service->recordPayment($payment);

        $this->assertEquals($tx1->id, $tx2->id);
        $this->assertEquals(1, CashTransaction::query()->where('reference_id', $payment->id)->count());
    }

    public function test_payment_pending_mengembalikan_null(): void
    {
        $service = app(CashJournalService::class);
        $payment = $this->createOrderAndPayment(PaymentStatus::Pending, PaymentMethod::BankTransfer, 50000);

        $tx = $service->recordPayment($payment);

        $this->assertNull($tx);
        $this->assertEquals(0, CashTransaction::query()->count());
    }

    public function test_payment_refunded_mencatat_kas_keluar_kategori_pengembalian_dana(): void
    {
        $service = app(CashJournalService::class);
        $payment = $this->createOrderAndPayment(PaymentStatus::Refunded, PaymentMethod::Cash, 30000);

        $tx = $service->recordRefund($payment);

        $this->assertNotNull($tx);
        $this->assertEquals('out', $tx->type);
        $this->assertEquals(30000, $tx->amount);
        $this->assertEquals($this->cashAccount->id, $tx->cash_account_id);
        $this->assertStringContainsString('Pengembalian dana TES-261016-01', $tx->description);

        $category = CashCategory::query()->where('name', 'Pengembalian dana')->first();
        $this->assertNotNull($category);
        $this->assertEquals('expense', $category->type);
        $this->assertTrue($category->is_system);
        $this->assertEquals($category->id, $tx->cash_category_id);

        // idempoten
        $tx2 = $service->recordRefund($payment);
        $this->assertEquals($tx->id, $tx2->id);
        $this->assertEquals(1, CashTransaction::query()->where('type', 'out')->count());
    }

    public function test_command_jurnal_kas_membuat_jurnal_yang_hilang_dan_kali_kedua_membuat_nol(): void
    {
        $p1 = $this->createOrderAndPayment(PaymentStatus::Paid, PaymentMethod::BankTransfer, 60000);
        $p2 = $this->createOrderAndPayment(PaymentStatus::Refunded, PaymentMethod::Cash, 25000);

        $this->assertEquals(0, CashTransaction::query()->count());

        $this->artisan('toko:jurnal-kas')
            ->expectsOutputToContain('2 transaksi baru dibuat')
            ->assertSuccessful();

        $this->assertEquals(2, CashTransaction::query()->count());

        // Jalankan kedua kali: aman dan 0 baru
        $this->artisan('toko:jurnal-kas')
            ->expectsOutputToContain('0 transaksi baru dibuat')
            ->assertSuccessful();

        $this->assertEquals(2, CashTransaction::query()->count());
    }
}
