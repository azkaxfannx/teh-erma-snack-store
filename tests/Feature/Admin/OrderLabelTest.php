<?php

namespace Tests\Feature\Admin;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Models\Order;
use App\Models\User;
use App\Services\OrderService;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

class OrderLabelTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_label_200_untuk_admin_dan_produksi_pada_pesanan_dikirim(): void
    {
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $product = $this->makeProduct(10);
        $order = app(OrderService::class)->createManual(
            [$product->id => 2],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Budi Santoso',
                'phone' => '081234567890',
                'address_line' => 'Jl. Mawar No. 10',
                'city' => 'Cilacap',
                'courier_name' => 'JNE',
                'courier_service' => 'REG',
            ],
            $admin->id
        );

        $url = route('filament.admin.orders.label', ['order' => $order]);

        $this->actingAs($admin)->get($url)
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee(strtoupper($order->code));

        $this->actingAs($produksi)->get($url)
            ->assertStatus(200)
            ->assertSee('Budi Santoso')
            ->assertSee(strtoupper($order->code));
    }

    public function test_label_404_untuk_pesanan_ambil_sendiri(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Pickup->value,
                'name' => 'Siti Aminah',
                'phone' => '081234567891',
            ],
            $admin->id
        );

        $url = route('filament.admin.orders.label', ['order' => $order]);

        $this->actingAs($admin)->get($url)->assertStatus(404);
    }

    public function test_label_redirect_ke_login_untuk_tamu(): void
    {
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Rian Hidayat',
                'phone' => '081234567892',
                'address_line' => 'Jl. Anggrek No. 5',
                'city' => 'Cilacap',
            ],
            $admin->id
        );

        $url = route('filament.admin.orders.label', ['order' => $order]);

        $this->get($url)->assertRedirect(route('filament.admin.auth.login'));
    }

    public function test_label_403_untuk_peran_di_luar_fulfil(): void
    {
        $kasir = User::factory()->kasir()->create();
        $admin = User::factory()->create();
        $product = $this->makeProduct(10);

        $order = app(OrderService::class)->createManual(
            [$product->id => 1],
            [
                'channel' => OrderChannel::WhatsApp->value,
                'fulfillment' => Fulfillment::Delivery->value,
                'name' => 'Rian Hidayat',
                'phone' => '081234567892',
                'address_line' => 'Jl. Anggrek No. 5',
                'city' => 'Cilacap',
            ],
            $admin->id
        );

        $url = route('filament.admin.orders.label', ['order' => $order]);

        $this->actingAs($kasir)->get($url)->assertStatus(403);
    }
}
