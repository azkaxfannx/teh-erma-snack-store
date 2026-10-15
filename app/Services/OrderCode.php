<?php

namespace App\Services;

use App\Models\Order;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Str;

/**
 * Nomor pesanan TES-YYMMDD-NNNN, urut per hari. Dua pesanan yang dibuat di milidetik yang sama bisa berebut
 * nomor yang sama; pembuatnya memanggil withUniqueCode() yang mengulang kalau unique index menolak.
 */
final class OrderCode
{
    public const PREFIX = 'TES';

    public static function next(?Carbon $at = null): string
    {
        $at ??= now();
        $prefix = self::PREFIX.'-'.$at->format('ymd').'-';

        $last = Order::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 4, '0', STR_PAD_LEFT);
    }

    /**
     * order_id Midtrans: nomor pesanan, nomor percobaan, lalu 5 karakter acak. Bagian acak wajib ada karena Midtrans
     * menolak order_id yang pernah dipakai di merchant itu, sedangkan nomor pesanan mulai lagi dari 0001 tiap hari dan
     * sesudah database di-reset, dan database lokal serta production memakai merchant sandbox yang sama.
     */
    public static function midtransReference(string $orderCode, int $attempt): string
    {
        return $orderCode.'-'.$attempt.'-'.Str::upper(Str::random(5));
    }

    /**
     * Jalankan $create(code) dengan nomor baru; ulangi sampai 5 kali kalau nomornya ternyata sudah dipakai.
     *
     * @template T
     *
     * @param  callable(string): T  $create
     * @return T
     */
    public static function withUniqueCode(callable $create): mixed
    {
        $attempt = 0;
        while (true) {
            $attempt++;
            try {
                return $create(self::next());
            } catch (QueryException $e) {
                $duplicate = in_array((string) $e->getCode(), ['23000', '23505'], true)
                    || str_contains(strtolower($e->getMessage()), 'unique');
                if (! $duplicate || $attempt >= 5) {
                    throw $e;
                }
                usleep(random_int(20_000, 80_000));
            }
        }
    }
}
