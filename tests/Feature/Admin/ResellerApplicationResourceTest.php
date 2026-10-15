<?php

namespace Tests\Feature\Admin;

use App\Enums\CustomerType;
use App\Enums\ResellerApplicationStatus;
use App\Filament\Resources\Categories\CategoryResource;
use App\Filament\Resources\ResellerApplications\Pages\ListResellerApplications;
use App\Filament\Resources\ResellerApplications\Pages\ViewResellerApplication;
use App\Filament\Resources\ResellerApplications\ResellerApplicationResource;
use App\Models\Customer;
use App\Models\ResellerApplication;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ResellerApplicationResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_list_200_untuk_owner_dan_admin_sementara_produksi_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(ResellerApplicationResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(ResellerApplicationResource::getUrl('index'))->assertStatus(200);

        // Produksi 403 di ResellerApplicationResource, tetapi 200 di CategoryResource
        $this->actingAs($produksi)->get(ResellerApplicationResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(CategoryResource::getUrl('index'))->assertStatus(200);
    }

    public function test_url_halaman_view_sesuai_format_admin_reseller_applications_id(): void
    {
        $admin = User::factory()->create();
        $app = ResellerApplication::query()->create([
            'name' => 'Calon Mitra',
            'phone' => '0812-3456-7890',
            'city' => 'Bandung',
            'status' => ResellerApplicationStatus::New,
        ]);

        $url = ResellerApplicationResource::getUrl('view', ['record' => $app]);
        $this->assertStringEndsWith('/admin/reseller-applications/'.$app->id, $url);

        $this->actingAs($admin)->get($url)->assertStatus(200);
    }

    public function test_action_sudah_dihubungi_mengubah_status_menjadi_contacted(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $app = ResellerApplication::query()->create([
            'name' => 'Calon Mitra',
            'phone' => '0812-3456-7890',
            'city' => 'Bandung',
            'status' => ResellerApplicationStatus::New,
        ]);

        Livewire::test(ListResellerApplications::class)
            ->callTableAction('markContacted', $app);

        $app->refresh();
        $this->assertSame(ResellerApplicationStatus::Contacted, $app->status);
        $this->assertSame($admin->id, $app->handled_by);
    }

    public function test_action_setujui_jadi_reseller_membuat_pelanggan_dan_menautkan_customer_id(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $app = ResellerApplication::query()->create([
            'name' => 'Ahmad Reseller',
            'phone' => '0813-7777-8888',
            'email' => 'ahmad@example.com',
            'city' => 'Cimahi',
            'status' => ResellerApplicationStatus::New,
        ]);

        Livewire::test(ListResellerApplications::class)
            ->callTableAction('approve', $app);

        $app->refresh();
        $this->assertSame(ResellerApplicationStatus::Approved, $app->status);
        $this->assertSame($admin->id, $app->handled_by);
        $this->assertNotNull($app->customer_id);

        $customer = Customer::query()->find($app->customer_id);
        $this->assertNotNull($customer);
        $this->assertSame('Ahmad Reseller', $customer->name);
        $this->assertSame('6281377778888', $customer->phone);
        $this->assertSame(CustomerType::Reseller, $customer->type);
    }

    public function test_action_tolak_tanpa_alasan_ditolak_validasi_dan_dengan_alasan_tersimpan(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $app = ResellerApplication::query()->create([
            'name' => 'Tolak Saya',
            'phone' => '0815-9999-0000',
            'city' => 'Garut',
            'status' => ResellerApplicationStatus::New,
        ]);

        // Tolak tanpa alasan wajib gagal validasi
        Livewire::test(ListResellerApplications::class)
            ->callTableAction('reject', $app, [
                'admin_notes' => '',
            ])
            ->assertHasTableActionErrors(['admin_notes' => 'required']);

        $this->assertSame(ResellerApplicationStatus::New, $app->fresh()->status);

        // Tolak dengan alasan
        Livewire::test(ListResellerApplications::class)
            ->callTableAction('reject', $app, [
                'admin_notes' => 'Kuota reseller di kota Garut sudah penuh.',
            ])
            ->assertHasNoTableActionErrors();

        $app->refresh();
        $this->assertSame(ResellerApplicationStatus::Rejected, $app->status);
        $this->assertSame('Kuota reseller di kota Garut sudah penuh.', $app->admin_notes);
        $this->assertSame($admin->id, $app->handled_by);
    }

    public function test_action_catatan_menyimpan_admin_notes(): void
    {
        $admin = User::factory()->create();
        $this->actingAs($admin);

        $app = ResellerApplication::query()->create([
            'name' => 'Catatan Mitra',
            'phone' => '0816-1111-3333',
            'city' => 'Tasikmalaya',
            'status' => ResellerApplicationStatus::New,
        ]);

        Livewire::test(ListResellerApplications::class)
            ->callTableAction('notes', $app, [
                'admin_notes' => 'Sudah ditelepon tapi belum diangkat.',
            ])
            ->assertHasNoTableActionErrors();

        $this->assertSame('Sudah ditelepon tapi belum diangkat.', $app->fresh()->admin_notes);
    }

    public function test_navigation_badge_menghitung_status_new_dan_null_kalau_nol(): void
    {
        $this->assertNull(ResellerApplicationResource::getNavigationBadge());

        ResellerApplication::query()->create([
            'name' => 'Mitra Baru 1',
            'phone' => '0812-0000-0001',
            'city' => 'Bandung',
            'status' => ResellerApplicationStatus::New,
        ]);

        ResellerApplication::query()->create([
            'name' => 'Mitra Baru 2',
            'phone' => '0812-0000-0002',
            'city' => 'Bandung',
            'status' => ResellerApplicationStatus::New,
        ]);

        ResellerApplication::query()->create([
            'name' => 'Mitra Sudah Dihubungi',
            'phone' => '0812-0000-0003',
            'city' => 'Bandung',
            'status' => ResellerApplicationStatus::Contacted,
        ]);

        $this->assertSame('2', ResellerApplicationResource::getNavigationBadge());
        $this->assertSame('warning', ResellerApplicationResource::getNavigationBadgeColor());
    }
}
