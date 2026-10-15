<?php

namespace Tests\Feature\Admin;

use App\Enums\PaymentMethod;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Models\Order;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

/** Regression: bug yang lolos dari test rintisan A1 (record basi sesudah action, error jaringan Midtrans, label untuk kasir). */
class OrderRegressionTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    private function paidOrder(): Order
    {
        $product = $this->makeProduct(20);
        $order = app(OrderService::class)->createManual([$product->id => 2], [
            'name' => 'Budi', 'phone' => '081234567890', 'channel' => 'whatsapp', 'fulfillment' => 'delivery',
            'address_line' => 'Jl. Mawar 1', 'city' => 'Cilacap', 'shipping_cost' => 10000,
        ]);
        app(OrderService::class)->confirmManualPayment($order, PaymentMethod::BankTransfer);

        return $order->refresh();
    }

    public function test_sesudah_kemas_tombol_kemas_hilang_dan_kirim_muncul(): void
    {
        $this->actingAs(User::factory()->create());
        $order = $this->paidOrder();

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])
            ->callAction('markProcessing')
            ->assertActionHidden('markProcessing')
            ->assertActionVisible('markShipped');
    }

    public function test_midtrans_tidak_bisa_dihubungi_tidak_menjadi_error(): void
    {
        $this->actingAs(User::factory()->create());
        $product = $this->makeProduct(20);
        $order = app(OrderService::class)->createManual([$product->id => 1], [
            'name' => 'Sari', 'phone' => '081234567891', 'channel' => 'whatsapp', 'fulfillment' => 'pickup',
        ]);
        Http::fake(['*' => Http::response(['token' => 'tok', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/x'], 201)]);
        app(CheckoutService::class)->startSnapPayment($order);
        Http::fake(fn () => throw new ConnectionException('timeout'));

        Livewire::test(ViewOrder::class, ['record' => $order->getKey()])
            ->callAction('syncMidtrans')
            ->assertNotified();
    }

    public function test_kasir_ditolak_di_label(): void
    {
        $order = $this->paidOrder();
        $this->actingAs(User::factory()->kasir()->create())
            ->get(route('filament.admin.orders.label', ['order' => $order]))
            ->assertForbidden();
    }
}
