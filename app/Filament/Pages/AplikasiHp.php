<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use App\Support\Aplikasi;
use BackedEnum;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;
use Illuminate\Support\Carbon;

/**
 * Tiga app Android Teh Erma (belanja, admin, kasir): versi yang sedang terbit dan link download tetap untuk dibagikan
 * ke HP pemakainya (/unduh/<jenis>/terbaru). APK-nya diterbitkan app/alat/terbitkan.mjs; halaman ini hanya membaca
 * manifest OTA yang sama dengan yang dibaca app.
 */
class AplikasiHp extends Page
{
    use HasRoleAccess;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedDevicePhoneMobile;

    protected static string|\UnitEnum|null $navigationGroup = 'Pengaturan';

    protected static ?int $navigationSort = 2;

    protected static ?string $navigationLabel = 'Aplikasi HP';

    protected static ?string $title = 'Aplikasi HP';

    protected static ?string $slug = 'aplikasi-hp';

    protected string $view = 'filament.pages.aplikasi-hp';

    /** @return list<UserRole> */
    protected static function viewRoles(): array
    {
        return [UserRole::Owner, UserRole::Admin];
    }

    /**
     * @return list<array{jenis: string, nama: string, untuk: string, link: string, manifes: ?array, terbit: ?Carbon}>
     */
    public function daftar(): array
    {
        $untuk = [
            'belanja' => 'Untuk pembeli: belanja, bayar, dan pantau pesanan. Kelak juga di Google Play.',
            'admin' => 'Untuk pemilik dan admin: pesanan, produk, stok, dan pengaturan toko.',
            'kasir' => 'Untuk kasir di toko: layar kasir dan soundbox pembayaran masuk.',
        ];

        $hasil = [];
        foreach (config('aplikasi.jenis') as $jenis => $app) {
            $manifes = Aplikasi::manifes($jenis);
            $berkas = public_path('unduh/'.$jenis.'/versi.json');
            $hasil[] = [
                'jenis' => $jenis,
                'nama' => $app['nama'],
                'untuk' => $untuk[$jenis] ?? '',
                'link' => route('app.download', $jenis),
                'manifes' => $manifes,
                'terbit' => $manifes && is_file($berkas) ? Carbon::createFromTimestamp(filemtime($berkas))->timezone(config('app.timezone')) : null,
            ];
        }

        return $hasil;
    }
}
