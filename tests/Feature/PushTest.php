<?php

namespace Tests\Feature;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Jobs\KirimPush;
use App\Models\Order;
use App\Models\PushDevice;
use App\Models\User;
use App\Notifications\AdminAlert;
use App\Notifications\EmailPesanan;
use App\Notifications\KabarPesanan;
use App\Support\Fcm;
use App\Support\PerangkatPush;
use Filament\Actions\Action;
use Filament\Notifications\Notification;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Bus;
use Illuminate\Support\Facades\Http;
use Tests\TestCase;

/**
 * Push notification Firebase Cloud Messaging ke tiga app Android: pencatatan HP lewat cookie teherma_push yang diset
 * app, pengiriman HTTP v1 dengan JWT service account (kunci RSA sungguhan, jadi tanda tangannya ikut teruji), token
 * mati dibuang, dan tiga titik kait (notifikasi panel ke admin, kabar status pesanan ke pembeli).
 */
class PushTest extends TestCase
{
    use RefreshDatabase;

    private const UA_CHROME = 'Mozilla/5.0 (Linux; Android 15; Pixel 6) AppleWebKit/537.36 (KHTML, like Gecko) Chrome/141.0 Mobile Safari/537.36';

    private string $kredensial = '';

    protected function setUp(): void
    {
        parent::setUp();
        // PHP Windows butuh openssl.cnf bawaannya untuk membuat kunci; di Linux config bawaan sistem sudah cukup
        $cnf = dirname(PHP_BINARY).'/extras/ssl/openssl.cnf';
        $opsi = ['private_key_bits' => 2048, 'private_key_type' => OPENSSL_KEYTYPE_RSA] + (is_file($cnf) ? ['config' => $cnf] : []);
        $kunci = openssl_pkey_new($opsi);
        $this->assertNotFalse($kunci, 'kunci RSA uji tidak bisa dibuat');
        openssl_pkey_export($kunci, $pem, null, $opsi);

        $this->kredensial = (string) tempnam(sys_get_temp_dir(), 'fcm');
        file_put_contents($this->kredensial, (string) json_encode([
            'type' => 'service_account',
            'project_id' => 'proyek-uji',
            'client_email' => 'uji@proyek-uji.iam.gserviceaccount.com',
            'private_key' => $pem,
            'token_uri' => 'https://oauth2.googleapis.com/token',
        ]));
        config(['services.fcm.kredensial' => $this->kredensial]);
    }

    protected function tearDown(): void
    {
        if (is_file($this->kredensial)) {
            unlink($this->kredensial);
        }
        parent::tearDown();
    }

    private function ua(string $app): string
    {
        return self::UA_CHROME.' TehErmaApp/1.0.0 ('.$app.')';
    }

    private function token(string $huruf = 'a'): string
    {
        return 'dTk'.str_repeat($huruf, 20).':APA91b'.str_repeat('Xy_-', 30);
    }

    private function pesanan(string $code, OrderStatus $status = OrderStatus::Paid, array $lain = []): Order
    {
        return Order::query()->create([
            'code' => $code, 'channel' => OrderChannel::Web, 'status' => $status, 'fulfillment' => Fulfillment::Delivery,
            'customer_name' => 'Sari', 'customer_phone' => '6281234567890', 'total' => 25000, ...$lain,
        ]);
    }

    private function palsukanGoogle(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'akses-uji', 'expires_in' => 3599]),
            'fcm.googleapis.com/*' => Http::response(['name' => 'projects/proyek-uji/messages/1']),
        ]);
    }

    // ------------------------------------------------------------------ pencatatan perangkat

    public function test_app_belanja_mencatat_perangkat_tanpa_akun(): void
    {
        $this->withUnencryptedCookie(PerangkatPush::COOKIE, $this->token())
            ->withHeader('User-Agent', $this->ua('belanja'))
            ->get('/faq')->assertOk();

        $p = PushDevice::query()->sole();
        $this->assertSame('belanja', $p->app);
        $this->assertNull($p->user_id);
        $this->assertSame($this->token(), $p->token);
    }

    public function test_browser_biasa_dan_token_rusak_tidak_dicatat(): void
    {
        // cookie ada tetapi bukan dari app
        $this->withUnencryptedCookie(PerangkatPush::COOKIE, $this->token())
            ->withHeader('User-Agent', self::UA_CHROME)->get('/faq')->assertOk();
        // dari app tetapi isinya bukan token FCM
        $this->withUnencryptedCookie(PerangkatPush::COOKIE, '<script>alert(1)</script>')
            ->withHeader('User-Agent', $this->ua('belanja'))->get('/faq')->assertOk();

        $this->assertSame(0, PushDevice::query()->count());
    }

    public function test_app_admin_ikut_akun_yang_login_dan_kosong_lagi_sesudah_keluar(): void
    {
        $pemilik = User::factory()->owner()->create();

        $this->actingAs($pemilik)->withUnencryptedCookie(PerangkatPush::COOKIE, $this->token())
            ->withHeader('User-Agent', $this->ua('admin'))->get('/admin')->assertOk();
        $this->assertSame($pemilik->id, PushDevice::query()->sole()->user_id);

        auth()->logout();
        $this->withUnencryptedCookie(PerangkatPush::COOKIE, $this->token())
            ->withHeader('User-Agent', $this->ua('admin'))->get('/admin/login')->assertOk();
        $this->assertNull(PushDevice::query()->sole()->user_id, 'HP yang sudah keluar masih terdaftar ke akun');
    }

    public function test_membuka_halaman_pesanan_di_app_belanja_menautkan_perangkat_ke_pesanan(): void
    {
        $order = $this->pesanan('TES-261023-0001', OrderStatus::PendingPayment);

        $this->withUnencryptedCookie(PerangkatPush::COOKIE, $this->token())
            ->withHeader('User-Agent', $this->ua('belanja'))->get($order->statusUrl())->assertOk();

        $this->assertSame([$order->id], PushDevice::query()->sole()->orders()->pluck('orders.id')->all());
    }

    // ------------------------------------------------------------------ pengiriman

    public function test_kirim_memakai_jwt_bertanda_tangan_lalu_pesan_http_v1(): void
    {
        $this->palsukanGoogle();

        $this->assertSame(Fcm::TERKIRIM, Fcm::kirim($this->token(), 'Judul', 'Isi', ['tautan' => 'https://contoh.test/x'], 'pesanan'));
        // access token disimpan: kiriman kedua tidak meminta token baru
        $this->assertSame(Fcm::TERKIRIM, Fcm::kirim($this->token('b'), 'Judul 2', 'Isi 2'));

        $permintaanToken = Http::recorded(fn (Request $r): bool => str_contains($r->url(), 'oauth2.googleapis.com'));
        $this->assertCount(1, $permintaanToken);
        [$tokenReq] = $permintaanToken->first();
        [$kepala, $klaim, $tanda] = explode('.', $tokenReq['assertion']);
        $isiKlaim = json_decode(base64_decode(strtr($klaim, '-_', '+/')), true);
        $this->assertSame(Fcm::SCOPE, $isiKlaim['scope']);
        $this->assertSame('uji@proyek-uji.iam.gserviceaccount.com', $isiKlaim['iss']);
        // tanda tangan RS256 sungguhan: dicek dengan kunci publik pasangannya
        $kredensial = json_decode((string) file_get_contents($this->kredensial), true);
        $publik = openssl_pkey_get_details(openssl_pkey_get_private($kredensial['private_key']))['key'];
        $this->assertSame(1, openssl_verify($kepala.'.'.$klaim, base64_decode(strtr($tanda, '-_', '+/')), $publik, OPENSSL_ALGO_SHA256));

        Http::assertSent(fn (Request $r): bool => $r->url() === 'https://fcm.googleapis.com/v1/projects/proyek-uji/messages:send'
            && $r->hasHeader('Authorization', 'Bearer akses-uji')
            && $r['message']['token'] === $this->token()
            && $r['message']['notification'] === ['title' => 'Judul', 'body' => 'Isi']
            // data dikirim sebagai object JSON (kosong pun tetap {}), jadi di sini masih stdClass
            && ((array) $r['message']['data'])['tautan'] === 'https://contoh.test/x'
            && $r['message']['android']['notification']['channel_id'] === 'pesanan');
    }

    public function test_token_mati_dibuang_token_sehat_tetap(): void
    {
        Http::fake([
            'oauth2.googleapis.com/token' => Http::response(['access_token' => 'akses-uji']),
            'fcm.googleapis.com/*' => function (Request $r) {
                return $r['message']['token'] === $this->token('m')
                    ? Http::response(['error' => ['code' => 404, 'message' => 'Requested entity was not found.', 'status' => 'NOT_FOUND',
                        'details' => [['@type' => 'type.googleapis.com/google.firebase.fcm.v1.FcmError', 'errorCode' => 'UNREGISTERED']]]], 404)
                    : Http::response(['name' => 'ok']);
            },
        ]);
        $mati = PushDevice::query()->create(['token' => $this->token('m'), 'app' => 'admin']);
        $sehat = PushDevice::query()->create(['token' => $this->token('s'), 'app' => 'admin']);

        (new KirimPush([$mati->id, $sehat->id], 'Judul', 'Isi'))->handle();

        $this->assertModelMissing($mati);
        $this->assertModelExists($sehat);
    }

    public function test_tanpa_kredensial_tidak_ada_yang_dikirim_dan_tidak_error(): void
    {
        config(['services.fcm.kredensial' => storage_path('tidak-ada.json')]);
        Bus::fake();
        PushDevice::query()->create(['token' => $this->token(), 'app' => 'admin']);

        KirimPush::ke(PushDevice::query(), 'Judul', 'Isi');

        Bus::assertNothingDispatched();
        $this->assertSame(Fcm::GAGAL, Fcm::kirim($this->token(), 'Judul', 'Isi'));
    }

    // ------------------------------------------------------------------ titik kait

    public function test_notifikasi_panel_disalin_ke_app_admin_penerimanya_saja(): void
    {
        Bus::fake();
        $pemilik = User::factory()->owner()->create();
        $kasir = User::factory()->kasir()->create();
        $hpPemilik = PushDevice::query()->create(['token' => $this->token('p'), 'app' => 'admin', 'user_id' => $pemilik->id]);
        PushDevice::query()->create(['token' => $this->token('k'), 'app' => 'admin', 'user_id' => $kasir->id]);
        PushDevice::query()->create(['token' => $this->token('t'), 'app' => 'admin', 'user_id' => null]);

        KirimPush::dariPanel(
            Notification::make()->title('Pesanan TES-1 dibayar')->body('Sari membayar Rp25.000.')
                ->actions([Action::make('lihat')->url('https://tehermasnack.id/admin/orders/1')]),
            AdminAlert::recipients(),
        );

        Bus::assertDispatchedAfterResponse(KirimPush::class, fn (KirimPush $job): bool => $job->perangkat === [$hpPemilik->id]
            && $job->judul === 'Pesanan TES-1 dibayar'
            && $job->isi === 'Sari membayar Rp25.000.'
            && $job->tautan === 'https://tehermasnack.id/admin/orders/1');
    }

    public function test_kabar_status_pesanan_ke_hp_yang_membuka_pesanan_itu(): void
    {
        Bus::fake();
        $order = $this->pesanan('TES-261023-0002', OrderStatus::Shipped, ['courier_name' => 'SiCepat', 'tracking_number' => '004123']);
        $lain = $this->pesanan('TES-261023-0003');
        $hp = PushDevice::query()->create(['token' => $this->token('h'), 'app' => 'belanja']);
        $hp->orders()->attach($order->id);
        PushDevice::query()->create(['token' => $this->token('l'), 'app' => 'belanja'])->orders()->attach($lain->id);

        KabarPesanan::kirim($order, EmailPesanan::DIKIRIM);

        Bus::assertDispatchedAfterResponse(KirimPush::class, fn (KirimPush $job): bool => $job->perangkat === [$hp->id]
            && $job->judul === 'Pesanan TES-261023-0002 dikirim'
            && $job->isi === 'SiCepat, nomor resi 004123.'
            && $job->tautan === $order->statusUrl());
    }

    public function test_pesanan_tercatat_tidak_dikabari_lewat_push(): void
    {
        Bus::fake();
        $order = $this->pesanan('TES-261023-0004', OrderStatus::PendingPayment);
        PushDevice::query()->create(['token' => $this->token(), 'app' => 'belanja'])->orders()->attach($order->id);

        KabarPesanan::kirim($order, EmailPesanan::TERCATAT);

        Bus::assertNotDispatched(KirimPush::class);
    }
}
