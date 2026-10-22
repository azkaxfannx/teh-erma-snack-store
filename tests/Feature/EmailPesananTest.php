<?php

namespace Tests\Feature;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Filament\Auth\RequestPasswordReset;
use App\Models\Order;
use App\Models\Payment;
use App\Models\User;
use App\Notifications\EmailPesanan;
use App\Services\CheckoutService;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Settings;
use Filament\Auth\Notifications\ResetPassword;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Notifications\AnonymousNotifiable;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Mail;
use Illuminate\Support\Facades\Notification;
use Livewire\Livewire;
use Symfony\Component\Mailer\Exception\TransportException;
use Symfony\Component\Mailer\SentMessage;
use Symfony\Component\Mailer\Transport\AbstractTransport;
use Tests\TestCase;

/**
 * Email toko lewat SMTP Gmail (owner 22 Okt 2026: "aturkan sekalian ... buat smtp gmail"). Email dibaca dari transport
 * array (yang SUNGGUH terkirim, termasuk render template, terjemahan, dan tema), bukan dari Notification::fake.
 */
class EmailPesananTest extends TestCase
{
    use RefreshDatabase;

    private User $owner;

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        $this->owner = User::factory()->owner()->create(['email' => 'pemilik@example.com']);
        Http::fake([
            'rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
            ]]),
            'api.sandbox.midtrans.com/*' => Http::response(['status_code' => '200']),
        ]);
        $this->travelTo(Carbon::parse('2026-10-22 10:00', 'Asia/Jakarta'));
    }

    private function pesan(?string $email = 'budi@example.com'): Order
    {
        $product = $this->makeProduct(10, ['name' => 'Keripik Ubi Ungu', 'price' => 10000]);

        return app(CheckoutService::class)->placeWebOrder([$product->id => 2], array_filter([
            'name' => 'Budi Pembeli', 'phone' => '0812-3456-7890', 'email' => $email, 'fulfillment' => 'delivery',
            'address_line' => 'Jl. Melati No. 5', 'destination_id' => 19032,
            'destination_label' => 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213', 'city' => 'CILACAP',
            'courier_code' => 'jne', 'courier_service' => 'REG',
        ], fn ($v): bool => $v !== null));
    }

    private function pembayaran(Order $order, int $percobaan = 1): Payment
    {
        return Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::MidtransSnap, 'reference' => $order->code.'-'.$percobaan.'-UJIAB',
            'attempt' => $percobaan, 'status' => PaymentStatus::Pending, 'amount' => $order->total,
        ]);
    }

    /** @return list<array{ke:string, subjek:string, html:string}> email yang sungguh dikirim transport array */
    private function terkirim(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()->map(fn (SentMessage $m): array => [
            'ke' => $m->getOriginalMessage()->getTo()[0]->getAddress(),
            'subjek' => $m->getOriginalMessage()->getSubject(),
            'html' => (string) $m->getOriginalMessage()->getHtmlBody(),
        ])->values()->all();
    }

    private function pakaiSmtpYangMenolak(): void
    {
        Mail::extend('menolak', fn () => new class extends AbstractTransport
        {
            protected function doSend(SentMessage $message): void
            {
                throw new TransportException('Expected response code "235" but got code "535", with message "535-5.7.8 Username and Password not accepted."');
            }

            public function __toString(): string
            {
                return 'menolak://';
            }
        });
        config(['mail.mailers.menolak' => ['transport' => 'menolak'], 'mail.default' => 'menolak']);
    }

    public function test_siklus_pesanan_web_mengirim_email_ke_pembeli_dan_toko(): void
    {
        $order = $this->pesan();
        app(PaymentService::class)->markPaid($this->pembayaran($order));
        $orders = app(OrderService::class);
        $orders->markProcessing($order);
        $orders->markShipped($order, 'JNE0012345678');
        $orders->markCompleted($order);

        $email = $this->terkirim();
        $this->assertSame([
            ['budi@example.com', "Pesanan {$order->code} tercatat, tinggal bayar"],
            ['tehermasnack@gmail.com', "Pesanan {$order->code} dibayar"],
            ['budi@example.com', "Pembayaran pesanan {$order->code} diterima"],
            ['budi@example.com', "Pesanan {$order->code} sudah dikirim"],
            ['budi@example.com', "Pesanan {$order->code} selesai, selamat ngemil!"],
        ], array_map(fn (array $e): array => [$e['ke'], $e['subjek']], $email));

        [$tercatat, $toko, $dibayar, $dikirim, $selesai] = $email;
        $this->assertStringContainsString('Bayar sekarang', $tercatat['html']);
        $this->assertStringContainsString($order->statusUrl(), $tercatat['html']);
        $this->assertStringContainsString('Jadwal kirim: Kamis, 22 Oktober.', $toko['html']);
        $this->assertStringContainsString('/admin/orders/'.$order->id, $toko['html']);
        $this->assertStringContainsString('Halo, Budi Pembeli!', $dibayar['html']);
        $this->assertStringContainsString('Pesananmu dijadwalkan dikirim Kamis, 22 Oktober.', $dibayar['html']);
        $this->assertStringContainsString('Keripik Ubi Ungu', $dibayar['html']);
        $this->assertStringContainsString('Rp32.000', $dibayar['html']);
        $this->assertStringContainsString('JNE0012345678', $dikirim['html']);
        $this->assertStringContainsString('Tulis ulasan', $selesai['html']);
        $this->assertStringContainsString($order->statusUrl().'#ulasan', $selesai['html']);

        // tema brand ter-inline, layout berbahasa Indonesia, tanpa sisa teks bawaan berbahasa Inggris
        $this->assertStringContainsString('#602a78', $dibayar['html']);
        $this->assertStringContainsString('Semua hak dilindungi.', $dibayar['html']);
        foreach (['All rights reserved', 'Regards', 'Hello!', "If you're having trouble"] as $inggris) {
            $this->assertStringNotContainsString($inggris, $dibayar['html'].$toko['html']);
        }
    }

    public function test_tanpa_email_pembeli_dan_penjualan_kasir_tidak_mengirim_email_pembeli(): void
    {
        $order = $this->pesan(null);
        app(PaymentService::class)->markPaid($this->pembayaran($order));
        $this->assertSame(['tehermasnack@gmail.com'], array_column($this->terkirim(), 'ke'));

        // penjualan kasir: lonceng tetap, email toko tidak (inbox tidak banjir), email pembeli tidak ada
        $kasir = Order::query()->create([
            'code' => 'TES-POS-0001', 'channel' => OrderChannel::Pos, 'status' => OrderStatus::PendingPayment,
            'fulfillment' => Fulfillment::Pickup, 'customer_name' => 'Pembeli kasir', 'customer_email' => 'kasir-pembeli@example.com',
            'subtotal' => 10000, 'total' => 10000,
        ]);
        app(PaymentService::class)->markPaid($this->pembayaran($kasir));
        $this->assertCount(1, $this->terkirim());
        $this->assertSame(2, $this->owner->notifications()->count());
    }

    public function test_batal_otomatis_karena_batas_bayar_habis_dikirim_sekali(): void
    {
        $order = $this->pesan();
        $pertama = $this->pembayaran($order, 1);
        $kedua = $this->pembayaran($order, 2);
        $layanan = app(PaymentService::class);

        $layanan->markFailed($pertama, PaymentStatus::Expired, 'Batas waktu bayar habis');
        $layanan->markFailed($kedua, PaymentStatus::Expired, 'Batas waktu bayar habis');
        $layanan->markFailed($pertama, PaymentStatus::Expired, 'Batas waktu bayar habis');

        $batal = array_values(array_filter($this->terkirim(), fn (array $e): bool => str_contains($e['subjek'], 'dibatalkan')));
        $this->assertCount(1, $batal);
        $this->assertStringContainsString('Alasannya: Batas waktu bayar habis.', $batal[0]['html']);
        $this->assertStringContainsString('Belum ada pembayaran yang masuk', $batal[0]['html']);
    }

    public function test_email_yang_basi_tidak_dikirim(): void
    {
        $order = $this->pesan();
        $order->forceFill(['status' => OrderStatus::Paid, 'paid_at' => now()])->save();
        $tujuan = new AnonymousNotifiable;

        $this->assertFalse((new EmailPesanan($order, EmailPesanan::TERCATAT))->shouldSend($tujuan, 'mail'));
        $this->assertTrue((new EmailPesanan($order, EmailPesanan::DIBAYAR))->shouldSend($tujuan, 'mail'));
        $this->assertFalse((new EmailPesanan($order, EmailPesanan::DIKIRIM))->shouldSend($tujuan, 'mail'));
    }

    public function test_smtp_menolak_tidak_menggagalkan_checkout_dan_pembayaran(): void
    {
        $this->pakaiSmtpYangMenolak();

        $order = $this->pesan();
        $this->assertTrue(app(PaymentService::class)->markPaid($this->pembayaran($order)));

        $this->assertSame(OrderStatus::Paid, $order->fresh()->status);
        $this->assertSame(1, $this->owner->notifications()->count());
    }

    public function test_command_uji_email_melaporkan_hasil_smtp(): void
    {
        $this->artisan('toko:uji-email')->expectsOutputToContain('TERKIRIM')->assertExitCode(0);
        $this->assertSame('tehermasnack@gmail.com', $this->terkirim()[0]['ke']);

        $this->pakaiSmtpYangMenolak();
        $this->artisan('toko:uji-email')->expectsOutputToContain('GAGAL')->assertExitCode(1);
    }

    public function test_lupa_password_admin_berbahasa_indonesia_dan_tidak_membocorkan_akun(): void
    {
        $this->get('/admin/login')->assertOk()->assertSee('Lupa password?');
        $this->get('/admin/password-reset/request')->assertOk()->assertSee('Lupa password?')->assertDontSee('kata sandi')->assertDontSee('Kata sandi');

        Notification::fake();
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => 'tidak-ada@example.com'])->call('request')
            ->assertNotified('Permintaan reset password sudah kami terima.');
        Livewire::test(RequestPasswordReset::class)->fillForm(['email' => 'pemilik@example.com'])->call('request')
            ->assertNotified('Permintaan reset password sudah kami terima.');
        Notification::assertSentTo($this->owner, ResetPassword::class);
        Notification::assertCount(1);

        $reset = new ResetPassword('token-uji');
        $reset->url = 'https://tehermasnack.id/admin/password-reset/reset?token=token-uji';
        $pesan = $reset->toMail($this->owner);
        $html = (string) $pesan->render();
        $this->assertSame('Reset password', $pesan->subject);
        $this->assertStringContainsString('Kamu menerima email ini karena ada permintaan reset password untuk akunmu.', $html);
        $this->assertStringContainsString('Link reset password ini berlaku 60 menit.', $html);
        $this->assertStringContainsString('Kalau tombol', $html);
    }
}
