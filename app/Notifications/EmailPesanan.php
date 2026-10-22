<?php

namespace App\Notifications;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\EmailAman;
use App\Support\Money;
use App\Support\Phone;
use App\Support\Settings;
use App\Support\ShippingSchedule;
use Illuminate\Bus\Queueable;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Notifications\Messages\MailMessage;
use Illuminate\Notifications\Notification;
use Illuminate\Support\Facades\Notification as Notifier;

/**
 * Email status pesanan untuk pembeli toko online yang mengisi email saat checkout (kolom opsional). Lewat antrean:
 * scheduler menjalankan queue:work tiap menit, jadi checkout dan webhook Midtrans tidak menunggu SMTP. Pesanan
 * diambil ulang dari database saat dikirim (SerializesModels) dan shouldSend membuang email yang sudah basi, misalnya
 * "tinggal bayar" untuk pesanan yang keburu lunas.
 */
class EmailPesanan extends Notification implements ShouldQueue
{
    use Queueable;

    public const TERCATAT = 'tercatat';

    public const DIBAYAR = 'dibayar';

    public const DIKIRIM = 'dikirim';

    public const SELESAI = 'selesai';

    public const DIBATALKAN = 'dibatalkan';

    public function __construct(public Order $order, public string $jenis) {}

    /** Hanya pesanan toko online yang pembelinya mengisi email. Kasir, WhatsApp, dan reseller tidak dikirimi. */
    public static function layak(Order $order): bool
    {
        return $order->channel === OrderChannel::Web && filled($order->customer_email);
    }

    /** Antrekan email; gagal antre tidak pernah menggagalkan aksi pemanggilnya. */
    public static function kirim(Order $order, string $jenis): void
    {
        if (! self::layak($order)) {
            return;
        }

        EmailAman::kirim(
            fn () => Notifier::route('mail', [(string) $order->customer_email => $order->customer_name])->notify(new self($order, $jenis)),
            'pesanan '.$order->code.' '.$jenis,
        );
    }

    /** @return list<string> */
    public function via(object $notifiable): array
    {
        return ['mail'];
    }

    public function shouldSend(object $notifiable, string $channel): bool
    {
        $status = $this->order->status;

        return match ($this->jenis) {
            self::TERCATAT => $status === OrderStatus::PendingPayment,
            self::DIBAYAR => $status->isPaidLike(),
            self::DIKIRIM => filled($this->order->tracking_number),
            self::SELESAI => $status === OrderStatus::Completed,
            self::DIBATALKAN => $status === OrderStatus::Cancelled,
            default => false,
        };
    }

    public function toMail(object $notifiable): MailMessage
    {
        $order = $this->order->loadMissing(['items', 'payments']);
        $isi = $this->isi($order);

        return (new MailMessage)
            ->subject($isi['subject'])
            ->markdown('mail.pesanan', [
                'order' => $order,
                'judul' => $isi['judul'],
                'paragraf' => array_values(array_filter($isi['paragraf'])),
                'rincian' => $isi['rincian'],
                'tombol' => $isi['tombol'],
                'penutup' => array_values(array_filter($isi['penutup'] ?? [])),
                'toko' => Settings::storeName(),
            ]);
    }

    /** @return array{subject:string, judul:string, paragraf:list<?string>, rincian:bool, tombol:?array{label:string,url:string}, penutup?:list<?string>} */
    private function isi(Order $order): array
    {
        $toko = Settings::storeName();
        $wa = Phone::display(Settings::whatsapp());
        $lihat = ['label' => 'Lihat pesanan', 'url' => $order->statusUrl()];
        $belanja = ['label' => 'Lihat camilan', 'url' => route('products.index')];

        return match ($this->jenis) {
            self::TERCATAT => [
                'subject' => "Pesanan {$order->code} tercatat, tinggal bayar",
                'judul' => 'Pesananmu sudah tercatat',
                'paragraf' => [
                    "Terima kasih sudah belanja di {$toko}. Nomor pesananmu {$order->code}, totalnya ".Money::rupiah($order->total).'.',
                    $order->payment_due_at
                        ? 'Bayar sebelum '.$order->payment_due_at->copy()->timezone(ShippingSchedule::TIMEZONE)->translatedFormat('j F Y, H.i').' WIB. Lewat dari itu pesanan batal otomatis dan tidak ada biaya apa pun.'
                        : null,
                ],
                'rincian' => true,
                'tombol' => ['label' => 'Bayar sekarang', 'url' => $order->statusUrl()],
                'penutup' => ['Tombol di atas selalu membuka halaman status pesananmu, jadi simpan email ini.'],
            ],
            self::DIBAYAR => [
                'subject' => "Pembayaran pesanan {$order->code} diterima",
                'judul' => 'Pembayaranmu sudah kami terima',
                'paragraf' => $order->fulfillment === Fulfillment::Pickup
                    ? [
                        'Total '.Money::rupiah($order->total).' sudah lunas. Pesananmu kami siapkan untuk diambil di '.Settings::fullAddress().'.',
                        "Konfirmasi waktu ambil lewat WhatsApp {$wa} dulu, lalu tunjukkan nomor pesanan {$order->code} saat mengambil.",
                    ]
                    : [
                        'Total '.Money::rupiah($order->total).' sudah lunas. '.($order->paid_at
                            ? 'Pesananmu dijadwalkan dikirim '.ShippingSchedule::dispatchDate($order->paid_at)->locale('id')->translatedFormat('l, j F').'.'
                            : 'Pesananmu segera kami kemas.'),
                        'Nomor resi tampil di halaman pesanan begitu paket diserahkan ke kurir'.($order->courier_name ? ' '.trim($order->courier_name.' '.$order->courier_service) : '').'.',
                    ],
                'rincian' => true,
                'tombol' => $lihat,
            ],
            self::DIKIRIM => [
                'subject' => "Pesanan {$order->code} sudah dikirim",
                'judul' => 'Paketmu sudah di jalan',
                'paragraf' => [
                    'Pesananmu sudah diserahkan ke kurir'.($order->courier_name ? ' '.trim($order->courier_name.' '.$order->courier_service) : '').'. Nomor resinya '.$order->tracking_number.'.',
                    $order->courier_etd ? "Estimasi dari kurir {$order->courier_etd} sejak paket diserahkan." : null,
                ],
                'rincian' => false,
                'tombol' => ['label' => 'Lihat status pesanan', 'url' => $order->statusUrl()],
                'penutup' => [
                    'Kalau paket datang rusak atau isinya kurang, hubungi kami lewat WhatsApp '.$wa.' paling lambat '
                        .((int) Settings::get('returns.window_days', 2)).' hari kerja sesudah paket diterima. Foto atau video saat membuka paket mempercepat pengecekan.',
                ],
            ],
            self::SELESAI => [
                'subject' => "Pesanan {$order->code} selesai, selamat ngemil!",
                'judul' => 'Pesanan selesai. Selamat ngemil!',
                'paragraf' => [
                    "Terima kasih sudah belanja di {$toko}.",
                    $order->canBeReviewed()
                        ? 'Ceritakan pendapatmu soal camilannya. Ulasanmu tampil di halaman produk sesudah kami cek, dan membantu pembeli lain memilih.'
                        : null,
                ],
                'rincian' => false,
                'tombol' => $order->canBeReviewed() ? ['label' => 'Tulis ulasan', 'url' => $order->statusUrl().'#ulasan'] : $belanja,
            ],
            self::DIBATALKAN => [
                'subject' => "Pesanan {$order->code} dibatalkan",
                'judul' => 'Pesananmu dibatalkan',
                'paragraf' => [
                    $order->cancel_reason ? "Alasannya: {$order->cancel_reason}." : null,
                    $order->paidPayment()
                        ? 'Pembayaranmu sudah kami terima, jadi dananya kami kembalikan sesuai Kebijakan Pengembalian. Kami hubungi kamu lewat WhatsApp untuk prosesnya.'
                        : 'Belum ada pembayaran yang masuk untuk pesanan ini, jadi tidak ada yang perlu dikembalikan.',
                ],
                'rincian' => false,
                'tombol' => $order->paidPayment() ? $lihat : $belanja,
                'penutup' => ["Ada pertanyaan? Hubungi kami lewat WhatsApp {$wa}."],
            ],
        };
    }
}
