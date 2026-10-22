<?php

namespace App\Console\Commands;

use App\Support\Settings;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Facades\Mail;
use Throwable;

/**
 * Kirim satu email uji SINKRON (tanpa antrean) supaya hasil SMTP langsung terlihat. Penerima bawaan = email toko
 * (Pengaturan Toko store.email), jadi uji tidak pernah mengirim ke pihak luar. Tidak mencetak password atau key apa pun.
 */
#[Signature('toko:uji-email {to? : penerima, bawaan email toko}')]
#[Description('Kirim email uji lewat mailer aktif dan tampilkan hasilnya')]
class UjiEmail extends Command
{
    public function handle(): int
    {
        $to = trim((string) ($this->argument('to') ?: Settings::get('store.email')));
        if (! filter_var($to, FILTER_VALIDATE_EMAIL)) {
            $this->error('Alamat penerima tidak valid.');

            return self::FAILURE;
        }

        $mailer = (string) config('mail.default');
        $this->line('mailer: '.$mailer.' | host: '.(string) config("mail.mailers.{$mailer}.host").' | port: '.(string) config("mail.mailers.{$mailer}.port")
            .' | from: '.(string) config('mail.from.address').' | ke: '.$to);

        $subjek = 'Tes email '.Settings::storeName().' '.now()->timezone('Asia/Jakarta')->format('Y-m-d H:i').' WIB';
        try {
            Mail::raw("Email uji dari website ".Settings::storeName().". Kalau email ini sampai, pengiriman email toko sudah jalan.", function ($m) use ($to, $subjek): void {
                $m->to($to)->subject($subjek);
            });
        } catch (Throwable $e) {
            $this->error('GAGAL: '.$e::class.': '.mb_substr($e->getMessage(), 0, 300));

            return self::FAILURE;
        }

        $this->info('TERKIRIM: "'.$subjek.'"');

        return self::SUCCESS;
    }
}
