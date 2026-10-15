<?php

namespace Tests\Feature\Admin;

use App\Enums\CustomerType;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\PriceTiers\Pages\CreatePriceTier;
use App\Filament\Resources\PriceTiers\PriceTierResource;
use App\Models\Product;
use App\Models\User;
use App\Services\Pricing\OrderPricing;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PriceTierResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_list_harga_reseller_403_untuk_produksi_dan_200_untuk_admin(): void
    {
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($admin)
            ->get(PriceTierResource::getUrl('index'))
            ->assertStatus(200);

        // Produksi dapat 403 di PriceTier, tapi 200 di Category (kendali bahwa produksi bisa akses panel)
        $this->actingAs($produksi)
            ->get(PriceTierResource::getUrl('index'))
            ->assertStatus(403);

        $this->actingAs($produksi)
            ->get(CategoryResource::getUrl('index'))
            ->assertStatus(200);
    }

    public function test_validasi_harga_reseller_isi_dua_duanya_dan_kosong_dua_duanya_ditolak(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000]);

        $this->actingAs($admin);

        // 1. Kosong dua-duanya ditolak
        Livewire::test(CreatePriceTier::class)
            ->fillForm([
                'customer_type' => CustomerType::Reseller->value,
                'product_id' => $product->id,
                'min_qty' => 5,
                'price' => null,
                'discount_percent' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['price']);

        // 2. Isi dua-duanya ditolak
        Livewire::test(CreatePriceTier::class)
            ->fillForm([
                'customer_type' => CustomerType::Reseller->value,
                'product_id' => $product->id,
                'min_qty' => 5,
                'price' => 8500,
                'discount_percent' => 15,
            ])
            ->call('create')
            ->assertHasFormErrors(['price']);
    }

    public function test_validasi_harga_per_pcs_lebih_mahal_dari_ecer_ditolak(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create(['price' => 10000]);

        $this->actingAs($admin);

        Livewire::test(CreatePriceTier::class)
            ->fillForm([
                'customer_type' => CustomerType::Reseller->value,
                'product_id' => $product->id,
                'min_qty' => 5,
                'price' => 12000,
                'discount_percent' => null,
            ])
            ->call('create')
            ->assertHasFormErrors(['price']);
    }

    public function test_tier_yang_dibuat_lewat_panel_benar_benar_dipakai_di_order_pricing(): void
    {
        $admin = User::factory()->create();
        $product = Product::factory()->create([
            'price' => 10000,
        ]);

        $this->actingAs($admin);

        // Buat tier lewat panel: min_qty 10, harga 8000 untuk Reseller
        Livewire::test(CreatePriceTier::class)
            ->fillForm([
                'customer_type' => CustomerType::Reseller->value,
                'product_id' => $product->id,
                'min_qty' => 10,
                'price' => 8000,
                'discount_percent' => null,
                'is_active' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('price_tiers', [
            'customer_type' => CustomerType::Reseller->value,
            'product_id' => $product->id,
            'min_qty' => 10,
            'price' => 8000,
            'is_active' => 1,
        ]);

        /** @var OrderPricing $pricing */
        $pricing = app(OrderPricing::class);

        // Qty 12 >= 10: harus dapat harga tier (8.000)
        $priceFor12 = $pricing->unitPrice($product, 12, null, CustomerType::Reseller);
        $this->assertSame(8000, $priceFor12);

        // Qty 5 < 10: harus dapat harga ecer (10.000)
        $priceFor5 = $pricing->unitPrice($product, 5, null, CustomerType::Reseller);
        $this->assertSame(10000, $priceFor5);
    }
}
