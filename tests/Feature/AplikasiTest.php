<?php

namespace Tests\Feature;

use App\Models\User;
use App\Support\Aplikasi;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * Sisi server tiga app Android (repo app/): penanda User-Agent, konfigurasi kerangka per app, App Links, link download
 * APK, dan layar kasir yang hanya terbuka di app kasir (owner 22 Okt 2026).
 */
class AplikasiTest extends TestCase
{
    use RefreshDatabase;

    private const UA_CHROME = 'Mozilla/5.0 (Linux; Android 14; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/130.0 Mobile Safari/537.36';

    private function ua(string $jenis, string $versi = '1.0.0'): string
    {
        return self::UA_CHROME.' TehErmaApp/'.$versi.' ('.$jenis.')';
    }

    public function test_penanda_user_agent_hanya_bentuk_resmi_yang_dikenali(): void
    {
        $baca = fn (string $ua): ?array => Aplikasi::dari(\Illuminate\Http\Request::create('/', 'GET', server: ['HTTP_USER_AGENT' => $ua]));

        $this->assertSame(['versi' => '1.0.0', 'jenis' => 'kasir'], $baca($this->ua('kasir')));
        $this->assertSame(['versi' => '1.2', 'jenis' => 'admin'], $baca($this->ua('admin', '1.2')));
        $this->assertNull($baca(self::UA_CHROME));
        // bentuk lain sengaja tidak dikenali: tanpa versi, jenis asing, huruf beda
        $this->assertNull($baca(self::UA_CHROME.' TehErmaApp (kasir)'));
        $this->assertNull($baca(self::UA_CHROME.' TehErmaApp/1.0.0 (gudang)'));
        $this->assertNull($baca(self::UA_CHROME.' tehermaapp/1.0.0 (kasir)'));
    }

    public function test_konfigurasi_tiap_app_sesuai_kontrak_dan_tidak_dicache(): void
    {
        foreach (['belanja' => 4, 'admin' => 5, 'kasir' => 2] as $jenis => $jumlahTab) {
            $res = $this->getJson('/app/'.$jenis.'/konfigurasi.json')->assertOk()
                ->assertJsonPath('kontrak', 1)
                ->assertJsonPath('jenis', $jenis)
                ->assertJsonCount($jumlahTab, 'tab')
                ->assertJsonPath('warna.aktif', '#602A78');
            $this->assertStringContainsString('no-store', (string) $res->headers->get('Cache-Control'));
            $this->assertSame('noindex, nofollow', $res->headers->get('X-Robots-Tag'));
            foreach ($res->json('tab') as $tab) {
                $this->assertStringStartsWith('/', $tab['jalur']);
                $this->assertNotSame('', $tab['label']);
            }
        }

        $this->get('/app/gudang/konfigurasi.json')->assertNotFound();
    }

    /**
     * Daftar tab di server dan salinan cadangannya di app (KonfigurasiApp.bawaanUntuk) harus sama, dan tiap nama ikon
     * di server harus dikenal app (nama asing tampil sebagai lingkaran polos). Dibaca dari source Dart di repo yang sama.
     */
    public function test_tab_server_sama_dengan_cadangan_di_app_dan_ikonnya_dikenal(): void
    {
        $dart = base_path('../app/lib/inti/konfigurasi.dart');
        $ikon = base_path('../app/lib/inti/ikon.dart');
        if (! is_file($dart) || ! is_file($ikon)) {
            $this->markTestSkipped('source app/ tidak ada di checkout ini');
        }
        $sumber = (string) file_get_contents($dart);
        $dikenal = [];
        preg_match_all("/^\s*'([a-z0-9_]+)': IkonTab\(/m", (string) file_get_contents($ikon), $m);
        $dikenal = $m[1];

        foreach (config('aplikasi.jenis') as $jenis => $app) {
            preg_match('/JenisApp\.'.$jenis.' => (const )?KonfigurasiApp\(/', $sumber, $cocok, PREG_OFFSET_CAPTURE);
            $awal = $cocok[0][1] ?? false;
            $this->assertNotFalse($awal, "cadangan $jenis tidak ada di konfigurasi.dart");
            $akhir = strpos($sumber, 'JenisApp.', $awal + 10) ?: strlen($sumber);
            // hanya jalur di dalam ButirTab(...): aksi app bar juga punya kunci `jalur` (keranjang)
            preg_match_all("/ButirTab\((?:(?!ButirTab\().)*?jalur: '([^']+)'/s", substr($sumber, $awal, $akhir - $awal), $jalur);
            $this->assertSame(array_column($app['tab'], 'jalur'), $jalur[1], "tab $jenis di server dan di app berbeda");

            foreach ($app['tab'] as $tab) {
                $this->assertContains($tab['ikon'], $dikenal, "ikon {$tab['ikon']} ($jenis) tidak dikenal app/lib/inti/ikon.dart");
            }
            foreach (config('aplikasi.aksi.'.$jenis, []) as $aksi) {
                $this->assertContains($aksi['ikon'], $dikenal, "ikon aksi {$aksi['ikon']} ($jenis) tidak dikenal app/lib/inti/ikon.dart");
            }
        }
    }

    public function test_konfigurasi_memuat_aksi_app_bar_dan_aturan_tumpukan(): void
    {
        $belanja = $this->getJson('/app/belanja/konfigurasi.json')->assertOk();
        $aksi = collect($belanja->json('aksi'))->keyBy('kunci');
        // link WhatsApp toko dibangun dari Pengaturan Toko, bukan tertulis mati di config
        $this->assertStringStartsWith('https://wa.me/', $aksi['chat']['buka']);
        $this->assertSame('/keranjang', $aksi['keranjang']['jalur']);
        $this->assertSame('keranjang', $aksi['keranjang']['lencana']);
        $this->assertSame(['^/pesanan/[^/]+/[^/]+$'], $belanja->json('tumpukan_bersih'));
        $this->assertSame('#FBF6EE', $belanja->json('warna.app_bar'));

        $admin = $this->getJson('/app/admin/konfigurasi.json')->assertOk();
        $this->assertSame('#FFFFFF', $admin->json('warna.app_bar'));
        $this->assertSame('/admin/menu', collect($admin->json('tab'))->last()['jalur']);
        $this->assertStringContainsString('database-notifications', $admin->json('aksi.0.js'));
    }

    public function test_mode_app_toko_tanpa_header_footer_breadcrumb_dan_judul_ke_app_bar(): void
    {
        $browser = $this->withHeader('User-Agent', self::UA_CHROME)->get('/faq')->assertOk()->getContent();
        $this->assertStringContainsString('id="site-header"', $browser);
        $this->assertStringContainsString('aria-label="Remah roti"', $browser);
        $this->assertStringContainsString('Mau jualan camilan Teh Erma?', $browser);
        $this->assertStringContainsString('data-melayang', $browser);
        $this->assertStringNotContainsString('teherma:judul', $browser);

        $app = $this->withHeader('User-Agent', $this->ua('belanja'))->get('/faq')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('/<html lang="id" data-app="belanja">/', $app);
        $this->assertStringContainsString('<meta name="teherma:judul" content="Pertanyaan yang sering ditanya">', $app);
        $this->assertStringNotContainsString('id="site-header"', $app);
        $this->assertStringNotContainsString('aria-label="Remah roti"', $app);
        $this->assertStringNotContainsString('Mau jualan camilan Teh Erma?', $app);
        $this->assertStringNotContainsString('data-melayang', $app);
        // isi halaman tetap utuh, termasuk H1 (app bar menulis judul sesudah H1 tergulir lewat)
        $this->assertStringContainsString('<h1 class="heading-xl text-balance">Pertanyaan yang sering ditanya</h1>', $app);
    }

    public function test_mode_app_judul_halaman_produk_dan_katalog(): void
    {
        $produk = $this->makeProduct(5, ['name' => 'Keripik Uji App']);

        $html = $this->withHeader('User-Agent', $this->ua('belanja'))->get('/produk/'.$produk->slug)->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="teherma:judul" content="Keripik Uji App">', $html);

        $katalog = $this->withHeader('User-Agent', $this->ua('belanja'))->get('/produk')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="teherma:judul" content="Semua camilan">', $katalog);
    }

    public function test_mode_app_admin_menyembunyikan_topbar_dan_halaman_menu_lengkap(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $browser = $this->withHeader('User-Agent', self::UA_CHROME)->get('/admin')->assertOk()->getContent();
        $this->assertStringNotContainsString('.fi-topbar-ctn,.fi-main-sidebar,.fi-breadcrumbs{display:none!important}', $browser);

        $app = $this->withHeader('User-Agent', $this->ua('admin'))->get('/admin')->assertOk()->getContent();
        $this->assertStringContainsString('.fi-topbar-ctn,.fi-main-sidebar,.fi-breadcrumbs{display:none!important}', $app);

        $menu = $this->withHeader('User-Agent', $this->ua('admin'))->get('/admin/menu')->assertOk()->getContent();
        foreach (['Penjualan', 'Pesanan', 'Produk', 'Pengaturan toko', 'Aplikasi HP', 'Profil dan password', 'Keluar'] as $teks) {
            $this->assertStringContainsString($teks, $menu);
        }
        $this->assertStringContainsString('action="'.filament()->getLogoutUrl().'"', $menu);
    }

    public function test_layar_kasir_penuh_tanpa_app_bar_dan_soundbox_juga(): void
    {
        Settings::set('kasir.web_enabled', false);
        $this->makeWarehouse();

        $login = $this->withHeader('User-Agent', $this->ua('kasir'))->get('/kasir/masuk')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="teherma:judul" content="Masuk kasir">', $login);
        $this->assertStringNotContainsString('teherma:app-bar', $login);

        $this->actingAs(User::factory()->kasir()->create());
        $kasir = $this->withHeader('User-Agent', $this->ua('kasir'))->get('/kasir')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="teherma:app-bar" content="sembunyi">', $kasir);

        $this->assertStringContainsString('<meta name="teherma:app-bar" content="sembunyi">', $this->get('/soundbox')->assertOk()->getContent());
    }

    public function test_assetlinks_kosong_tanpa_sidik_dan_memuat_tiga_paket_dengan_sidik(): void
    {
        config(['aplikasi.sidik_sertifikat' => []]);
        $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertExactJson([]);

        $sidik = implode(':', array_fill(0, 32, 'ab'));
        config(['aplikasi.sidik_sertifikat' => [$sidik, 'bukan-sidik']]);
        $res = $this->getJson('/.well-known/assetlinks.json')->assertOk()->assertJsonCount(3);
        $this->assertSame(
            ['id.tehermasnack.belanja', 'id.tehermasnack.admin', 'id.tehermasnack.kasir'],
            array_column(array_column($res->json(), 'target'), 'package_name'),
        );
        // huruf besar (bentuk resmi), sidik rusak dibuang
        $this->assertSame([strtoupper($sidik)], $res->json('0.target.sha256_cert_fingerprints'));
        $this->assertSame(['delegate_permission/common.handle_all_urls'], $res->json('0.relation'));
    }

    public function test_link_download_terbaru_mengikuti_manifest_ota(): void
    {
        $this->get('/unduh/kasir/terbaru')->assertNotFound();
        $this->get('/unduh/gudang/terbaru')->assertNotFound();

        $folder = public_path('unduh/kasir');
        $berkas = $folder.'/versi.json';
        $adaSebelumnya = is_file($berkas);
        $this->assertFalse($adaSebelumnya, 'public/unduh/kasir/versi.json sudah ada di mesin ini; test tidak mau menimpanya');
        @mkdir($folder, 0777, true);
        try {
            file_put_contents($berkas, json_encode([
                'kodeVersi' => 3, 'namaVersi' => '1.0.2',
                'alamatApk' => 'https://tehermasnack.id/unduh/kasir/teh-erma-kasir-1.0.2-3.apk',
                'sha256' => str_repeat('a', 64), 'ukuranBita' => 10,
            ]));
            $this->get('/unduh/kasir/terbaru')
                ->assertRedirect('https://tehermasnack.id/unduh/kasir/teh-erma-kasir-1.0.2-3.apk');
        } finally {
            @unlink($berkas);
            @rmdir($folder);
            @rmdir(public_path('unduh'));
        }
    }

    public function test_layar_kasir_mati_di_browser_tetapi_terbuka_di_app_kasir(): void
    {
        Settings::set('kasir.web_enabled', false);

        $this->withHeader('User-Agent', self::UA_CHROME)->get('/kasir/masuk')->assertNotFound();
        $this->withHeader('User-Agent', $this->ua('admin'))->get('/kasir/masuk')->assertNotFound();
        $this->withHeader('User-Agent', self::UA_CHROME.' TehErmaApp (kasir)')->get('/kasir/masuk')->assertNotFound();

        $html = $this->withHeader('User-Agent', $this->ua('kasir'))->get('/kasir/masuk')->assertOk()->getContent();
        // layar kasir meminta layar tetap menyala dan melapor sidik akun (tamu sebelum login)
        $this->assertStringContainsString('<meta name="teherma:layar-menyala" content="aktif">', $html);
        $this->assertStringContainsString('<meta name="teherma:akun" content="tamu">', $html);
    }

    public function test_panel_admin_melapor_sidik_akun_tanpa_id_mentah(): void
    {
        $owner = User::factory()->owner()->create();

        // tamu di halaman login: bar tab app disembunyikan (kelima tab butuh login)
        $login = $this->get('/admin/login')->assertOk()->getContent();
        $this->assertStringContainsString('<meta name="teherma:akun" content="tamu">', $login);
        $this->assertStringContainsString('<meta name="teherma:bar-tab" content="sembunyi">', $login);

        $html = $this->actingAs($owner)->get('/admin')->assertOk()->getContent();
        $sidik = Aplikasi::sidikAkun($owner);
        $this->assertMatchesRegularExpression('/^[0-9a-f]{16}$/', $sidik);
        $this->assertStringContainsString('<meta name="teherma:akun" content="'.$sidik.'">', $html);
        $this->assertStringNotContainsString('teherma:bar-tab', $html);
        $this->assertNotSame($sidik, Aplikasi::sidikAkun(User::factory()->create()));
    }

    public function test_halaman_aplikasi_hp_di_panel_menampilkan_tiga_app(): void
    {
        $this->actingAs(User::factory()->owner()->create());

        $html = $this->get('/admin/aplikasi-hp')->assertOk()->getContent();
        foreach (['Teh Erma Snack', 'Admin Teh Erma', 'Kasir Teh Erma'] as $nama) {
            $this->assertStringContainsString($nama, $html);
        }
        // belum ada APK terbit di checkout test: tiap app ditandai, tidak ada link download palsu
        $this->assertSame(3, substr_count($html, 'Belum diterbitkan'));
        $this->assertStringNotContainsString('/unduh/kasir/terbaru', $html);
    }

    public function test_soundbox_meminta_layar_tetap_menyala(): void
    {
        $this->assertStringContainsString(
            '<meta name="teherma:layar-menyala" content="aktif">',
            $this->get('/soundbox')->assertOk()->getContent(),
        );
    }
}
