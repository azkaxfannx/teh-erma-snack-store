<?php

namespace Tests\Feature;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\PaymentNotStoppedException;
use App\Filament\Resources\Orders\Pages\ViewOrder;
use App\Livewire\Kasir\KasirPage;
use App\Models\Order;
use App\Models\Payment;
use App\Models\StockLevel;
use App\Models\User;
use App\Services\CheckoutService;
use App\Services\Midtrans\MidtransClient;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Settings;
use Filament\Actions\Testing\TestAction;
use Filament\Facades\Filament;
use Illuminate\Foundation\Testing\RefreshDatabase;
use Illuminate\Http\Client\ConnectionException;
use Illuminate\Http\Client\Request;
use Illuminate\Support\Facades\Http;
use Livewire\Livewire;
use Symfony\Component\Mailer\SentMessage;
use Tests\TestCase;

/**
 * Transaksi Midtrans yang masih menunggu WAJIB mati sebelum pesanan atau QR ditandai batal. 2 Nov 2026 di production:
 * cancel VA BNI pending dijawab 500 "Our system is recovering", kodenya mengabaikan hasil itu, dan pesanan tertulis batal
 * sementara nomor VA-nya masih bisa dibayar. Expire pada detik yang sama berhasil, tapi Midtrans menjawabnya dengan
 * status_code 407, yang dulu terbaca gagal.
 */
class MidtransStopPendingTest extends TestCase
{
    use RefreshDatabase;

    /** Jawaban cancel yang diterima production 2 Nov 2026 (HTTP 500, body status_code 500). */
    private const CANCEL_500 = [500, ['status_code' => '500', 'status_message' => 'Sorry. Our system is recovering from unexpected issues. Please retry.']];

    /** Jawaban expire yang berhasil di production 2 Nov 2026 (HTTP 200, body status_code 407). */
    private const EXPIRE_407 = [200, ['status_code' => '407', 'transaction_status' => 'expire', 'status_message' => 'Success, transaction is expired']];

    protected function setUp(): void
    {
        parent::setUp();
        Settings::set('stock.allow_negative', false);
        User::factory()->owner()->create();
    }

    /**
     * @param  array{0:int, 1:array<string, mixed>}  $cancel  [status HTTP, body] jawaban /cancel
     * @param  array{0:int, 1:array<string, mixed>}  $expire  [status HTTP, body] jawaban /expire
     */
    private function fakeMidtrans(array $cancel, array $expire, string $status = 'pending'): void
    {
        Http::fake([
            'rajaongkir.komerce.id/*' => Http::response(['meta' => ['code' => 200], 'data' => [
                ['name' => 'JNE', 'code' => 'jne', 'service' => 'REG', 'description' => 'Reguler', 'cost' => 12000, 'etd' => '2-3 day'],
            ]]),
            'app.sandbox.midtrans.com/snap/v1/transactions' => Http::response(['token' => 'snap-uji', 'redirect_url' => 'https://app.sandbox.midtrans.com/snap/v4/redirection/uji'], 201),
            'api.sandbox.midtrans.com/v2/charge' => Http::response([
                'status_code' => '201', 'transaction_status' => 'pending', 'acquirer' => 'gopay', 'qr_string' => '00020101021226',
                'actions' => [['name' => 'generate-qr-code', 'method' => 'GET', 'url' => 'https://api.sandbox.midtrans.com/v2/qris/uji/qr-code']],
            ]),
            'api.sandbox.midtrans.com/v2/*/status' => Http::response([
                'status_code' => $status === 'pending' ? '201' : '407', 'transaction_status' => $status, 'payment_type' => 'bank_transfer',
                'va_numbers' => [['bank' => 'bni', 'va_number' => '8578000000000001']],
            ]),
            'api.sandbox.midtrans.com/v2/*/cancel' => Http::response($cancel[1], $cancel[0]),
            'api.sandbox.midtrans.com/v2/*/expire' => Http::response($expire[1], $expire[0]),
        ]);
    }

    private function placeOrder(?string $email = 'budi@example.com'): Order
    {
        $product = $this->makeProduct(10);

        return app(CheckoutService::class)->placeWebOrder([$product->id => 2], array_filter([
            'name' => 'Budi Pembeli', 'phone' => '0812-3456-7890', 'email' => $email, 'fulfillment' => 'delivery',
            'address_line' => 'Jl. Melati No. 5', 'destination_id' => 19032,
            'destination_label' => 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213', 'city' => 'CILACAP',
            'courier_code' => 'jne', 'courier_service' => 'REG',
        ], fn ($v): bool => $v !== null));
    }

    private function terkirimKe(Payment $payment, string $aksi): bool
    {
        return Http::recorded(fn (Request $r): bool => str_ends_with($r->url(), '/v2/'.$payment->reference.'/'.$aksi))->isNotEmpty();
    }

    /** @return list<string> subjek email yang sungguh dikirim transport array */
    private function subjekEmail(): array
    {
        return app('mailer')->getSymfonyTransport()->messages()
            ->map(fn (SentMessage $m): string => (string) $m->getOriginalMessage()->getSubject())->values()->all();
    }

    public function test_stop_pending_membaca_kode_jawaban_midtrans_dengan_benar(): void
    {
        $jawaban = [];
        // dihitung di sini, bukan lewat Http::recorded(): request yang dijawab dengan ConnectionException tidak ikut tercatat
        $panggilan = [];
        Http::fake(function (Request $r) use (&$jawaban, &$panggilan) {
            foreach (['cancel', 'expire'] as $aksi) {
                if (str_ends_with($r->url(), '/'.$aksi)) {
                    $panggilan[] = $r->url();
                    $isi = $jawaban[$aksi];
                    if ($isi === 'putus') {
                        throw new ConnectionException('timeout');
                    }

                    return Http::response($isi[1], $isi[0]);
                }
            }

            return Http::response([], 404);
        });

        $kasus = [
            // nama => [jawaban cancel, jawaban expire, hasil yang benar, jumlah request]
            'cancel berhasil' => [[200, ['status_code' => '200', 'transaction_status' => 'cancel']], self::EXPIRE_407, true, 1],
            'sudah final, misalnya sudah expire' => [[412, ['status_code' => '412']], self::EXPIRE_407, true, 1],
            'cancel 500 lalu expire 407 (production 2 Nov)' => [self::CANCEL_500, self::EXPIRE_407, true, 2],
            'Snap yang metodenya belum dipilih' => [[404, ['status_code' => '404']], [404, ['status_code' => '404']], true, 2],
            'koneksi cancel putus lalu expire 407' => ['putus', self::EXPIRE_407, true, 2],
            'cancel dan expire sama-sama 500' => [self::CANCEL_500, self::CANCEL_500, false, 2],
            'key salah' => [[401, ['status_code' => '401']], [401, ['status_code' => '401']], false, 2],
        ];

        $midtrans = app(MidtransClient::class);
        foreach ($kasus as $nama => [$cancel, $expire, $harapan, $jumlah]) {
            $jawaban = ['cancel' => $cancel, 'expire' => $expire];
            $orderId = 'UJI-'.md5($nama);

            $this->assertSame($harapan, $midtrans->stopPending($orderId), $nama);
            $this->assertCount($jumlah, array_filter($panggilan, fn (string $url): bool => str_contains($url, '/v2/'.$orderId.'/')), $nama);
        }
    }

    public function test_batal_admin_mematikan_va_lewat_expire_saat_cancel_ditolak(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::EXPIRE_407);
        $order = $this->placeOrder();
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        app(OrderService::class)->cancel($order, 'Stok habis');

        $this->assertSame(OrderStatus::Cancelled, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Cancelled, $payment->fresh()->status);
        $this->assertSame(0, StockLevel::query()->value('reserved'));
        $this->assertTrue($this->terkirimKe($payment, 'cancel'));
        $this->assertTrue($this->terkirimKe($payment, 'expire'), 'VA yang gagal di-cancel wajib di-expire');
    }

    public function test_batal_admin_ditahan_kalau_transaksi_midtrans_tidak_bisa_dihentikan(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::CANCEL_500);
        $order = $this->placeOrder();
        $payment = app(CheckoutService::class)->startSnapPayment($order);

        try {
            app(OrderService::class)->cancel($order, 'Stok habis');
            $this->fail('Pesanan tidak boleh tertulis batal selama VA-nya masih bisa dibayar');
        } catch (PaymentNotStoppedException $e) {
            $this->assertStringContainsString($payment->reference, $e->getMessage());
        }

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
        $this->assertSame(PaymentStatus::Pending, $payment->fresh()->status);
        $this->assertSame(2, StockLevel::query()->value('reserved'));
    }

    public function test_tombol_batalkan_di_panel_memberi_tahu_admin_dan_tidak_membatalkan(): void
    {
        Filament::setCurrentPanel(Filament::getPanel('admin'));
        $this->fakeMidtrans(self::CANCEL_500, self::CANCEL_500);
        $order = $this->placeOrder();
        $payment = app(CheckoutService::class)->startSnapPayment($order);
        $this->actingAs(User::factory()->create());

        Livewire::test(ViewOrder::class, ['record' => $order->id])
            ->callAction(TestAction::make('cancel'), ['reason' => 'Stok habis'])
            ->assertNotified('Transaksi '.$payment->reference.' di Midtrans belum bisa dihentikan, jadi pesanan belum dibatalkan. Coba lagi beberapa menit lagi.');

        $this->assertSame(OrderStatus::PendingPayment, $order->fresh()->status);
    }

    public function test_batal_admin_sesudah_midtrans_expire_tidak_mengirim_kabar_batal_dua_kali(): void
    {
        $this->fakeMidtrans([412, ['status_code' => '412']], [412, ['status_code' => '412']], 'expire');
        $order = $this->placeOrder();
        app(CheckoutService::class)->startSnapPayment($order);

        app(OrderService::class)->cancel($order, 'Pembeli minta batal');

        $batal = array_values(array_filter($this->subjekEmail(), fn (string $s): bool => str_contains($s, 'dibatalkan')));
        $this->assertCount(1, $batal);
        $order->refresh();
        $this->assertSame(OrderStatus::Cancelled, $order->status);
        $this->assertSame('Pembeli minta batal', $order->cancel_reason);
        $this->assertSame(0, StockLevel::query()->value('reserved'));
    }

    public function test_percobaan_bayar_lain_yang_gagal_dihentikan_dicatat_untuk_admin(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::CANCEL_500);
        $order = $this->placeOrder();
        $lama = Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::MidtransSnap, 'reference' => $order->code.'-1-LAMA1',
            'attempt' => 1, 'status' => PaymentStatus::Pending, 'amount' => $order->total,
        ]);
        $baru = Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::MidtransSnap, 'reference' => $order->code.'-2-BARU2',
            'attempt' => 2, 'status' => PaymentStatus::Pending, 'amount' => $order->total,
        ]);

        app(PaymentService::class)->markPaid($baru);

        $order->refresh();
        $this->assertSame(OrderStatus::Paid, $order->status);
        $this->assertSame(PaymentStatus::Cancelled, $lama->fresh()->status);
        $this->assertStringContainsString('Percobaan bayar '.$lama->reference.' belum bisa dihentikan di Midtrans', (string) $order->admin_notes);
        $this->assertTrue($this->terkirimKe($lama, 'expire'));
    }

    public function test_percobaan_bayar_lain_yang_berhasil_dihentikan_tanpa_catatan(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::EXPIRE_407);
        $order = $this->placeOrder();
        $lama = Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::MidtransSnap, 'reference' => $order->code.'-1-LAMA1',
            'attempt' => 1, 'status' => PaymentStatus::Pending, 'amount' => $order->total,
        ]);
        $baru = Payment::query()->create([
            'order_id' => $order->id, 'method' => PaymentMethod::MidtransSnap, 'reference' => $order->code.'-2-BARU2',
            'attempt' => 2, 'status' => PaymentStatus::Pending, 'amount' => $order->total,
        ]);

        app(PaymentService::class)->markPaid($baru);

        $this->assertStringNotContainsString('belum bisa dihentikan', (string) $order->fresh()->admin_notes);
        $this->assertTrue($this->terkirimKe($lama, 'expire'));
    }

    public function test_kasir_tetap_di_layar_qr_kalau_qris_belum_bisa_dibatalkan(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::CANCEL_500);
        $product = $this->makeProduct(10);
        $this->actingAs(User::factory()->kasir()->create());

        $kasir = Livewire::test(KasirPage::class)
            ->set('openingCash', 0)->call('openShift')
            ->call('checkout', 'qris', [$product->id => 1])
            ->assertSet('screen', 'qris');

        $kasir->call('cancelQris')->assertSet('screen', 'qris');

        $this->assertStringContainsString('belum bisa dibatalkan di Midtrans', (string) $kasir->get('errorMessage'));
        $this->assertSame(PaymentStatus::Pending, Payment::query()->firstOrFail()->status);
    }

    public function test_kasir_batal_qris_lewat_expire_saat_cancel_ditolak(): void
    {
        $this->fakeMidtrans(self::CANCEL_500, self::EXPIRE_407);
        $product = $this->makeProduct(10);
        $this->actingAs(User::factory()->kasir()->create());

        Livewire::test(KasirPage::class)
            ->set('openingCash', 0)->call('openShift')
            ->call('checkout', 'qris', [$product->id => 1])
            ->call('cancelQris')
            ->assertSet('screen', 'jual')
            ->assertSet('errorMessage', null);

        $payment = Payment::query()->firstOrFail();
        $this->assertSame(PaymentStatus::Cancelled, $payment->status);
        $this->assertTrue($this->terkirimKe($payment, 'expire'));
    }
}
