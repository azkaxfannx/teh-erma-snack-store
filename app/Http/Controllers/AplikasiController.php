<?php

namespace App\Http\Controllers;

use App\Support\Aplikasi;
use Illuminate\Http\JsonResponse;
use Illuminate\Http\RedirectResponse;

/**
 * Endpoint untuk cangkang app Android (repo app/): konfigurasi kerangka per app, file verifikasi App Links, dan link
 * download APK terbaru.
 */
class AplikasiController extends Controller
{
    /**
     * GET /app/{jenis}/konfigurasi.json. Dibaca app tiap kali dibuka (batas 2,5 detik, lalu salinan tersimpan). Tidak
     * di-cache di mana pun: perubahan tab harus sampai di pembukaan app berikutnya.
     */
    public function konfigurasi(string $jenis): JsonResponse
    {
        return response()
            ->json(Aplikasi::konfigurasi($jenis), 200, [], JSON_UNESCAPED_SLASHES | JSON_UNESCAPED_UNICODE)
            ->header('Cache-Control', 'no-store, max-age=0');
    }

    /**
     * GET /.well-known/assetlinks.json (Android App Links). Google memverifikasi file ini saat app dipasang; jawabannya
     * HARUS 200 application/json tanpa redirect.
     */
    public function assetLinks(): JsonResponse
    {
        return response()
            ->json(Aplikasi::assetLinks(), 200, [], JSON_UNESCAPED_SLASHES)
            ->header('Cache-Control', 'public, max-age=300');
    }

    /**
     * GET /unduh/{jenis}/terbaru: link pasang pertama yang tidak pernah berubah ("download app kasir"), dialihkan ke
     * APK terbaru menurut manifest OTA. File APK-nya sendiri bernama versi, jadi aman di-cache di mana pun.
     *
     * Bukan /unduh/{jenis}: folder public/unduh/<jenis> ADA (tempat versi.json dan APK), dan .htaccess Laravel tidak
     * meneruskan path yang berupa folder ke index.php, jadi route itu tidak pernah tercapai (Apache menjawab 403).
     */
    public function unduh(string $jenis): RedirectResponse
    {
        $manifes = Aplikasi::manifes($jenis);
        abort_unless($manifes !== null, 404);

        return redirect()->away((string) $manifes['alamatApk'], 302)->header('Cache-Control', 'no-store, max-age=0');
    }
}
