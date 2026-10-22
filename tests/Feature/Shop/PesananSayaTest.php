<?php

namespace Tests\Feature\Shop;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\PesananSaya;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Tests\TestCase;

/**
 * "Pesanan saya" tanpa akun (tab Pesanan app belanja): pesanan yang dibuka di perangkat ini dicatat di cookie
 * terenkripsi, halaman hanya menampilkan pesanan yang tokennya cocok, dan pembeli bisa membuang pesanan dari daftar.
 */
class PesananSayaTest extends TestCase
{
    use RefreshDatabase;

    private function pesanan(string $code, OrderStatus $status, array $lain = []): Order
    {
        return Order::query()->create([
            'code' => $code, 'channel' => OrderChannel::Web, 'status' => $status, 'fulfillment' => Fulfillment::Delivery,
            'customer_name' => 'Sari', 'customer_phone' => '6281234567890', 'total' => 25000, ...$lain,
        ]);
    }

    private function cookie(Order ...$daftar): string
    {
        return json_encode(array_map(fn (Order $o): array => [$o->code, $o->access_token], $daftar));
    }

    public function test_tanpa_riwayat_tampil_keadaan_kosong_dengan_jalan_keluar(): void
    {
        $res = $this->get('/pesanan-saya')->assertOk();
        $this->assertSame('noindex, nofollow', $res->headers->get('X-Robots-Tag'));
        $html = $res->getContent();
        $this->assertStringContainsString('Belum ada pesanan di perangkat ini', $html);
        $this->assertStringContainsString('href="'.route('order.lookup').'"', $html);
        $this->assertStringContainsString('href="'.route('products.index').'"', $html);
        // tombol utama (Lihat camilan) TERAKHIR di DOM dan tampil terakhir: tanpa flex-col-reverse (STANDAR Y)
        $kosong = substr($html, strpos($html, 'Belum ada pesanan di perangkat ini'));
        $this->assertLessThan(strpos($kosong, 'Lihat camilan'), strpos($kosong, 'Cek pesanan'));
        $this->assertStringNotContainsString('flex-col-reverse', $kosong);
    }

    public function test_membuka_halaman_pesanan_mencatatnya_di_cookie_terbaru_di_depan(): void
    {
        $lama = $this->pesanan('TES-261001-0001', OrderStatus::Completed);
        $baru = $this->pesanan('TES-261002-0001', OrderStatus::PendingPayment);

        $res = $this->withCookie(PesananSaya::COOKIE, $this->cookie($lama))->get($baru->statusUrl())->assertOk();
        $cookie = collect($res->headers->getCookies())->first(fn ($c) => $c->getName() === PesananSaya::COOKIE);
        $this->assertNotNull($cookie, 'cookie pesanan_saya tidak dikirim');
        $this->assertTrue($cookie->isHttpOnly());
        // cookie terenkripsi middleware EncryptCookies: isi = prefix HMAC nama cookie + nilai
        $isi = json_decode(\Illuminate\Cookie\CookieValuePrefix::remove(decrypt($cookie->getValue(), false)), true);
        $this->assertSame([[$baru->code, $baru->access_token], [$lama->code, $lama->access_token]], $isi);
    }

    public function test_hanya_pesanan_bertoken_cocok_yang_tampil_dan_tab_mengelompokkan_status(): void
    {
        $bayar = $this->pesanan('TES-261020-0001', OrderStatus::PendingPayment);
        $kirim = $this->pesanan('TES-261020-0002', OrderStatus::Shipped, ['paid_at' => now(), 'shipped_at' => now()]);
        $selesai = $this->pesanan('TES-261020-0003', OrderStatus::Completed, ['paid_at' => now(), 'completed_at' => now()]);
        $batal = $this->pesanan('TES-261020-0004', OrderStatus::Cancelled);
        $orangLain = $this->pesanan('TES-261020-0005', OrderStatus::Paid);

        $palsu = json_encode([
            [$bayar->code, $bayar->access_token], [$kirim->code, $kirim->access_token],
            [$selesai->code, $selesai->access_token], [$batal->code, $batal->access_token],
            // token salah: pesanan orang lain TIDAK boleh tampil walau nomornya ada di cookie
            [$orangLain->code, str_repeat('x', 40)],
        ]);

        $html = $this->withCookie(PesananSaya::COOKIE, $palsu)->get('/pesanan-saya')->assertOk()->getContent();
        $this->assertStringNotContainsString($orangLain->code, $html);
        // tab pertama yang berisi dipilih, dengan jumlah di labelnya
        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*>\s*Berjalan<span[^>]*>\(2\)</span>#', $html);
        $this->assertStringContainsString($bayar->code, $html);
        $this->assertStringContainsString($kirim->code, $html);
        $this->assertStringNotContainsString($selesai->code, $html);
        // aksi utama per status
        $this->assertStringContainsString('Bayar sekarang', $html);
        $this->assertStringContainsString('Lacak pesanan', $html);
        $this->assertStringContainsString('href="'.$bayar->statusUrl().'"', $html);

        $batalHtml = $this->withCookie(PesananSaya::COOKIE, $palsu)->get('/pesanan-saya?tab=batal')->assertOk()->getContent();
        $this->assertStringContainsString($batal->code, $batalHtml);
        $this->assertStringNotContainsString($bayar->code, $batalHtml);
    }

    public function test_tab_bawaan_pindah_ke_kelompok_yang_berisi(): void
    {
        $selesai = $this->pesanan('TES-261021-0001', OrderStatus::Completed, ['paid_at' => now(), 'completed_at' => now()]);

        $html = $this->withCookie(PesananSaya::COOKIE, $this->cookie($selesai))->get('/pesanan-saya')->assertOk()->getContent();
        $this->assertMatchesRegularExpression('#aria-current="page"[^>]*>\s*Selesai<span#', $html);
        $this->assertStringContainsString($selesai->code, $html);
    }

    public function test_isi_cookie_rusak_dibuang_tanpa_error(): void
    {
        foreach (['bukan json', '{"a":1}', json_encode([['<script>', 'x']]), json_encode([[1, 2, 3]])] as $rusak) {
            $this->withCookie(PesananSaya::COOKIE, $rusak)->get('/pesanan-saya')->assertOk()
                ->assertSee('Belum ada pesanan di perangkat ini');
        }
    }

    public function test_hapus_dari_daftar_hanya_membuang_dari_perangkat(): void
    {
        $a = $this->pesanan('TES-261022-0001', OrderStatus::PendingPayment);
        $b = $this->pesanan('TES-261022-0002', OrderStatus::PendingPayment);

        $res = $this->withCookie(PesananSaya::COOKIE, $this->cookie($a, $b))
            ->post('/pesanan-saya/hapus', ['code' => $a->code, 'tab' => 'berjalan'])
            ->assertRedirect(route('orders.mine', ['tab' => 'berjalan']));
        $cookie = collect($res->headers->getCookies())->first(fn ($c) => $c->getName() === PesananSaya::COOKIE);
        $isi = json_decode(\Illuminate\Cookie\CookieValuePrefix::remove(decrypt($cookie->getValue(), false)), true);
        $this->assertSame([[$b->code, $b->access_token]], $isi);
        // pesanannya sendiri tidak tersentuh
        $this->assertDatabaseHas('orders', ['code' => $a->code, 'status' => OrderStatus::PendingPayment->value]);
    }

    public function test_lainnya_memuat_tautan_info_dan_versi_app_bila_dibuka_dari_app(): void
    {
        $browser = $this->get('/lainnya')->assertOk();
        $this->assertSame('noindex', $browser->headers->get('X-Robots-Tag'));
        $html = $browser->getContent();
        foreach ([route('orders.mine'), route('order.lookup'), route('faq'), route('contact'), route('reseller')] as $url) {
            $this->assertStringContainsString('href="'.$url.'"', $html);
        }
        $this->assertStringNotContainsString('versi 1.0.0', $html);

        $app = $this->withHeader('User-Agent', 'Mozilla/5.0 (Linux; Android 14) TehErmaApp/1.0.0 (belanja)')
            ->get('/lainnya')->assertOk()->getContent();
        $this->assertStringContainsString('versi 1.0.0', $app);
    }
}
