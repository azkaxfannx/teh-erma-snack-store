<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Pages\StoreSettings;
use App\Filament\Resources\Categories\CategoryResource;
use App\Models\User;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Tests\TestCase;

class StoreSettingsTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_owner_dan_admin_dapat_200_produksi_dapat_403_kendali_produksi_200_di_kategori(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(StoreSettings::getUrl())->assertStatus(200);
        $this->actingAs($admin)->get(StoreSettings::getUrl())->assertStatus(200);

        // Produksi 403 di pengaturan toko, tetapi 200 di list kategori sebagai kendali
        $this->actingAs($produksi)->get(StoreSettings::getUrl())->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_simpan_nama_toko_dan_whatsapp_lalu_settings_whatsapp_dan_store_name_berubah(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'store.name' => 'Toko Teh Erma Baru',
                'store.whatsapp' => '0812-3456-7890',
                'shipping.couriers' => ['jne'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('6281234567890', Settings::get('store.whatsapp'));
        $this->assertSame('Toko Teh Erma Baru', Settings::storeName());
    }

    public function test_whatsapp_tidak_valid_ditolak(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'store.whatsapp' => '12345',
            ])
            ->call('save')
            ->assertHasFormErrors(['store.whatsapp']);
    }

    public function test_kurir_kosong_ditolak(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'shipping.couriers' => [],
            ])
            ->call('save')
            ->assertHasFormErrors(['shipping.couriers']);
    }

    public function test_pencarian_asal_pengiriman_memakai_http_fake_dan_memilih_hasil_menyimpan_origin_id(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        config(['services.rajaongkir.key' => 'test-key']);

        Http::fake([
            '*/destination/domestic-destination*' => Http::response([
                'meta' => ['code' => 200],
                'data' => [
                    [
                        'id' => 19035,
                        'label' => 'SIDANEGARA, CILACAP TENGAH, CILACAP, JAWA TENGAH, 53223',
                        'province_name' => 'JAWA TENGAH',
                        'city_name' => 'CILACAP',
                        'district_name' => 'CILACAP TENGAH',
                        'subdistrict_name' => 'SIDANEGARA',
                        'zip_code' => '53223',
                    ],
                ],
            ], 200),
        ]);

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'store.name' => 'Toko Teh Erma',
                'store.whatsapp' => '081234567890',
                'shipping.search_query' => 'sidanegara',
            ])
            ->call('searchOrigin')
            ->fillForm([
                'store.name' => 'Toko Teh Erma',
                'store.whatsapp' => '081234567890',
                'shipping.origin_id' => 19035,
                'shipping.couriers' => ['jne', 'jnt'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame(19035, (int) Settings::get('shipping.origin_id'));
    }

    public function test_halaman_beranda_toko_menampilkan_judul_hero_baru_sesudah_disimpan(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(StoreSettings::class)
            ->fillForm([
                'store.name' => 'Toko Teh Erma',
                'store.whatsapp' => '081234567890',
                'home.hero_title' => 'Judul Hero Terbaru Erma',
                'shipping.couriers' => ['jne'],
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('Judul Hero Terbaru Erma', Settings::get('home.hero_title'));
    }
}
