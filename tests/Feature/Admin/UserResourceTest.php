<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Filament\Resources\Users\Pages\CreateUser;
use App\Filament\Resources\Users\Pages\EditUser;
use App\Filament\Resources\Users\UserResource;
use App\Models\PosShift;
use App\Models\User;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

class UserResourceTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_hanya_owner_yang_bisa_akses_admin_dan_lainnya_403(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);
        $kasir = User::factory()->kasir()->create();
        $produksi = User::factory()->produksi()->create();

        $this->actingAs($owner)->get(UserResource::getUrl('index'))->assertStatus(200);
        $this->actingAs($admin)->get(UserResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($kasir)->get(UserResource::getUrl('index'))->assertStatus(403);
        $this->actingAs($produksi)->get(UserResource::getUrl('index'))->assertStatus(403);
    }

    public function test_owner_bisa_membuat_pengguna_baru_dan_password_dihash_phone_dinormalisasi(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'Staf Produksi Baru',
                'email' => 'produksi@teherma.com',
                'phone' => '0812-3456-7890',
                'role' => UserRole::Produksi->value,
                'is_active' => true,
                'password' => 'password12345',
            ])
            ->call('create')
            ->assertHasNoFormErrors();

        $user = User::query()->where('email', 'produksi@teherma.com')->firstOrFail();
        $this->assertSame('6281234567890', $user->phone);
        $this->assertSame(UserRole::Produksi, $user->role);
        $this->assertTrue(Hash::check('password12345', $user->password));
    }

    public function test_password_kurang_dari_10_karakter_ditolak_saat_create(): void
    {
        $owner = User::factory()->owner()->create();
        $this->actingAs($owner);

        Livewire::test(CreateUser::class)
            ->fillForm([
                'name' => 'User Baru',
                'email' => 'userbaru@teherma.com',
                'password' => 'pendek',
                'role' => UserRole::Admin->value,
            ])
            ->call('create')
            ->assertHasFormErrors(['password']);
    }

    public function test_user_tidak_bisa_menonaktifkan_menurunkan_peran_atau_menghapus_dirinya_sendiri(): void
    {
        $owner1 = User::factory()->owner()->create();
        $owner2 = User::factory()->owner()->create();
        $this->actingAs($owner1);

        $this->assertFalse(UserResource::canDelete($owner1));
        $this->assertTrue(UserResource::canDelete($owner2));

        Livewire::test(EditUser::class, ['record' => $owner1->getRouteKey()])
            ->fillForm([
                'role' => UserRole::Kasir->value,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $owner1->refresh();
        $this->assertSame(UserRole::Owner, $owner1->role);
        $this->assertTrue((bool) $owner1->is_active);
    }

    public function test_owner_aktif_terakhir_tidak_bisa_dinonaktifkan_diturunkan_atau_dihapus(): void
    {
        $owner = User::factory()->owner()->create();
        $admin = User::factory()->create(['role' => UserRole::Admin]);

        // Login sebagai owner (ia adalah satu-satunya owner aktif)
        $this->actingAs($owner);

        $this->assertFalse(UserResource::canDelete($owner));

        Livewire::test(EditUser::class, ['record' => $owner->getRouteKey()])
            ->fillForm([
                'role' => UserRole::Admin->value,
                'is_active' => false,
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $owner->refresh();
        $this->assertSame(UserRole::Owner, $owner->role);
        $this->assertTrue((bool) $owner->is_active);
    }

    public function test_hapus_dilarang_jika_user_memiliki_relasi_pos_shifts(): void
    {
        $owner = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $this->actingAs($owner);

        $this->assertTrue(UserResource::canDelete($kasir));

        $warehouse = $this->makeWarehouse();

        PosShift::query()->create([
            'user_id' => $kasir->id,
            'warehouse_id' => $warehouse->id,
            'opened_at' => now(),
            'opening_cash' => 100000,
        ]);

        $this->assertFalse(UserResource::canDelete($kasir));
    }
}
