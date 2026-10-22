<?php

namespace App\Console\Commands;

use App\Services\Midtrans\MidtransClient;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;

/**
 * Cek mode dan key Midtrans tanpa membuat transaksi (Status API untuk order acak). Dipakai sesudah key production
 * dipasang (scripts/server/set-env.ps1). Tidak pernah mencetak isi key, hanya bentuk dan panjangnya.
 */
#[Signature('midtrans:cek')]
#[Description('Cek mode dan key Midtrans tanpa membuat transaksi')]
class CekMidtrans extends Command
{
    public function handle(MidtransClient $midtrans): int
    {
        $this->line('mode: '.($midtrans->isProduction() ? 'PRODUCTION' : 'SANDBOX').' | merchant: '.((string) config('midtrans.merchant_id') ?: '-'));
        $this->line('server key: '.$this->bentuk($midtrans->serverKey()).' | client key: '.$this->bentuk($midtrans->clientKey()));
        $this->line('notifikasi: '.$midtrans->notificationUrl());

        $masalah = $midtrans->configProblem();
        if ($masalah !== null) {
            $this->error('MASALAH: '.$masalah);
        }

        $mode = $midtrans->isProduction() ? 'PRODUCTION' : 'SANDBOX';
        $uji = $midtrans->probeKey();
        if ($uji['ok']) {
            $this->info("KEY DITERIMA di mode {$mode}: Status API menjawab 404 untuk order acak (normal, key sah di mode ini).");
        } else {
            $this->error("KEY DITOLAK di mode {$mode}: kode ".$uji['kode'].($uji['pesan'] !== '' ? ' ('.$uji['pesan'].')' : '').'. Key salah, atau key dari mode lain.');
        }

        return $masalah === null && $uji['ok'] ? self::SUCCESS : self::FAILURE;
    }

    private function bentuk(string $key): string
    {
        if ($key === '') {
            return 'kosong';
        }

        // awalan Mid- dipakai production DAN sandbox akun baru, jadi bentuk ini cuma petunjuk; buktinya hasil Status API
        $jenis = match (true) {
            str_starts_with($key, 'SB-') => 'awalan SB- (sandbox akun lama)',
            str_starts_with($key, 'Mid-') => 'awalan Mid- (production, atau sandbox akun baru)',
            default => 'bentuk tidak dikenal',
        };

        return $jenis.', '.strlen($key).' karakter';
    }
}
