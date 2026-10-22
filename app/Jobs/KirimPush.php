<?php

namespace App\Jobs;

use App\Models\PushDevice;
use App\Models\User;
use App\Support\Fcm;
use Filament\Notifications\Notification as PanelNotification;
use Illuminate\Contracts\Queue\ShouldQueue;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Foundation\Queue\Queueable;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Push notification ke sekumpulan perangkat (tabel push_devices) lewat Firebase Cloud Messaging.
 *
 * Dijalankan SESUDAH jawaban request terkirim (dispatchAfterResponse), bukan lewat antrean yang diproses scheduler tiap
 * menit: kabar "pesanan dibayar" dan "QRIS masuk" tidak boleh telat semenit. Token yang sudah mati dibuang.
 */
final class KirimPush implements ShouldQueue
{
    use Queueable;

    /** Saluran notifikasi Android (dibuat app di MainActivity.kt; namanya tampil di Pengaturan HP). */
    public const SALURAN_PESANAN = 'pesanan';

    public const SALURAN_PEMBAYARAN = 'pembayaran';

    /** @param  list<int>  $perangkat */
    public function __construct(
        public array $perangkat,
        public string $judul,
        public string $isi,
        public ?string $tautan = null,
        public string $saluran = self::SALURAN_PESANAN,
    ) {}

    public function handle(): void
    {
        if (! Fcm::aktif()) {
            return;
        }
        $data = $this->tautan ? ['tautan' => $this->tautan] : [];
        PushDevice::query()->whereIn('id', $this->perangkat)->get()->each(function (PushDevice $perangkat) use ($data): void {
            if (Fcm::kirim($perangkat->token, $this->judul, $this->isi, $data, $this->saluran) === Fcm::TOKEN_MATI) {
                $perangkat->delete();
            }
        });
    }

    /**
     * Kirim ke perangkat hasil query. Gagal apa pun (kredensial belum ada, database) tidak pernah menggagalkan
     * pemanggilnya: pembayaran tetap tercatat walau push tidak terkirim.
     *
     * @param  Builder<PushDevice>  $perangkat
     */
    public static function ke(Builder $perangkat, string $judul, string $isi, ?string $tautan = null, string $saluran = self::SALURAN_PESANAN): void
    {
        try {
            if (! Fcm::aktif()) {
                return;
            }
            $ids = $perangkat->pluck('id')->map(fn ($id): int => (int) $id)->values()->all();
            if ($ids !== []) {
                self::dispatchAfterResponse($ids, $judul, $isi, $tautan, $saluran);
            }
        } catch (Throwable $e) {
            Log::warning('Push tidak terkirim', ['judul' => $judul, 'galat' => $e::class]);
        }
    }

    /**
     * Salinan push dari notifikasi lonceng panel (App\Notifications\AdminAlert) ke app admin di HP penerimanya: judul,
     * isi, dan link-nya sama dengan yang di panel, seperti salinan email (App\Notifications\EmailToko).
     *
     * @param  Collection<int, User>  $penerima
     */
    public static function dariPanel(PanelNotification $notifikasi, Collection $penerima): void
    {
        if ($penerima->isEmpty()) {
            return;
        }
        $tautan = null;
        try {
            foreach ($notifikasi->getActions() as $aksi) {
                if (method_exists($aksi, 'getUrl') && ($tautan = $aksi->getUrl())) {
                    break;
                }
            }
        } catch (Throwable) {
            $tautan = null;
        }

        self::ke(
            PushDevice::query()->where('app', 'admin')->whereIn('user_id', $penerima->pluck('id')->all()),
            (string) $notifikasi->getTitle(),
            trim(strip_tags((string) $notifikasi->getBody())),
            is_string($tautan) ? $tautan : null,
        );
    }
}
