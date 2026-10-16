<?php

namespace App\Console\Commands;

use App\Support\Seo;
use App\Support\SiteUrls;
use Illuminate\Console\Attributes\Description;
use Illuminate\Console\Attributes\Signature;
use Illuminate\Console\Command;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Storage;
use Throwable;

/**
 * Kabari mesin pencari anggota IndexNow (Bing, Yandex, Naver, Seznam, Yep) tentang URL yang baru, berubah, atau hilang,
 * supaya cepat dirayapi ulang tanpa menunggu jadwal mereka. Protokol: indexnow.org/documentation (POST JSON berisi
 * host, key, keyLocation, urlList; balasan 200 atau 202 = diterima). Google tidak memakai IndexNow, untuk Google
 * cukup sitemap.xml dan Search Console.
 *
 * Tanpa --semua: hanya URL yang lastmod-nya sesudah pengiriman terakhir, URL baru, dan URL yang hilang dari situs
 * (produk disembunyikan atau dihapus, supaya ikut dikeluarkan dari indeks). State disimpan di storage/app (bukan
 * cache), jadi tidak ikut terhapus saat deploy membersihkan cache.
 */
#[Signature('toko:indexnow {--semua : Kirim semua URL publik, bukan hanya yang berubah}')]
#[Description('Kirim URL yang berubah ke IndexNow (Bing, Yandex, dan lainnya)')]
class PingIndexNow extends Command
{
    public const ENDPOINT = 'https://api.indexnow.org/indexnow';

    public const STATE_FILE = 'indexnow.json';

    public function handle(): int
    {
        $base = parse_url((string) config('app.url'));
        $host = strtolower((string) ($base['host'] ?? ''));
        if (($base['scheme'] ?? '') !== 'https' || $host === '' || $host === 'localhost' || filter_var($host, FILTER_VALIDATE_IP)
            || str_ends_with($host, '.test') || str_ends_with($host, '.local')) {
            $this->warn("dilewati: APP_URL {$host} bukan domain publik ber-https");

            return self::SUCCESS;
        }

        $startedAt = now();
        $state = $this->state();
        $lastRun = isset($state['last_run']) ? Carbon::parse($state['last_run']) : null;
        $rows = SiteUrls::all();
        $current = array_column($rows, 'loc');

        if ($this->option('semua') || $lastRun === null) {
            $urls = $current;
        } else {
            $known = $state['urls'] ?? [];
            $changed = array_column(array_filter($rows, fn (array $r): bool => ! in_array($r['loc'], $known, true)
                || ($r['lastmod'] !== null && Carbon::parse($r['lastmod'])->gt($lastRun))), 'loc');
            $gone = array_values(array_diff($known, $current));
            $urls = array_values(array_unique([...$changed, ...$gone]));
        }

        if ($urls === []) {
            $this->info('tidak ada URL yang berubah');
            $this->saveState($startedAt, $current);

            return self::SUCCESS;
        }

        $key = Seo::indexNowKey();
        try {
            $response = Http::timeout(20)->acceptJson()->asJson()->post(self::ENDPOINT, [
                'host' => $host,
                'key' => $key,
                'keyLocation' => route('indexnow.key', $key),
                'urlList' => array_slice($urls, 0, 10000),
            ]);
        } catch (Throwable $e) {
            $this->error('IndexNow gagal dihubungi: '.$e->getMessage());

            return self::FAILURE;
        }

        if (! in_array($response->status(), [200, 202], true)) {
            $this->error('IndexNow menolak ('.$response->status().'): '.mb_substr($response->body(), 0, 300));

            return self::FAILURE;
        }

        $this->saveState($startedAt, $current);
        $this->info('IndexNow '.$response->status().': '.count($urls).' URL dikirim');

        return self::SUCCESS;
    }

    /** @return array{last_run?:string, urls?:list<string>} */
    private function state(): array
    {
        $disk = Storage::disk('local');
        if (! $disk->exists(self::STATE_FILE)) {
            return [];
        }

        return json_decode((string) $disk->get(self::STATE_FILE), true) ?: [];
    }

    /** @param list<string> $urls */
    private function saveState(\DateTimeInterface $at, array $urls): void
    {
        Storage::disk('local')->put(self::STATE_FILE, json_encode([
            'last_run' => $at->format(DATE_ATOM),
            'urls' => $urls,
        ], JSON_UNESCAPED_SLASHES | JSON_PRETTY_PRINT));
    }
}
