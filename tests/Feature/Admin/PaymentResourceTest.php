<?php

namespace Tests\Feature\Admin;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Resources\Orders\OrderResource;
use App\Filament\Resources\Payments\Pages\ListPayments;
use App\Filament\Resources\Payments\Pages\ViewPayment;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Services\OrderService;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class PaymentResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_list_pembayaran_200_untuk_owner_dan_admin_403_untuk_produksi(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(PaymentResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(PaymentResource::getUrl('index'))->assertStatus(200);

        // Kendali: list pesanan 200 untuk Produksi, tetapi list pembayaran 403
        $this->actingAs($produksi)->get(OrderResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(PaymentResource::getUrl('index'))->assertStatus(403);
    }

    public function test_view_pembayaran_200_untuk_admin_403_untuk_produksi(): void
    {
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Doni', 'phone' => '081234567890'],
            $admin->id
        );

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::BankTransfer,
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
        ]);

        $this->actingAs($admin)->get(PaymentResource::getUrl('view', ['record' => $payment]))->assertStatus(200);
        $this->actingAs($produksi)->get(PaymentResource::getUrl('view', ['record' => $payment]))->assertStatus(403);
    }

    public function test_cek_status_midtrans_di_tabel_pembayaran_dengan_settlement(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Bambang', 'phone' => '081234567890'],
            $admin->id
        );

        $payment = Payment::query()->create([
            'order_id' => $order->id,
            'method' => PaymentMethod::MidtransSnap,
            'reference' => 'MID-TEST-PAY-001',
            'status' => PaymentStatus::Pending,
            'amount' => $order->total,
        ]);

        Http::fake([
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => '200',
                'transaction_status' => 'settlement',
                'gross_amount' => (string) $order->total,
                'payment_type' => 'qris',
            ]),
        ]);

        $this->actingAs($admin);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('syncMidtrans')->table($payment))
            ->assertNotified();

        $this->assertEquals(PaymentStatus::Paid, $payment->refresh()->status);
        $this->assertEquals(OrderStatus::Paid, $order->refresh()->status);
    }

    public function test_tandai_dana_dikembalikan_di_tabel_pembayaran(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            ['name' => 'Candra', 'phone' => '081234567890'],
            $admin->id
        );

        $payment = app(OrderService::class)->confirmManualPayment(
            $order,
            PaymentMethod::BankTransfer,
            null,
            'Sudah transfer',
            $admin->id
        );

        app(OrderService::class)->cancel($order, 'Permintaan pelanggan');
        $this->assertEquals(OrderStatus::Cancelled, $order->refresh()->status);

        $this->actingAs($admin);

        Livewire::test(ListPayments::class)
            ->callAction(TestAction::make('markRefunded')->table($payment), [
                'note' => 'Transfer balik BCA',
            ])
            ->assertNotified();

        $this->assertEquals(PaymentStatus::Refunded, $payment->refresh()->status);
        $this->assertEquals('Transfer balik BCA', $payment->notes);
    }
}
