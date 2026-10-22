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

    public function test_tab_seo_menyimpan_ga4_huruf_besar_dan_isi_content_dari_tag_meta(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);
        $this->makeProduct(5);
        $dasar = ['store.name' => 'Teh Erma Snack', 'store.whatsapp' => '0852-9281-2328', 'shipping.couriers' => ['jne']];

        Livewire::test(StoreSettings::class)
            ->fillForm([
                ...$dasar,
                'seo.ga4_id' => ' g-abcd1234 ',
                'seo.google_verification' => '<meta name="google-site-verification" content="kodeGoogle123" />',
                'seo.bing_verification' => 'kodeBing456',
                'returns.window_days' => 3,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertSame('G-ABCD1234', Settings::get('seo.ga4_id'));
        $this->assertSame('kodeGoogle123', Settings::get('seo.google_verification'));
        $this->assertSame('kodeBing456', Settings::get('seo.bing_verification'));
        $this->assertSame(3, (int) Settings::get('returns.window_days'));
        $html = $this->get('/')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="google-site-verification" content="kodeGoogle123">', $html);
        $this->assertStringContainsString('<meta name="msvalidate.01" content="kodeBing456">', $html);

        Livewire::test(StoreSettings::class)
            ->fillForm([...$dasar, 'seo.ga4_id' => 'UA-12345-1'])
            ->call('save')
            ->assertHasFormErrors(['seo.ga4_id']);
        $this->assertSame('G-ABCD1234', Settings::get('seo.ga4_id'));
    }

    public function test_form_terbuka_berisi_nilai_tersimpan_dan_bawaan_bukan_kosong(): void
    {
        // dulu fill() menerima kunci datar 'store.name' sehingga SEMUA field terbuka kosong
        Settings::set('store.city', 'Purwokerto');
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(StoreSettings::class)->assertSchemaStateSet([
            'store.name' => 'Teh Erma Snack',
            'store.city' => 'Purwokerto',
            'store.whatsapp' => '0852-9281-2328',
            'shipping.couriers' => ['jne', 'jnt', 'sicepat', 'pos', 'anteraja', 'tiki'],
            'tax.rate_percent' => 0.5,
            'seo.ga4_id' => 'G-XQL0WNBGSZ',
            'returns.window_days' => 2,
        ]);
    }

    public function test_simpan_tanpa_mengubah_apa_pun_tidak_mengosongkan_pengaturan(): void
    {
        Settings::set('store.address', 'Jl. Yos Sudarso');
        $this->actingAs(User::factory()->owner()->create());

        Livewire::test(StoreSettings::class)->call('save')->assertHasNoFormErrors();

        $this->assertSame('Jl. Yos Sudarso', Settings::get('store.address'));
        $this->assertSame('Teh Erma Snack', Settings::storeName());
        $this->assertSame('6285292812328', Settings::whatsapp());
        $this->assertSame('16:00', \App\Support\ShippingSchedule::cutoff());
        $this->assertSame([1, 2, 3, 4, 5, 6, 7], \App\Support\ShippingSchedule::days());
        $this->assertSame('G-XQL0WNBGSZ', Settings::get('seo.ga4_id'));
    }
}
