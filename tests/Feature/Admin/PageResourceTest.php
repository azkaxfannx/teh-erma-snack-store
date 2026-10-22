<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Pages\PageResource;
use App\Filament\Resources\Pages\Pages\CreatePage;
use App\Filament\Resources\Pages\Pages\EditPage;
use App\Filament\Resources\Pages\Pages\ListPages;
use App\Http\Controllers\Shop\PageController;
use App\Models\Page;
use App\Models\User;
use App\Support\Settings;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class PageResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_owner_dan_admin_dapat_akses_produksi_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(PageResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(PageResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(PageResource::getUrl('index'))->assertStatus(403);
    }

    public function test_slug_halaman_tetap_tidak_bisa_diubah(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $page = Page::query()->create([
            'title' => 'Tentang Kami',
            'slug' => 'tentang-kami',
            'body' => 'Isi tentang kami',
            'is_published' => true,
        ]);

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'title' => 'Tentang Kami Baru',
                'slug' => 'tentang-kami-diubah',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertSame('Tentang Kami Baru', $page->title);
        $this->assertSame('tentang-kami', $page->slug);
    }

    public function test_halaman_tetap_tidak_bisa_dihapus_dan_tidak_bisa_disembunyikan(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $page = Page::query()->create([
            'title' => 'Kebijakan Privasi',
            'slug' => 'kebijakan-privasi',
            'body' => 'Isi kebijakan privasi',
            'is_published' => true,
        ]);

        $this->assertFalse(PageResource::canDelete($page));

        Livewire::test(EditPage::class, ['record' => $page->getRouteKey()])
            ->fillForm([
                'is_published' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $page->refresh();
        $this->assertTrue((bool) $page->is_published);
    }

    public function test_halaman_baru_bisa_dibuat_dan_url_mengarah_ke_halaman_slug(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        Livewire::test(CreatePage::class)
            ->fillForm([
                'title' => 'Panduan Menjadi Reseller',
                'slug' => 'panduan-reseller',
                'excerpt' => 'Ringkasan panduan reseller',
                'body' => 'Silakan hubungi kami di {whatsapp} untuk toko {nama_toko}.',
                'footer_group' => 'info',
                'sort_order' => 10,
                'is_published' => true,
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $this->assertDatabaseHas('pages', [
            'slug' => 'panduan-reseller',
            'title' => 'Panduan Menjadi Reseller',
            'footer_group' => 'info',
            'is_published' => 1,
        ]);

        $page = Page::query()->where('slug', 'panduan-reseller')->firstOrFail();
        $this->assertStringContainsString('/halaman/panduan-reseller', $page->url());
    }

    public function test_token_isi_halaman_terganti_dengan_benar(): void
    {
        Settings::setMany([
            'store.name' => 'Camilan Teh Erma',
            'store.address' => 'Jl. Kenanga No. 12',
            'store.city' => 'Cilacap',
            'store.province' => 'Jawa Tengah',
            'store.postal_code' => '53223',
            'store.whatsapp' => '6281234567890',
            'store.email' => 'toko@teherma.com',
            'shipping.cutoff_time' => '15:30',
        ]);

        $template = 'Selamat datang di {nama_toko}, alamat di {alamat}. Hubungi kami di {whatsapp} atau email {email}. {jadwal_kirim} Lama: dikirim dalam {waktu_proses}.';
        $rendered = PageController::renderTokens($template);

        $this->assertStringContainsString('Camilan Teh Erma', $rendered);
        $this->assertStringContainsString('Jl. Kenanga No. 12, Cilacap, Jawa Tengah, 53223', $rendered);
        $this->assertStringContainsString('0812-3456-7890', $rendered);
        $this->assertStringContainsString('mailto:toko@teherma.com', $rendered);
        $this->assertStringContainsString('Pesanan yang lunas sebelum 15.30 WIB dikirim hari itu juga', $rendered);
        $this->assertStringContainsString('dikirim dalam hari yang sama untuk pesanan yang lunas sebelum 15.30 WIB', $rendered);
        $this->assertStringNotContainsString('{', $rendered);
    }
}
