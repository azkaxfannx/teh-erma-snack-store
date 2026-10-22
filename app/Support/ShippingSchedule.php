<?php

namespace App\Support;

use Illuminate\Support\Carbon;

/**
 * Jadwal kirim toko. Owner 22 Okt 2026: "checkout di bawah jam 4 sore, itu langsung dikirim hari itu juga. baik itu ke
 * ekspedisi maupun yang sameday jika dekat". Pesanan yang LUNAS sebelum jam cut-off dikirim hari itu juga, yang lunas
 * sesudahnya dikirim di hari kirim berikutnya. Sumber tunggal untuk halaman produk, checkout, halaman pesanan, halaman
 * Pengiriman (token {jadwal_kirim}), llms.txt, data terstruktur (ShippingService), dan kolom jadwal kirim di panel.
 */
final class ShippingSchedule
{
    public const TIMEZONE = 'Asia/Jakarta';

    /** @var array<int, string> hari ISO (1 Senin sampai 7 Minggu) */
    public const DAYS = [1 => 'Senin', 2 => 'Selasa', 3 => 'Rabu', 4 => 'Kamis', 5 => 'Jumat', 6 => 'Sabtu', 7 => 'Minggu'];

    private const SCHEMA_DAYS = [1 => 'Monday', 2 => 'Tuesday', 3 => 'Wednesday', 4 => 'Thursday', 5 => 'Friday', 6 => 'Saturday', 7 => 'Sunday'];

    private const DEFAULT_CUTOFF = '16:00';

    /** Jam cut-off "HH:MM" (WIB). Nilai rusak di pengaturan jatuh ke 16:00, bukan error di halaman toko. */
    public static function cutoff(): string
    {
        $raw = trim((string) Settings::get('shipping.cutoff_time', self::DEFAULT_CUTOFF));

        return preg_match('/^([01]\d|2[0-3]):[0-5]\d/', $raw) === 1 ? substr($raw, 0, 5) : self::DEFAULT_CUTOFF;
    }

    /** "16.00": penulisan jam yang dipakai di teks toko. */
    public static function cutoffLabel(): string
    {
        return str_replace(':', '.', self::cutoff());
    }

    /** @return list<int> hari kirim ISO, urut. Kosong atau rusak dianggap setiap hari. */
    public static function days(): array
    {
        $days = array_values(array_unique(array_filter(
            array_map('intval', (array) Settings::get('shipping.dispatch_days', array_keys(self::DAYS))),
            fn (int $d): bool => $d >= 1 && $d <= 7,
        )));
        sort($days);

        return $days === [] ? array_keys(self::DAYS) : $days;
    }

    public static function everyDay(): bool
    {
        return count(self::days()) === 7;
    }

    /** "setiap hari", "Senin sampai Sabtu", atau "Senin, Rabu, dan Jumat". */
    public static function daysPhrase(): string
    {
        $days = self::days();
        if (count($days) === 7) {
            return 'setiap hari';
        }

        $berurutan = $days === range($days[0], $days[count($days) - 1]);
        if ($berurutan && count($days) >= 3) {
            return self::DAYS[$days[0]].' sampai '.self::DAYS[$days[count($days) - 1]];
        }

        $nama = array_map(fn (int $d): string => self::DAYS[$d], $days);

        // PUEBI: rincian tiga unsur atau lebih memakai koma sebelum "dan"
        return match (count($nama)) {
            1 => $nama[0],
            2 => $nama[0].' dan '.$nama[1],
            default => implode(', ', array_slice($nama, 0, -1)).', dan '.end($nama),
        };
    }

    /** Baris ringkas di halaman produk dan checkout. */
    public static function shortLine(): string
    {
        $line = 'Lunas sebelum '.self::cutoffLabel().' WIB, dikirim hari itu juga';

        return self::everyDay() ? $line : $line.' (pengiriman '.self::daysPhrase().')';
    }

    /** Kalimat kebijakan lengkap: halaman Pengiriman, llms.txt, deskripsi ShippingService. */
    public static function policySentence(): string
    {
        $jam = self::cutoffLabel().' WIB';
        $kalimat = "Pesanan yang lunas sebelum {$jam} dikirim hari itu juga, baik lewat ekspedisi maupun kurir sameday. "
            ."Pesanan yang lunas sesudah {$jam} dikirim di hari kirim berikutnya.";

        return self::everyDay()
            ? $kalimat.' Pengiriman berjalan setiap hari.'
            : $kalimat.' Pengiriman berjalan '.self::daysPhrase().'.';
    }

    /** Pengganti token lama {waktu_proses} (dulu "1 sampai 2 hari kerja"), tetap enak dibaca di kalimat "dalam ...". */
    public static function processPhrase(): string
    {
        return 'hari yang sama untuk pesanan yang lunas sebelum '.self::cutoffLabel().' WIB';
    }

    /** Hari kirim (awal hari, WIB) untuk pesanan yang lunas pada $paidAt. */
    public static function dispatchDate(Carbon $paidAt): Carbon
    {
        $lunas = $paidAt->copy()->timezone(self::TIMEZONE);
        [$jam, $menit] = array_map('intval', explode(':', self::cutoff()));

        $hari = $lunas->copy()->startOfDay();
        if ($lunas->greaterThanOrEqualTo($lunas->copy()->setTime($jam, $menit))) {
            $hari->addDay();
        }

        $days = self::days();
        for ($i = 0; $i < 7 && ! in_array($hari->dayOfWeekIso, $days, true); $i++) {
            $hari->addDay();
        }

        return $hari;
    }

    /**
     * "hari ini", "besok", atau "Jumat, 23 Oktober" relatif ke $now. Null kalau hari kirimnya sudah lewat (paket
     * terlambat dikirim): halaman pembeli tidak boleh menjanjikan tanggal yang sudah lewat.
     */
    public static function dispatchPhrase(Carbon $paidAt, ?Carbon $now = null): ?string
    {
        $hariIni = ($now ?? Carbon::now())->copy()->timezone(self::TIMEZONE)->startOfDay();
        $selisih = (int) round($hariIni->diffInDays(self::dispatchDate($paidAt), false));

        return match (true) {
            $selisih < 0 => null,
            $selisih === 0 => 'hari ini',
            $selisih === 1 => 'besok',
            default => self::dispatchDate($paidAt)->locale('id')->translatedFormat('l, j F'),
        };
    }

    /** handlingTime ShippingService (Google: ServicePeriod dengan cutoffTime beroffset, duration, businessDays). */
    public static function handlingTimeLd(): array
    {
        return [
            '@type' => 'ServicePeriod',
            'cutoffTime' => self::cutoff().':00+07:00',
            'duration' => ['@type' => 'QuantitativeValue', 'value' => 0, 'unitCode' => 'DAY'],
            'businessDays' => array_map(fn (int $d): string => 'https://schema.org/'.self::SCHEMA_DAYS[$d], self::days()),
        ];
    }

    /** Lama perjalanan kurir (hari) untuk data terstruktur; sumbernya ETD RajaOngkir, lihat Settings. */
    public static function transitDays(): array
    {
        $min = max(0, (int) Settings::get('shipping.transit_min_days', 1));
        $max = max($min, (int) Settings::get('shipping.transit_max_days', 7));

        return [$min, $max];
    }
}
