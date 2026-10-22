<?php

namespace App\Console\Commands;

use App\Models\PushDevice;
use App\Support\Fcm;
use App\Support\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Kirim satu push notification uji SINKRON ke semua HP sebuah app, dan tampilkan hasil per perangkat. Tidak mencetak
 * token perangkat maupun isi kredensial. Token yang sudah mati dibuang, sama seperti pengiriman biasa.
 */
#[Signature('toko:uji-push {app : belanja, admin, atau kasir} {--tautan= : link yang dibuka saat notifikasi diketuk}')]
#[Description('Kirim push notification uji ke semua HP sebuah app dan tampilkan hasilnya')]
class UjiPush extends Command
{
    public function handle(): int
    {
        $app = (string) $this->argument('app');
        if (! in_array($app, ['belanja', 'admin', 'kasir'], true)) {
            $this->error('App harus belanja, admin, atau kasir.');

            return self::FAILURE;
        }
        if (! Fcm::aktif()) {
            $this->error('Kredensial FCM tidak ada (services.fcm.kredensial).');

            return self::FAILURE;
        }

        $perangkat = PushDevice::query()->where('app', $app)->orderBy('id')->get();
        if ($perangkat->isEmpty()) {
            $this->warn('Belum ada HP app '.$app.' yang tercatat. Buka app-nya sekali dulu.');

            return self::FAILURE;
        }

        $tautan = (string) ($this->option('tautan') ?: url('/'));
        $judul = 'Tes notifikasi '.Settings::storeName();
        $isi = 'Kalau ini muncul, push notification app '.$app.' sudah jalan ('.now()->timezone('Asia/Jakarta')->format('H.i').' WIB).';

        $terkirim = 0;
        foreach ($perangkat as $p) {
            $hasil = Fcm::kirim($p->token, $judul, $isi, ['tautan' => $tautan]);
            if ($hasil === Fcm::TOKEN_MATI) {
                $p->delete();
            }
            $terkirim += $hasil === Fcm::TERKIRIM ? 1 : 0;
            $this->line('perangkat #'.$p->id.' | akun '.($p->user_id ?? '-').' | terakhir dilihat '
                .($p->last_seen_at?->timezone('Asia/Jakarta')->format('Y-m-d H:i') ?? '-').' | '.$hasil);
        }
        $this->info($terkirim.' dari '.$perangkat->count().' perangkat TERKIRIM');

        return $terkirim > 0 ? self::SUCCESS : self::FAILURE;
    }
}
