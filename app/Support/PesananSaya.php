<?php

namespace App\Support;

use App\Enums\OrderStatus;
use App\Models\Order;
use Illuminate\Http\Request;
use Illuminate\Support\Collection;
use Illuminate\Support\Facades\Cookie;

/**
 * "Pesanan saya" tanpa akun: daftar pesanan yang pernah DIBUAT atau DIBUKA di browser (atau app belanja) ini, dari
 * cookie terenkripsi berisi pasangan nomor pesanan dan token halaman pesanan. Token itu sudah jadi kunci halaman
 * pesanan (link /pesanan/{kode}/{token}), jadi cookie ini tidak membuka apa pun yang belum dipegang pemilik browser.
 *
 * Kenapa bukan akun: login pembeli butuh kode OTP lewat WhatsApp atau SMS, yang ada biayanya per pesan dan belum
 * diputuskan owner (stitch/PROMPTS-APP.md A12-A13). Tab Pesanan di app belanja memakai halaman ini, dan WebView app
 * menyimpan cookie-nya permanen, jadi pembeli app tetap punya riwayat pesanan.
 */
final class PesananSaya
{
    public const COOKIE = 'pesanan_saya';

    /** Pesanan terbaru yang disimpan; yang lebih lama tetap bisa dibuka lewat Cek pesanan. */
    public const MAKS = 30;

    /** Dua tahun, dalam menit. */
    public const UMUR = 60 * 24 * 730;

    /** Status per kelompok tab halaman (urutan = urutan tab). */
    public const KELOMPOK = [
        'berjalan' => ['Berjalan', [OrderStatus::PendingPayment, OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped]],
        'selesai' => ['Selesai', [OrderStatus::Completed]],
        'batal' => ['Batal', [OrderStatus::Cancelled, OrderStatus::Returned]],
    ];

    /**
     * Pasangan kode dan token di cookie, terbaru dulu. Isi yang rusak atau bukan bentuknya dibuang diam-diam: cookie
     * datang dari browser dan isinya tidak pernah dipercaya.
     *
     * @return list<array{0: string, 1: string}>
     */
    public static function pasangan(Request $request): array
    {
        $isi = json_decode((string) $request->cookie(self::COOKIE, ''), true);
        if (! is_array($isi)) {
            return [];
        }

        $hasil = [];
        foreach ($isi as $p) {
            if (is_array($p) && count($p) === 2 && is_string($p[0] ?? null) && is_string($p[1] ?? null)
                && preg_match('/^[A-Z0-9-]{1,30}$/', $p[0]) && preg_match('/^[A-Za-z0-9]{16,128}$/', $p[1])) {
                $hasil[$p[0]] = [$p[0], $p[1]];
            }
        }

        return array_slice(array_values($hasil), 0, self::MAKS);
    }

    /** Menaruh pesanan ini di urutan teratas daftar (dipanggil halaman pesanan bertoken). */
    public static function catat(Request $request, Order $order): void
    {
        if (! $order->access_token) {
            return;
        }
        $lain = array_filter(self::pasangan($request), fn (array $p): bool => $p[0] !== $order->code);
        self::simpan([[$order->code, $order->access_token], ...$lain]);
    }

    /** Membuang satu pesanan dari daftar browser ini (pesanannya sendiri tidak tersentuh). */
    public static function lupakan(Request $request, string $code): void
    {
        self::simpan(array_filter(self::pasangan($request), fn (array $p): bool => $p[0] !== $code));
    }

    /**
     * Pesanan yang tokennya COCOK, terbaru dulu. Pesanan yang sudah tidak ada atau tokennya tidak cocok tidak tampil.
     *
     * @return Collection<int, Order>
     */
    public static function pesanan(Request $request): Collection
    {
        $pasangan = self::pasangan($request);
        if ($pasangan === []) {
            return collect();
        }
        $token = array_column($pasangan, 1, 0);

        return Order::query()
            ->whereIn('code', array_keys($token))
            ->with('items.product')
            ->get()
            ->filter(fn (Order $o): bool => is_string($o->access_token) && hash_equals($o->access_token, $token[$o->code]))
            // terbaru dulu; id memutus seri supaya pesanan bermenit sama tidak bertukar tempat tiap halaman dimuat
            ->sortBy([['created_at', 'desc'], ['id', 'desc']])
            ->values();
    }

    /** Kelompok tab sebuah status, atau null untuk draft. */
    public static function kelompok(OrderStatus $status): ?string
    {
        foreach (self::KELOMPOK as $kunci => [, $daftar]) {
            if (in_array($status, $daftar, true)) {
                return $kunci;
            }
        }

        return null;
    }

    /** @param  array<int, array{0: string, 1: string}>  $pasangan */
    private static function simpan(array $pasangan): void
    {
        Cookie::queue(
            self::COOKIE,
            json_encode(array_slice(array_values($pasangan), 0, self::MAKS)),
            self::UMUR,
            '/',
            null,
            null,
            true,
            false,
            'lax',
        );
    }
}
