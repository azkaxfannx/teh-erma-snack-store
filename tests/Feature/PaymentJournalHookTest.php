<?php

namespace Tests\Feature;

use App\Enums\PaymentMethod;
use App\Models\CashAccount;
use App\Models\CashTransaction;
use App\Services\OrderService;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Hook jurnal kas di PaymentService: lunas -> kas masuk sekali, refund -> kas keluar sekali. */
class PaymentJournalHookTest extends TestCase
{
    use RefreshDatabase;

    public function test_pembayaran_lunas_dan_refund_tercatat_di_buku_kas_sekali(): void
    {
        $bank = CashAccount::query()->create(['name' => 'Rekening bank', 'type' => 'bank', 'opening_balance' => 0, 'is_active' => true]);
        $product = $this->makeProduct(10, ['price' => 10000]);
        $orders = app(OrderService::class);
        $order = $orders->createManual([$product->id => 2], [
            'name' => 'Budi', 'phone' => '081234567890', 'channel' => 'whatsapp', 'fulfillment' => 'pickup',
        ]);

        $payment = $orders->confirmManualPayment($order, PaymentMethod::BankTransfer);

        $masuk = CashTransaction::query()->where('type', 'in')->where('reference_id', $payment->id)->get();
        $this->assertCount(1, $masuk);
        $this->assertSame(20000, (int) $masuk->first()->amount);
        $this->assertSame($bank->id, (int) $masuk->first()->cash_account_id);
        $this->assertSame(20000, $bank->fresh()->balance());

        $orders->cancel($order->refresh(), 'Pembeli batal');
        $orders->markRefunded($payment->refresh());
        $orders->markRefunded($payment->refresh());

        $this->assertSame(1, CashTransaction::query()->where('type', 'out')->where('reference_id', $payment->id)->count());
        $this->assertSame(0, $bank->fresh()->balance());
    }
}
