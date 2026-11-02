<?php

namespace App\Services\Midtrans;

use Illuminate\Http\Client\PendingRequest;
use Illuminate\Http\Client\Response;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use RuntimeException;
use Throwable;

/**
 * HTTP client Midtrans: Snap (toko online), Core API charge QRIS (kasir), Status API, cancel, expire.
 * Auth: Basic dengan Server Key sebagai username dan password kosong. Fakta dan trap: skill midtrans-integrasi.
 */
class MidtransClient
{
    public function serverKey(): string
    {
        return (string) config('midtrans.server_key');
    }

    public function clientKey(): string
    {
        return (string) config('midtrans.client_key');
    }

    public function snapJsUrl(): string
    {
        return (string) config('midtrans.snap_js');
    }

    public function isProduction(): bool
    {
        return (bool) config('midtrans.is_production');
    }

    public function notificationUrl(): string
    {
        return (string) (config('midtrans.notification_url') ?: route('midtrans.notification'));
    }

    /**
     * Konfigurasi yang PASTI membuat pembayaran gagal, atau null. Hanya awalan "SB-" yang pasti sandbox (akun lama); key
     * sandbox akun baru berbentuk "Mid-server-"/"Mid-client-" sama dengan production (terukur 22 Okt 2026: key sandbox
     * tehermasnack.id berawalan Mid-), jadi kecocokan mode dibuktikan probeKey(), bukan dari awalan. Tidak pernah memuat
     * isi key. Dipakai midtrans:cek dan widget panel.
     */
    public function configProblem(): ?string
    {
        $server = $this->serverKey();
        $client = $this->clientKey();
        if ($server === '' || $client === '') {
            return 'Server key atau client key Midtrans belum diisi.';
        }

        $sandboxLama = str_starts_with($server, 'SB-');
        if ($sandboxLama !== str_starts_with($client, 'SB-')) {
            return 'Server key dan client key Midtrans beda bentuk (satu berawalan SB-, satu tidak): kemungkinan dari mode atau akun berbeda.';
        }
        if ($this->isProduction() && $sandboxLama) {
            return 'Mode production menyala, tapi key Midtrans masih key sandbox (awalan SB-).';
        }

        return null;
    }

    /**
     * Uji server key TANPA membuat transaksi: Status API untuk order_id acak. 404 "Transaction doesn't exist" = key
     * diterima di mode ini; 401 = key salah atau beda mode (terukur 16 Okt 2026: key sandbox ke production menjawab 401
     * "Unknown Merchant").
     *
     * @return array{ok: bool, kode: string, pesan: string}
     */
    public function probeKey(): array
    {
        try {
            $response = $this->http()->timeout(15)->get($this->apiUrl('/v2/CEK-KEY-'.bin2hex(random_bytes(4)).'/status'));
        } catch (Throwable $e) {
            return ['ok' => false, 'kode' => 'koneksi', 'pesan' => mb_substr($e->getMessage(), 0, 200)];
        }

        $kode = (string) ($response->json('status_code') ?? $response->status());

        return [
            'ok' => $kode === '404',
            'kode' => $kode,
            'pesan' => mb_substr((string) ($response->json('status_message') ?? ''), 0, 200),
        ];
    }

    /**
     * Buat transaksi Snap. Kembali token dan redirect_url.
     *
     * @return array{token:string, redirect_url:string}
     */
    public function createSnap(array $payload): array
    {
        $response = $this->http()
            ->withHeaders(['X-Override-Notification' => $this->notificationUrl()])
            ->post(rtrim((string) config('midtrans.snap_url'), '/').'/transactions', $payload);

        if (! $response->successful() || ! $response->json('token')) {
            $this->logFailure('snap', $response, $payload['transaction_details']['order_id'] ?? null);
            throw new RuntimeException($this->errorMessage($response));
        }

        return [
            'token' => (string) $response->json('token'),
            'redirect_url' => (string) $response->json('redirect_url'),
        ];
    }

    /** Charge Core API (dipakai untuk QRIS dinamis kasir). Kembali body response mentah. */
    public function charge(array $payload): array
    {
        $response = $this->http()
            ->withHeaders(['X-Override-Notification' => $this->notificationUrl()])
            ->post($this->apiUrl('/v2/charge'), $payload);

        $body = $response->json() ?? [];
        $code = (string) ($body['status_code'] ?? '');
        if (! $response->successful() || ! in_array($code, ['200', '201'], true)) {
            $this->logFailure('charge', $response, $payload['transaction_details']['order_id'] ?? null);
            throw new RuntimeException($this->errorMessage($response));
        }

        return $body;
    }

    /**
     * Status API. Null kalau transaksi belum ada di Midtrans (404, contohnya Snap yang metode bayarnya belum
     * dipilih pembeli) atau Midtrans tidak bisa dihubungi.
     */
    public function status(string $orderId): ?array
    {
        try {
            $response = $this->http()->timeout(10)->get($this->apiUrl('/v2/'.rawurlencode($orderId).'/status'));
        } catch (Throwable $e) {
            Log::warning('Midtrans status exception', ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return null;
        }

        $body = $response->json() ?? [];
        $code = (string) ($body['status_code'] ?? $response->status());
        if ($code === '404' || ! $response->successful() || ! isset($body['transaction_status'])) {
            return null;
        }

        return $body;
    }

    /**
     * Hentikan transaksi yang masih menunggu supaya tidak bisa dibayar lagi (nomor VA, QR, kode bayar). Cancel dulu,
     * kalau ditolak lanjut expire: 2 Nov 2026 di production cancel VA BNI pending dijawab 500 "Our system is
     * recovering" (docs menyatakan didukung), sedangkan expire pada detik yang sama berhasil.
     * True kalau transaksinya sudah mati: dibatalkan (200), dikedaluwarsakan (407), statusnya memang sudah tidak bisa
     * diubah (412, misalnya sudah expire), atau tidak pernah ada di Midtrans (404, Snap yang metodenya belum dipilih).
     */
    public function stopPending(string $orderId): bool
    {
        if (in_array($this->postAction($orderId, 'cancel'), ['200', '412'], true)) {
            return true;
        }

        return in_array($this->postAction($orderId, 'expire'), ['407', '412', '404'], true);
    }

    /** signature_key = SHA512(order_id + status_code + gross_amount + server key), dibandingkan timing-safe. */
    public function verifySignature(array $notification): bool
    {
        $signature = (string) ($notification['signature_key'] ?? '');
        if ($signature === '' || $this->serverKey() === '') {
            return false;
        }

        $expected = hash('sha512',
            (string) ($notification['order_id'] ?? '')
            .(string) ($notification['status_code'] ?? '')
            .(string) ($notification['gross_amount'] ?? '')
            .$this->serverKey()
        );

        return hash_equals($expected, $signature);
    }

    /**
     * status_code jawaban Midtrans (bisa beda dengan status HTTP: expire yang berhasil dijawab HTTP 200 dengan
     * status_code 407), atau null kalau koneksinya gagal.
     */
    private function postAction(string $orderId, string $action): ?string
    {
        try {
            $response = $this->http()->timeout(10)->post($this->apiUrl('/v2/'.rawurlencode($orderId).'/'.$action));
        } catch (Throwable $e) {
            Log::warning("Midtrans {$action} exception", ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return null;
        }

        $code = (string) ($response->json('status_code') ?? $response->status());
        if (! in_array($code, ['200', '407', '412', '404'], true)) {
            Log::warning("Midtrans {$action} ditolak", [
                'order_id' => $orderId,
                'status_code' => $code,
                'message' => mb_substr((string) $response->json('status_message'), 0, 300),
            ]);
        }

        return $code;
    }

    private function http(): PendingRequest
    {
        return Http::withBasicAuth($this->serverKey(), '')
            ->acceptJson()
            ->asJson()
            ->timeout(20);
    }

    private function apiUrl(string $path): string
    {
        return rtrim((string) config('midtrans.api_url'), '/').$path;
    }

    private function errorMessage(Response $response): string
    {
        $messages = $response->json('error_messages') ?? [$response->json('status_message') ?? 'Midtrans tidak merespons'];

        return 'Pembayaran belum bisa dibuat: '.implode('; ', array_map('strval', (array) $messages));
    }

    private function logFailure(string $what, Response $response, ?string $orderId): void
    {
        Log::error("Midtrans {$what} gagal", [
            'order_id' => $orderId,
            'status' => $response->status(),
            'body' => mb_substr($response->body(), 0, 1000),
        ]);
    }
}
