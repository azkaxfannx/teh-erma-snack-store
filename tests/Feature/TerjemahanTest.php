<?php

namespace Tests\Feature;

use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Support\Arr;
use Tests\TestCase;

/**
 * Toko berbahasa Indonesia (APP_LOCALE=id). Tanpa lang/id, pesan validasi bawaan tampil sebagai key mentah
 * ("validation.required") di form reseller, cek pesanan, login kasir, dan panel (terjadi di production 16 Okt 2026).
 */
class TerjemahanTest extends TestCase
{
    use RefreshDatabase;

    protected function setUp(): void
    {
        parent::setUp();
        app()->setLocale('id');
    }

    public function test_semua_key_bahasa_inggris_bawaan_laravel_punya_terjemahan_indonesia(): void
    {
        $sumber = base_path('vendor/laravel/framework/src/Illuminate/Translation/lang/en');
        foreach (['auth', 'pagination', 'passwords', 'validation'] as $berkas) {
            $en = array_keys(Arr::dot(require "{$sumber}/{$berkas}.php"));
            $id = array_keys(Arr::dot(require lang_path("id/{$berkas}.php")));
            $kurang = array_filter(array_diff($en, $id), fn (string $k): bool => ! str_starts_with($k, 'custom.') && ! str_starts_with($k, 'attributes'));
            $this->assertSame([], array_values($kurang), "key {$berkas} tanpa terjemahan Indonesia");
        }
    }

    public function test_pesan_validasi_tampil_dalam_bahasa_indonesia_bukan_key_mentah(): void
    {
        $this->assertSame('Kolom nama wajib diisi.', __('validation.required', ['attribute' => 'nama']));

        $this->from('/cek-pesanan')->post('/cek-pesanan', [])
            ->assertSessionHasErrors(['code' => 'Kolom nomor pesanan wajib diisi.', 'phone' => 'Kolom nomor WhatsApp wajib diisi.']);

        $this->from('/reseller')->post('/reseller', [])
            ->assertSessionHasErrors(['name' => 'Kolom nama wajib diisi.', 'city' => 'Kolom kota wajib diisi.']);
    }

    public function test_panel_memakai_istilah_password_bukan_kata_sandi(): void
    {
        $this->assertSame('Password', __('filament-panels::auth/pages/login.form.password.label'));
        $this->assertSame('Email atau password salah.', __('filament-panels::auth/pages/login.messages.failed'));
        $this->assertSame('Password baru', __('filament-panels::auth/pages/edit-profile.form.password.label'));
        $this->assertSame('Tampilkan password', __('filament-forms::components.text_input.actions.show_password.label'));
        // override hanya menimpa key yang ditulis; key lain tetap dari terjemahan paket
        $this->assertSame('Masuk', __('filament-panels::auth/pages/login.form.actions.authenticate.label'));

        $this->get('/admin/login')->assertOk()->assertSee('Password')->assertDontSee('kata sandi')->assertDontSee('Kata sandi');
        $this->actingAs(\App\Models\User::factory()->owner()->create())
            ->get('/admin/profile')->assertOk()->assertDontSee('kata sandi')->assertDontSee('Kata sandi');
    }

    public function test_login_kasir_salah_format_email_berbahasa_indonesia(): void
    {
        // layar kasir web mati bawaan sejak 22 Okt 2026 (kasir lewat app); code-nya tetap dijaga test ini
        \App\Support\Settings::set('kasir.web_enabled', true);
        $this->from('/kasir/masuk')->post('/kasir/masuk', ['email' => 'bukan-email', 'password' => ''])
            ->assertSessionHasErrors([
                'email' => 'Kolom email harus berisi alamat email yang valid.',
                'password' => 'Kolom password wajib diisi.',
            ]);
    }
}
