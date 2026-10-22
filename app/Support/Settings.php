<?php

namespace App\Support;

use App\Models\Setting;
use Illuminate\Support\Arr;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Schema;

/**
 * Pengaturan toko yang bisa diubah dari panel (Pengaturan Toko). Nilai bawaan di DEFAULTS dipakai selama
 * kunci itu belum pernah disimpan, jadi toko tetap jalan walau tabel settings masih kosong.
 */
final class Settings
{
    private const CACHE_KEY = 'settings.all.v1';

    /** @var array<string, mixed> */
    public const DEFAULTS = [
        'store.name' => 'Teh Erma Snack',
        'store.tagline' => 'Camilan gurih dari Cilacap',
        'store.description' => 'Teh Erma Snack adalah toko camilan kering di Cilacap: keripik, kerupuk, dan aneka snack gurih, dikemas rapi untuk teman ngeteh, oleh-oleh, dan stok jualan.',
        'store.email' => 'tehermasnack@gmail.com',
        'store.whatsapp' => '6285292812328',
        'store.address' => 'Jl. Yos Sudarso',
        'store.city' => 'Cilacap',
        'store.province' => 'Jawa Tengah',
        'store.postal_code' => '53213',
        // owner 22 Okt 2026: buka 24 jam setiap hari, termasuk ambil sendiri "karena kan nanti konfirmasi by wa dulu untuk
        // pengambilan" (sama dengan Google Business Profile dan Facebook Page)
        'store.opening_hours' => '24 jam, setiap hari',
        'store.maps_url' => null,
        'store.legal_name' => null,
        'store.nib' => null,

        // akun resmi dari owner (22 Okt 2026): footer, sameAs data terstruktur, dan llms.txt
        'social.instagram' => 'https://www.instagram.com/tehermasnack/',
        'social.tiktok' => 'https://www.tiktok.com/@tehermasnack',
        'social.facebook' => 'https://www.facebook.com/tehermasnack/',
        'social.shopee' => null,
        'social.tokopedia' => null,

        'shipping.origin_id' => 19032,
        'shipping.origin_label' => 'TAMBAKREJA, CILACAP SELATAN, CILACAP, JAWA TENGAH, 53213',
        'shipping.couriers' => ['jne', 'jnt', 'sicepat', 'pos', 'anteraja', 'tiki'],
        'shipping.pickup_enabled' => true,
        'shipping.packaging_weight_gram' => 100,
        // owner 22 Okt 2026: lunas sebelum 16.00 WIB dikirim hari itu juga (ekspedisi maupun sameday), setiap hari
        // (sejalan dengan jam buka 24 jam). Menggantikan 'shipping.process_days' ("1 sampai 2 hari kerja"). App\Support\ShippingSchedule
        'shipping.cutoff_time' => '16:00',
        'shipping.dispatch_days' => [1, 2, 3, 4, 5, 6, 7],
        // lama perjalanan kurir untuk data terstruktur: ETD RajaOngkir dari Cilacap ke Cilacap, Jakarta, Surabaya, Medan,
        // Gowa, Jayapura (22 Okt 2026): layanan reguler tercepat 1 sampai 4 hari, yang terlama sekitar 7 hari
        'shipping.transit_min_days' => 1,
        'shipping.transit_max_days' => 7,

        // batas waktu retur, dibaca halaman Kebijakan Pengembalian (data terstruktur) dan llms.txt
        'returns.window_days' => 2,

        'checkout.payment_window_minutes' => 1440,
        'checkout.min_order_amount' => 0,
        'checkout.max_qty_per_item' => 200,
        'checkout.enabled_payments' => [],

        'stock.allow_negative' => false,

        'reseller.enabled' => true,
        'reseller.min_first_order_qty' => null,
        'reseller.summary' => 'Kami menerima reseller dari kota mana pun. Isi formulir pendaftaran, admin akan menghubungi lewat WhatsApp untuk mengirim daftar harga reseller dan syaratnya.',

        'soundbox.announce_cash' => false,
        // owner 22 Okt 2026: "untuk yang kasir, nanti dari app only ya ... cukup dimatikan saja routenya atau bagaimana,
        // tapi jangan hapus kodenya". Mati = semua route /kasir menjawab 404 (KasirWebAktif); code layar kasir web utuh.
        'kasir.web_enabled' => false,

        'home.hero_title' => 'Renyahnya bikin nambah',
        'home.hero_subtitle' => 'Keripik, kerupuk, dan snack gurih dari Teh Erma di Cilacap, dikemas rapi dan dikirim ke seluruh Indonesia.',
        'home.hero_cta' => 'Belanja sekarang',
        'home.announcement' => null,

        'tax.rate_percent' => 0.5,
        'tax.exempt_threshold' => 500000000,

        // Google Analytics 4 (aktif hanya di production) dan kode verifikasi webmaster
        'seo.ga4_id' => 'G-XQL0WNBGSZ',
        'seo.google_verification' => null,
        'seo.bing_verification' => null,
    ];

    /** @return array<string, mixed> */
    public static function all(): array
    {
        $stored = Cache::rememberForever(self::CACHE_KEY, function (): array {
            if (! Schema::hasTable('settings')) {
                return [];
            }

            return Setting::query()->pluck('value', 'key')->all();
        });

        return array_replace(self::DEFAULTS, $stored);
    }

    public static function get(string $key, mixed $default = null): mixed
    {
        $all = self::all();

        return array_key_exists($key, $all) ? ($all[$key] ?? $default) : $default;
    }

    /** @param array<string, mixed> $values */
    public static function setMany(array $values): void
    {
        foreach ($values as $key => $value) {
            Setting::query()->updateOrCreate(['key' => $key], ['value' => $value]);
        }

        self::flush();
    }

    public static function set(string $key, mixed $value): void
    {
        self::setMany([$key => $value]);
    }

    public static function flush(): void
    {
        Cache::forget(self::CACHE_KEY);
    }

    /** @return array<string, mixed> semua kunci dengan awalan tertentu, tanpa awalannya ('store.' -> ['name' => ...]) */
    public static function group(string $prefix): array
    {
        $prefix = rtrim($prefix, '.').'.';
        $out = [];
        foreach (self::all() as $key => $value) {
            if (str_starts_with($key, $prefix)) {
                Arr::set($out, substr($key, strlen($prefix)), $value);
            }
        }

        return $out;
    }

    public static function storeName(): string
    {
        return (string) self::get('store.name', 'Teh Erma Snack');
    }

    public static function whatsapp(): string
    {
        return (string) self::get('store.whatsapp', '');
    }

    public static function fullAddress(): string
    {
        return collect([
            self::get('store.address'),
            self::get('store.city'),
            self::get('store.province'),
            self::get('store.postal_code'),
        ])->filter()->implode(', ');
    }
}
