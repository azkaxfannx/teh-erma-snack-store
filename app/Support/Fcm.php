<?php

namespace App\Support;

use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Kirim push notification lewat Firebase Cloud Messaging HTTP v1, tanpa package tambahan.
 *
 * Kredensialnya file JSON service account project Firebase `teh-erma-snack` (config services.fcm.kredensial, bawaan
 * storage/app/private/firebase/teh-erma-snack-adminsdk.json, di luar git dan di luar folder publik). Alurnya resmi
 * Google OAuth 2.0 untuk service account: JWT RS256 bertanda tangan private key ditukar access token (berlaku 1 jam,
 * disimpan cache 50 menit), lalu POST ke projects/{project}/messages:send.
 *
 * Tidak pernah mencetak token perangkat, access token, atau isi kredensial ke log.
 */
final class Fcm
{
    public const SCOPE = 'https://www.googleapis.com/auth/firebase.messaging';

    public const TERKIRIM = 'terkirim';

    /** Token sudah tidak berlaku (app dihapus, data app dibersihkan): perangkatnya dibuang. */
    public const TOKEN_MATI = 'token-mati';

    public const GAGAL = 'gagal';

    /** @return array{client_email: string, private_key: string, project_id: string, token_uri?: string}|null */
    public static function kredensial(): ?array
    {
        $jalur = config('services.fcm.kredensial');
        if (! is_string($jalur) || $jalur === '' || ! is_file($jalur)) {
            return null;
        }
        $isi = json_decode((string) file_get_contents($jalur), true);

        return is_array($isi) && is_string($isi['client_email'] ?? null) && is_string($isi['private_key'] ?? null)
            && is_string($isi['project_id'] ?? null) ? $isi : null;
    }

    public static function aktif(): bool
    {
        return self::kredensial() !== null;
    }

    /**
     * @param  array<string, string>  $data  data tambahan untuk app (mis. `tautan` yang dibuka saat notifikasi diketuk)
     * @return self::TERKIRIM|self::TOKEN_MATI|self::GAGAL
     */
    public static function kirim(string $token, string $judul, string $isi, array $data = [], string $saluran = 'umum'): string
    {
        $kredensial = self::kredensial();
        $akses = $kredensial ? self::aksesToken($kredensial) : null;
        if (! $kredensial || ! $akses) {
            return self::GAGAL;
        }

        try {
            $jawaban = Http::withToken($akses)
                ->timeout(10)
                ->acceptJson()
                ->post('https://fcm.googleapis.com/v1/projects/'.$kredensial['project_id'].'/messages:send', [
                    'message' => [
                        'token' => $token,
                        'notification' => ['title' => $judul, 'body' => $isi],
                        'data' => (object) array_map('strval', $data),
                        'android' => [
                            'priority' => 'high',
                            'notification' => ['channel_id' => $saluran],
                        ],
                    ],
                ]);
        } catch (Throwable $e) {
            Log::warning('FCM: request kirim gagal', ['galat' => $e::class]);

            return self::GAGAL;
        }

        if ($jawaban->successful()) {
            return self::TERKIRIM;
        }

        $kode = collect((array) $jawaban->json('error.details', []))->pluck('errorCode')->filter()->first();
        // UNREGISTERED (404): app dihapus atau token diganti. INVALID_ARGUMENT untuk token yang bentuknya rusak.
        if ($jawaban->status() === 404 || $kode === 'UNREGISTERED'
            || ($kode === 'INVALID_ARGUMENT' && str_contains((string) $jawaban->json('error.message'), 'registration token'))) {
            return self::TOKEN_MATI;
        }
        if ($jawaban->status() === 401) {
            Cache::forget(self::kunciCache($kredensial));
        }
        Log::warning('FCM: kirim ditolak', ['status' => $jawaban->status(), 'kode' => $kode]);

        return self::GAGAL;
    }

    /** @param  array{client_email: string, private_key: string, token_uri?: string}  $kredensial */
    private static function aksesToken(array $kredensial): ?string
    {
        try {
            return Cache::remember(self::kunciCache($kredensial), now()->addMinutes(50), function () use ($kredensial): ?string {
                $sekarang = time();
                $alamatToken = $kredensial['token_uri'] ?? 'https://oauth2.googleapis.com/token';
                $kepala = self::base64url((string) json_encode(['alg' => 'RS256', 'typ' => 'JWT']));
                $klaim = self::base64url((string) json_encode([
                    'iss' => $kredensial['client_email'],
                    'scope' => self::SCOPE,
                    'aud' => $alamatToken,
                    'iat' => $sekarang,
                    'exp' => $sekarang + 3600,
                ]));
                $tanda = '';
                if (! openssl_sign($kepala.'.'.$klaim, $tanda, $kredensial['private_key'], OPENSSL_ALGO_SHA256)) {
                    Log::warning('FCM: private key service account tidak bisa dipakai menandatangani');

                    return null;
                }

                $jawaban = Http::asForm()->timeout(10)->post($alamatToken, [
                    'grant_type' => 'urn:ietf:params:oauth:grant-type:jwt-bearer',
                    'assertion' => $kepala.'.'.$klaim.'.'.self::base64url($tanda),
                ]);
                $akses = $jawaban->json('access_token');
                if (! $jawaban->successful() || ! is_string($akses) || $akses === '') {
                    Log::warning('FCM: access token ditolak', ['status' => $jawaban->status(), 'galat' => $jawaban->json('error')]);

                    return null;
                }

                return $akses;
            });
        } catch (Throwable $e) {
            Log::warning('FCM: access token gagal diambil', ['galat' => $e::class]);

            return null;
        }
    }

    /** @param  array{client_email: string}  $kredensial */
    private static function kunciCache(array $kredensial): string
    {
        return 'fcm:akses:'.sha1($kredensial['client_email']);
    }

    private static function base64url(string $data): string
    {
        return rtrim(strtr(base64_encode($data), '+/', '-_'), '=');
    }
}
