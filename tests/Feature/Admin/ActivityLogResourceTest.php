<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\ActivityLogs\ActivityLogResource;
use App\Filament\Resources\ActivityLogs\Pages\ListActivityLogs;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Livewire\Livewire;
use Tests\TestCase;

class ActivityLogResourceTest extends TestCase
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

        $this->actingAs($owner)->get(ActivityLogResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(ActivityLogResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($produksi)->get(ActivityLogResource::getUrl('index'))->assertStatus(403);
    }

    public function test_activity_log_read_only_tidak_bisa_create_edit_delete(): void
    {
        $log = ActivityLog::query()->create([
            'action' => 'test_action',
            'description' => 'Test deskripsi',
            'ip' => '127.0.0.1',
        ]);

        $this->assertFalse(ActivityLogResource::canCreate());
        $this->assertFalse(ActivityLogResource::canEdit($log));
        $this->assertFalse(ActivityLogResource::canDelete($log));
        $this->assertFalse(ActivityLogResource::canDeleteAny());
    }

    public function test_menampilkan_kode_pesanan_dan_link_orders_jika_subjek_order(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $this->actingAs($admin);

        $order = Order::query()->create([
            'code' => 'TE-20261016-0001',
            'customer_name' => 'Budi Santoso',
        ]);

        $log = ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'order_status_updated',
            'subject_type' => Order::class,
            'subject_id' => $order->id,
            'description' => 'Status pesanan diubah ke Diproses',
            'ip' => '127.0.0.1',
        ]);

        Livewire::test(ListActivityLogs::class)
            ->assertCanSeeTableRecords([$log])
            ->assertSee('TE-20261016-0001')
            ->assertSee('order_status_updated')
            ->assertSee('/admin/orders/'.$order->id);
    }

    public function test_filter_aksi_dan_pengguna_di_tabel_log(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $owner = User::factory()->owner()->create();
        $this->actingAs($admin);

        $logAdmin = ActivityLog::query()->create([
            'user_id' => $admin->id,
            'action' => 'stock_adjusted',
            'description' => 'Penyesuaian stok keripik',
        ]);

        $logOwner = ActivityLog::query()->create([
            'user_id' => $owner->id,
            'action' => 'store_settings_updated',
            'description' => 'Pengaturan toko diubah',
        ]);

        Livewire::test(ListActivityLogs::class)
            ->filterTable('action', 'stock_adjusted')
            ->assertCanSeeTableRecords([$logAdmin])
            ->assertCanNotSeeTableRecords([$logOwner]);

        Livewire::test(ListActivityLogs::class)
            ->filterTable('user_id', $owner->id)
            ->assertCanSeeTableRecords([$logOwner])
            ->assertCanNotSeeTableRecords([$logAdmin]);
    }
}
