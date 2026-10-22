<?php

namespace App\Support;

use Illuminate\Http\Request;

/**
 * Halaman ini dibuka dari app Android Teh Erma yang mana (belanja, admin, kasir), dibaca dari penanda yang ditempel app
 * ke belakang User-Agent bawaan WebView: `TehErmaApp/<versi> (<jenis>)` (app/lib/inti/alamat.dart,
 * Alamat::penandaUserAgent). Bentuk lain sengaja TIDAK dikenali, supaya teks bebas di User-Agent tidak pernah
 * menyalakan perilaku app.
 *
 * Ini PENANDA, bukan autentikasi: User-Agent bisa dipalsukan siapa pun. Yang boleh bergantung padanya hanya keputusan
 * tampilan dan kenyamanan (layar kasir hanya di app kasir, meta untuk bar tab). Akses data tetap lewat login.
 */
final class Aplikasi
{
    /** WAJIB berubah bersama Alamat::penandaUserAgent di app/lib/inti/alamat.dart. */
    public const POLA_UA = '/\bTehErmaApp\/(\d+\.\d+(?:\.\d+)?) \((belanja|admin|kasir)\)/';

    public const JENIS = ['belanja', 'admin', 'kasir'];

    /** @return array{versi: string, jenis: string}|null */
    public static function dari(Request $request): ?array
    {
        $ua = (string) $request->userAgent();
        if ($ua === '' || ! preg_match(self::POLA_UA, $ua, $m)) {
            return null;
        }

        return ['versi' => $m[1], 'jenis' => $m[2]];
    }

    /** 'belanja', 'admin', 'kasir', atau null bila bukan dari app. */
    public static function jenis(Request $request): ?string
    {
        return self::dari($request)['jenis'] ?? null;
    }

    /**
     * Isi meta `teherma:akun`: sidik akun yang sedang login, atau "tamu". App memuat ulang tab lain begitu sidik ini
     * berganti (login atau logout di satu tab), supaya tab itu tidak memajang keadaan lama. Hash, bukan id mentah: HTML
     * tidak perlu membawa id pengguna.
     */
    public static function sidikAkun(?\Illuminate\Contracts\Auth\Authenticatable $user): string
    {
        return $user ? substr(hash('sha256', $user->getAuthIdentifier().'|'.config('app.key')), 0, 16) : 'tamu';
    }

    /** Konfigurasi kerangka app (kontrak di app/lib/inti/konfigurasi.dart, KonfigurasiApp::dariJson). */
    public static function konfigurasi(string $jenis): array
    {
        $app = config('aplikasi.jenis.'.$jenis);
        abort_unless(is_array($app), 404);

        $warna = config('aplikasi.warna');
        if ($jenis === 'admin') {
            $warna['app_bar'] = '#FFFFFF';
        }

        return [
            'kontrak' => (int) config('aplikasi.kontrak'),
            'jenis' => $jenis,
            'nama' => $app['nama'],
            'tab' => $app['tab'],
            'aksi' => array_map(function (array $aksi): array {
                if (($aksi['buka'] ?? null) === 'wa-toko') {
                    $aksi['buka'] = Phone::waLink(Settings::whatsapp(), 'Halo '.Settings::storeName().', saya mau tanya soal camilan.');
                }

                return $aksi;
            }, config('aplikasi.aksi.'.$jenis, [])),
            'tumpukan_bersih' => $app['tumpukan_bersih'] ?? [],
            'buka_di_browser' => $app['buka_di_browser'] ?? [],
            'buka_di_app_lain' => $app['buka_di_app_lain'] ?? [],
            'warna' => $warna,
        ];
    }

    /**
     * Isi /.well-known/assetlinks.json: ketiga paket, masing-masing boleh membuka link https://tehermasnack.id sesuai
     * intent-filter di manifest flavor-nya (app/android/app/src/<flavor>/AndroidManifest.xml). Kosong bila sidik
     * sertifikat belum diisi, supaya tidak ada pernyataan palsu yang terbit.
     *
     * @return list<array<string, mixed>>
     */
    public static function assetLinks(): array
    {
        $sidik = array_values(array_filter(array_map(
            fn (string $s): string => strtoupper(trim($s)),
            config('aplikasi.sidik_sertifikat', []),
        ), fn (string $s): bool => (bool) preg_match('/^([0-9A-F]{2}:){31}[0-9A-F]{2}$/', $s)));
        if ($sidik === []) {
            return [];
        }

        return array_values(array_map(fn (array $app): array => [
            'relation' => ['delegate_permission/common.handle_all_urls'],
            'target' => [
                'namespace' => 'android_app',
                'package_name' => $app['paket'],
                'sha256_cert_fingerprints' => $sidik,
            ],
        ], config('aplikasi.jenis')));
    }

    /**
     * Manifest OTA terbaru sebuah app (public/unduh/<jenis>/versi.json, ditulis app/alat/terbitkan.mjs), atau null bila
     * belum pernah diterbitkan.
     *
     * @return array<string, mixed>|null
     */
    public static function manifes(string $jenis): ?array
    {
        if (! in_array($jenis, self::JENIS, true)) {
            return null;
        }
        $jalur = public_path('unduh/'.$jenis.'/versi.json');
        if (! is_file($jalur)) {
            return null;
        }
        $isi = json_decode((string) file_get_contents($jalur), true);

        return is_array($isi) && isset($isi['alamatApk'], $isi['kodeVersi']) ? $isi : null;
    }
}
