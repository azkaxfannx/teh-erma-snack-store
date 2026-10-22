<?php

namespace Tests\Feature\Shop;

use App\Support\LogoKurir;
use App\Support\Settings;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/** Logo asli kurir di strip beranda (permintaan owner 16 Okt 2026), dengan cadangan teks untuk kode tanpa logo. */
class LogoKurirTest extends TestCase
{
    use RefreshDatabase;

    public function test_logo_ada_untuk_sembilan_kurir_yang_dikenal_dan_kode_aneh_ditolak(): void
    {
        foreach (['jne', 'jnt', 'sicepat', 'pos', 'anteraja', 'tiki', 'ninja', 'lion', 'ide'] as $kode) {
            $logo = LogoKurir::untuk($kode);
            $this->assertNotNull($logo, "logo $kode");
            $this->assertStringContainsString("img/kurir/{$kode}.webp", $logo['url']);
            $this->assertSame(160, $logo['h'], "tinggi berkas $kode");
            $this->assertGreaterThan(100, $logo['w']);
        }
        $this->assertSame(LogoKurir::untuk('jne'), LogoKurir::untuk(' JNE '), 'kode dari RajaOngkir bisa huruf besar');
        $this->assertNull(LogoKurir::untuk('../../.env'));
        $this->assertNull(LogoKurir::untuk('tidakada'));
    }

    public function test_strip_beranda_menampilkan_logo_dengan_alt_dan_teks_untuk_kode_tanpa_logo(): void
    {
        $this->makeProduct(5);
        Settings::set('shipping.couriers', ['jne', 'sicepat', 'xyz']);

        $html = $this->get('/')->assertOk()->getContent();
        $strip = substr($html, (int) strpos($html, 'id="judul-kurir"'), 6000);

        $this->assertMatchesRegularExpression('#<img src="[^"]*img/kurir/jne\.webp[^"]*" alt="JNE" width="\d+" height="160"#', $strip);
        $this->assertMatchesRegularExpression('#<img src="[^"]*img/kurir/sicepat\.webp[^"]*" alt="SiCepat"#', $strip);
        // salinan kedua pita berjalan: tetap ber-alt untuk perayap (Seobility menghitung alt="" sebagai tanpa alt), dan
        // pembungkusnya aria-hidden supaya pembaca layar tidak membacanya dua kali
        $this->assertSame(2, preg_match_all('#<img src="[^"]*img/kurir/jne\.webp[^"]*" alt="JNE"#', $strip));
        $this->assertMatchesRegularExpression('#<div class="flex justify-start items-center w-fit shrink-0"\s+aria-hidden="true"\s*>\s*<img[^>]*alt="JNE"#', $strip);
        $this->assertStringNotContainsString('alt=""', $strip);
        $this->assertStringContainsString('>XYZ</span>', $strip);
        $this->assertStringNotContainsString('>JNE</span>', $strip);
    }
}
