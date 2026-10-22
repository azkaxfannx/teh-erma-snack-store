<?php

namespace App\Services\Shipping;

use App\Support\Settings;
use Illuminate\Support\Facades\Cache;
use Illuminate\Support\Facades\Http;
use Illuminate\Support\Facades\Log;
use Throwable;

/**
 * Ongkir lewat RajaOngkir Komerce V2 (https://rajaongkir.komerce.id/api/v1).
 * - Cari tujuan: GET destination/domestic-destination?search=...  -> data[] {id, label, ..., zip_code}
 * - Hitung ongkir: POST calculate/domestic-cost (origin, destination, weight gram, courier "jne:jnt", price)
 * Bentuk response diuji langsung 16 Okt 2026. Kuota Starter 100 hit per hari dihitung bersama semua endpoint,
 * jadi semua hasil dicache dan pemakaian harian dicatat (tampil di panel).
 */
class ShippingService
{
    /**
     * Layanan yang tidak cocok untuk paket camilan (dokumen, barang berbahaya, kargo besar). T15/T25/T60 = trucking TIKI
     * berminimum berat: 22 Okt 2026 tampil di checkout seharga Rp350.000 sampai Rp7.000.000 untuk paket 1 kg.
     */
    private const SKIP_SERVICE = '/\b(DOK|DOC|DOCUMENT|DANGEROUS|VALUABLE|KARGO|CARGO|TRC|TRUCK|MIC|JTR|T\d{2})\b/i';

    /** @return list<array{id:int,label:string,province:string,city:string,district:string,subdistrict:string,zip:string}> */
    public function searchDestinations(string $query): array
    {
        $query = trim(preg_replace('/\s+/', ' ', $query) ?? '');
        if (mb_strlen($query) < 3) {
            return [];
        }

        $key = 'ro.dest.'.md5(mb_strtolower($query));

        $cached = Cache::get($key);
        if (is_array($cached)) {
            return $cached;
        }

        $data = $this->request('get', 'destination/domestic-destination', [
            'search' => $query,
            'limit' => 15,
            'offset' => 0,
        ]);
        if ($data === null) {
            return [];
        }

        $result = array_values(array_map(fn (array $row): array => [
            'id' => (int) $row['id'],
            'label' => (string) ($row['label'] ?? ''),
            'province' => (string) ($row['province_name'] ?? ''),
            'city' => (string) ($row['city_name'] ?? ''),
            'district' => (string) ($row['district_name'] ?? ''),
            'subdistrict' => (string) ($row['subdistrict_name'] ?? ''),
            'zip' => (string) ($row['zip_code'] ?? ''),
        ], array_filter($data, fn ($row): bool => is_array($row) && isset($row['id']))));

        Cache::put($key, $result, now()->addDays(30));

        return $result;
    }

    /**
     * Pilihan kurir untuk satu tujuan dan berat, urut termurah. Kosong + error = gagal (tampilkan pesan, tawarkan WA).
     *
     * @return array{options: list<ShippingOption>, error: ?string}
     */
    public function rates(int $destinationId, int $weightGram): array
    {
        $origin = (int) Settings::get('shipping.origin_id', 19032);
        $couriers = (array) Settings::get('shipping.couriers', ['jne', 'jnt', 'sicepat', 'pos']);
        $weight = max(1, (int) (ceil($weightGram / 100) * 100));

        $key = 'ro.cost.'.md5(implode('|', [$origin, $destinationId, $weight, implode(':', $couriers)]));
        $cached = Cache::get($key);
        if (is_array($cached)) {
            // disaring lagi: cache yang lahir sebelum daftar SKIP_SERVICE bertambah tetap bersih
            $options = array_values(array_filter(
                array_map(fn (array $o) => ShippingOption::fromArray($o), $cached),
                fn (ShippingOption $o): bool => ! $this->skipped($o->service, $o->description),
            ));

            return ['options' => $options, 'error' => $options === [] ? 'Belum ada kurir yang melayani alamat ini.' : null];
        }

        $data = $this->request('post', 'calculate/domestic-cost', [
            'origin' => $origin,
            'destination' => $destinationId,
            'weight' => $weight,
            'courier' => implode(':', $couriers),
            'price' => 'lowest',
        ]);

        if ($data === null) {
            return ['options' => [], 'error' => 'Ongkir belum bisa dihitung sekarang. Coba lagi sebentar, atau pesan lewat WhatsApp.'];
        }

        $options = [];
        foreach ($data as $row) {
            if (! is_array($row) || ! isset($row['code'], $row['service'], $row['cost'])) {
                continue;
            }
            if ($this->skipped((string) $row['service'], (string) ($row['description'] ?? ''))) {
                continue;
            }
            $options[] = new ShippingOption(
                courierCode: (string) $row['code'],
                courierName: $this->shortCourierName((string) $row['code'], (string) ($row['name'] ?? $row['code'])),
                service: (string) $row['service'],
                description: (string) ($row['description'] ?? ''),
                cost: (int) $row['cost'],
                etd: $this->etd((string) ($row['etd'] ?? '')),
            );
        }

        usort($options, fn (ShippingOption $a, ShippingOption $b) => $a->cost <=> $b->cost);

        Cache::put($key, array_map(fn (ShippingOption $o) => $o->toArray(), $options), now()->addHours(12));

        return ['options' => $options, 'error' => $options === [] ? 'Belum ada kurir yang melayani alamat ini.' : null];
    }

    /** Cari satu opsi yang dipilih pembeli dari hasil hitung (dipakai ulang di server, tidak percaya angka dari browser). */
    public function findOption(int $destinationId, int $weightGram, string $courierCode, string $service): ?ShippingOption
    {
        foreach ($this->rates($destinationId, $weightGram)['options'] as $option) {
            if ($option->courierCode === $courierCode && $option->service === $service) {
                return $option;
            }
        }

        return null;
    }

    /** Pemakaian kuota hari ini (perkiraan dari hit yang dikirim server ini). */
    public function usageToday(): int
    {
        return (int) Cache::get('ro.hits.'.now()->format('Ymd'), 0);
    }

    private function request(string $method, string $path, array $params): ?array
    {
        $key = (string) config('services.rajaongkir.key');
        if ($key === '') {
            Log::warning('RajaOngkir key kosong');

            return null;
        }

        $hitKey = 'ro.hits.'.now()->format('Ymd');
        Cache::add($hitKey, 0, now()->endOfDay());
        Cache::increment($hitKey);

        try {
            $client = Http::withHeaders(['key' => $key])->acceptJson()->timeout(15)->retry(1, 300, throw: false);
            $url = rtrim((string) config('services.rajaongkir.base_url'), '/').'/'.$path;
            $response = $method === 'get' ? $client->get($url, $params) : $client->asForm()->post($url, $params);

            if (! $response->successful() || ($response->json('meta.code') ?? 200) !== 200) {
                Log::warning('RajaOngkir gagal', ['path' => $path, 'status' => $response->status(), 'body' => mb_substr($response->body(), 0, 300)]);

                return null;
            }

            $data = $response->json('data');

            return is_array($data) ? $data : [];
        } catch (Throwable $e) {
            Log::warning('RajaOngkir exception', ['path' => $path, 'message' => $e->getMessage()]);

            return null;
        }
    }

    private function skipped(string $service, string $description): bool
    {
        return preg_match(self::SKIP_SERVICE, $service.' '.$description) === 1;
    }

    private function shortCourierName(string $code, string $name): string
    {
        return match (strtolower($code)) {
            'jne' => 'JNE',
            'jnt' => 'J&T',
            'sicepat' => 'SiCepat',
            'pos' => 'POS Indonesia',
            'anteraja' => 'AnterAja',
            'tiki' => 'TIKI',
            'ninja' => 'Ninja Xpress',
            'lion' => 'Lion Parcel',
            'ide' => 'ID Express',
            'sap' => 'SAP Express',
            'wahana' => 'Wahana',
            default => $name,
        };
    }

    /** "2-3 day" -> "2-3 hari"; "0 day" -> "hari ini"; kosong -> "". */
    private function etd(string $raw): string
    {
        $raw = trim(str_ireplace(['days', 'day', 'hari', 'HARI'], '', $raw));
        if ($raw === '') {
            return '';
        }
        if ($raw === '0') {
            return 'hari ini';
        }

        return $raw.' hari';
    }
}
