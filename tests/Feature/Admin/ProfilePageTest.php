<?php

namespace Tests\Feature\Admin;

use App\Enums\UserRole;
use App\Models\User;
use Filament\Auth\Pages\EditProfile;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Facades\Hash;
use Livewire\Livewire;
use Tests\TestCase;

/**
 * Halaman profil /admin/profile: akun panel hasil `toko:buat-pengguna` lahir dengan password acak, jadi pemiliknya harus
 * bisa menggantinya sendiri. Resource Pengguna khusus pemilik, jadi bagi admin halaman ini satu-satunya jalan.
 */
class ProfilePageTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        Filament::setCurrentPanel(Filament::getPanel('admin'));
    }

    public function test_halaman_profil_terbuka_untuk_pemilik_dan_admin(): void
    {
        $this->actingAs(User::factory()->owner()->create())->get('/admin/profile')->assertOk();
        $this->actingAs(User::factory()->create(['role' => UserRole::Admin]))->get('/admin/profile')->assertOk();
    }

    public function test_ganti_password_sendiri_dengan_password_lama(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'password' => 'password-lama-123']);
        $this->actingAs($admin);

        Livewire::test(EditProfile::class)
            ->fillForm([
                'password' => 'Password-Baru-456',
                'passwordConfirmation' => 'Password-Baru-456',
                'currentPassword' => 'password-lama-123',
            ])
            ->call('save')
            ->assertHasNoFormErrors();

        $this->assertTrue(Hash::check('Password-Baru-456', $admin->fresh()->password));
    }

    public function test_ganti_password_ditolak_kalau_password_lama_salah(): void
    {
        $admin = User::factory()->create(['role' => UserRole::Admin, 'password' => 'password-lama-123']);
        $this->actingAs($admin);

        Livewire::test(EditProfile::class)
            ->fillForm([
                'password' => 'Password-Baru-456',
                'passwordConfirmation' => 'Password-Baru-456',
                'currentPassword' => 'bukan-password-lama',
            ])
            ->call('save')
            ->assertHasFormErrors(['currentPassword']);

        $this->assertTrue(Hash::check('password-lama-123', $admin->fresh()->password));
    }
}
