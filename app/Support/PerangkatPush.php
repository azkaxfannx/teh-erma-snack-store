<?php

namespace App\Support;

use App\Models\Order;
use App\Models\PushDevice;
use Illuminate\Http\Request;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Mencatat HP penerima push notification dari cookie `teherma_push`, yang diset app Android (app/lib/inti/push.dart)
 * di WebView-nya berisi token registrasi FCM. Jadi tidak ada endpoint pendaftaran: tiap halaman yang dibuka di app
 * sudah membawa tokennya.
 *
 *  - App admin dan kasir: perangkat ikut akun yang sedang login, dan kosong lagi begitu keluar, supaya HP yang sudah
 *    logout tidak menerima kabar pesanan.
 *  - App belanja: tanpa akun. Perangkat ditautkan ke pesanan yang halamannya dibuka di app itu (catat dengan $order),
 *    dan kabar status pesanan dikirim ke perangkat tautannya.
 *
 * Cookie ini PENANDA, bukan autentikasi, sama seperti User-Agent app (App\Support\Aplikasi): yang dikirim ke sebuah
 * perangkat hanya kabar untuk akun atau pesanan yang memang sudah bisa dibuka pemilik perangkat itu.
 */
final class PerangkatPush
{
    public const COOKIE = 'teherma_push';

    /** Token registrasi FCM: huruf, angka, titik dua, garis bawah, tanda hubung (sekitar 160 karakter). */
    private const POLA = '/^[A-Za-z0-9_:\-]{32,512}$/';

    public static function token(Request $request): ?string
    {
        $token = $request->cookie(self::COOKIE);

        return is_string($token) && preg_match(self::POLA, $token) ? $token : null;
    }

    /** Catat atau perbarui perangkat dari request ini; tautkan ke [order] bila disebut (halaman pesanan di app belanja). */
    public static function catat(Request $request, ?Order $order = null): ?PushDevice
    {
        $app = Aplikasi::jenis($request);
        $token = self::token($request);
        if ($app === null || $token === null) {
            return null;
        }
        $userId = $app === 'belanja' ? null : $request->user()?->getAuthIdentifier();

        // Tiap halaman membawa cookie yang sama: tulis ke database hanya bila keadaannya berubah, atau 10 menit sekali.
        $kunci = 'push:catat:'.hash('sha256', $token);
        $sidik = $app.'|'.($userId ?? '-');
        if ($order === null && Cache::get($kunci) === $sidik) {
            return null;
        }

        try {
            $perangkat = PushDevice::query()->updateOrCreate(
                ['token' => $token],
                ['app' => $app, 'user_id' => $userId, 'last_seen_at' => now()],
            );
            if ($order !== null && $app === 'belanja') {
                $perangkat->orders()->syncWithoutDetaching([$order->id => ['created_at' => now()]]);
            }
            Cache::put($kunci, $sidik, now()->addMinutes(10));

            return $perangkat;
        } catch (Throwable $e) {
            // dua request serentak dengan token baru: salah satunya kalah di indeks unik, dan itu tidak apa-apa
            Log::info('Perangkat push tidak tercatat', ['galat' => $e::class]);

            return null;
        }
    }
}
