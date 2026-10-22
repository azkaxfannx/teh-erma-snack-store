<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Owner 22 Okt 2026: "untuk yang kasir, nanti dari app only ya ... cukup dimatikan saja routenya atau bagaimana, tapi
 * jangan hapus kodenya". Bawaan mati: semua route /kasir 404, soundbox web tetap jalan, dan menyalakan Pengaturan
 * Toko "Kasir lewat web" menghidupkannya lagi tanpa mengubah code.
 */
class KasirWebTest extends TestCase
{
    use RefreshDatabase;

    public function test_bawaan_semua_route_kasir_web_404_dan_soundbox_tetap_hidup(): void
    {
        $this->get('/kasir/masuk')->assertNotFound();
        $this->post('/kasir/masuk', ['email' => 'kasir@example.com', 'password' => 'rahasia123'])->assertNotFound();
        $this->post('/kasir/keluar')->assertNotFound();
        $this->get('/kasir/struk/TES-261022-0001')->assertNotFound();

        // gudang ada, jadi 404 di bawah ini memang dari setelan yang mati, bukan dari gudang yang belum dibuat
        $this->makeWarehouse();
        $this->actingAs(User::factory()->kasir()->create());
        $this->get('/kasir')->assertNotFound();

        $this->get('/soundbox')->assertOk();
    }

    public function test_dinyalakan_dari_pengaturan_layar_kasir_hidup_lagi(): void
    {
        Settings::set('kasir.web_enabled', true);
        $this->makeWarehouse();

        $this->get('/kasir/masuk')->assertOk()->assertSee('Masuk');
        $this->actingAs(User::factory()->kasir()->create());
        $this->get('/kasir')->assertOk();
    }
}
