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

    /** Batalkan transaksi pending (QRIS kasir yang tidak jadi dibayar). Mengembalikan true kalau berhasil atau memang sudah final. */
    public function cancel(string $orderId): bool
    {
        return $this->postAction($orderId, 'cancel');
    }

    public function expire(string $orderId): bool
    {
        return $this->postAction($orderId, 'expire');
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

    private function postAction(string $orderId, string $action): bool
    {
        try {
            $response = $this->http()->timeout(10)->post($this->apiUrl('/v2/'.rawurlencode($orderId).'/'.$action));
        } catch (Throwable $e) {
            Log::warning("Midtrans {$action} exception", ['order_id' => $orderId, 'message' => $e->getMessage()]);

            return false;
        }

        $code = (string) ($response->json('status_code') ?? $response->status());

        // 200 = berhasil; 412 = status sudah tidak bisa diubah; 404 = transaksi tidak ada di Midtrans
        return in_array($code, ['200', '412', '404'], true);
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
