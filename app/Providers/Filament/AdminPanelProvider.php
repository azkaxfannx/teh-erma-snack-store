<?php

namespace App\Providers\Filament;

use Filament\Http\Middleware\Authenticate;
use Filament\Http\Middleware\AuthenticateSession;
use Filament\Http\Middleware\DisableBladeIconComponents;
use Filament\Http\Middleware\DispatchServingFilamentEvent;
use Filament\Navigation\NavigationGroup;
use Filament\Pages\Dashboard;
use Filament\Panel;
use Filament\PanelProvider;
use Filament\Support\Colors\Color;
use Filament\View\PanelsRenderHook;
use Filament\Widgets\AccountWidget;
use Illuminate\Cookie\Middleware\AddQueuedCookiesToResponse;
use Illuminate\Cookie\Middleware\EncryptCookies;
use Illuminate\Foundation\Http\Middleware\PreventRequestForgery;
use Illuminate\Routing\Middleware\SubstituteBindings;
use Illuminate\Session\Middleware\StartSession;
use Illuminate\View\Middleware\ShareErrorsFromSession;

/**
 * Panel ERP /admin. Kelompok navigasi di bawah ini dipakai SEMUA resource (urutannya urutan sidebar);
 * resource cukup menulis `protected static string|\UnitEnum|null $navigationGroup = 'Penjualan';`.
 */
class AdminPanelProvider extends PanelProvider
{
    public const GROUPS = ['Penjualan', 'Katalog', 'Stok', 'Produksi', 'Keuangan', 'Konten', 'Pengaturan'];

    public function panel(Panel $panel): Panel
    {
        return $panel
            ->default()
            ->id('admin')
            ->path('admin')
            ->login()
            // lupa password lewat email toko (SMTP Gmail sejak 22 Okt 2026); jawaban sama untuk email terdaftar atau tidak
            ->passwordReset(\App\Filament\Auth\RequestPasswordReset::class)
            // halaman profil di menu akun: tiap pengguna panel bisa ganti nama, email, dan password sendiri (wajib
            // password lama). Resource Pengguna khusus pemilik, jadi tanpa ini admin tidak bisa ganti password sendiri.
            ->profile(isSimple: false)
            ->brandName('Teh Erma Snack')
            ->brandLogo(asset('img/logo-192.png'))
            ->brandLogoHeight('2.5rem')
            ->favicon(asset('favicon.png'))
            ->colors([
                'primary' => Color::hex('#602A78'),
                'gray' => Color::Stone,
                'info' => Color::Sky,
                'success' => Color::Emerald,
                'warning' => Color::Amber,
                'danger' => Color::Rose,
            ])
            ->navigationGroups(array_map(
                fn (string $label): NavigationGroup => NavigationGroup::make($label),
                self::GROUPS,
            ))
            ->sidebarCollapsibleOnDesktop()
            ->databaseNotifications()
            ->databaseNotificationsPolling('30s')
            ->discoverResources(in: app_path('Filament/Resources'), for: 'App\Filament\Resources')
            ->discoverPages(in: app_path('Filament/Pages'), for: 'App\Filament\Pages')
            ->pages([
                Dashboard::class,
            ])
            ->discoverWidgets(in: app_path('Filament/Widgets'), for: 'App\Filament\Widgets')
            ->widgets([
                AccountWidget::class,
            ])
            // app admin Android (repo app/): sidik akun di tiap halaman panel, supaya login atau logout di satu tab memuat
            // ulang tab lain yang masih memajang keadaan lama. Sebelum login (halaman login dan lupa password) bar tab
            // native disembunyikan: kelima tabnya butuh login, jadi tiap ketukan cuma kembali ke halaman login. Di browser
            // kedua meta ini tidak berefek apa pun.
            ->renderHook(
                PanelsRenderHook::HEAD_END,
                fn (): string => '<meta name="teherma:akun" content="'.e(\App\Support\Aplikasi::sidikAkun(auth()->user())).'">'
                    .(auth()->check() ? '' : '<meta name="teherma:bar-tab" content="sembunyi">')
                    // MODE APP ADMIN (owner 22 Okt 2026: "full native"): app bar, tombol kembali, notifikasi, dan tab Menu
                    // (/admin/menu) native menggantikan topbar, sidebar, dan breadcrumb Filament
                    .(\App\Support\Aplikasi::jenis(request()) === 'admin'
                        ? '<style>.fi-topbar-ctn,.fi-main-sidebar,.fi-breadcrumbs{display:none!important}</style>'
                        : ''),
            )
            ->middleware([
                EncryptCookies::class,
                AddQueuedCookiesToResponse::class,
                StartSession::class,
                AuthenticateSession::class,
                ShareErrorsFromSession::class,
                PreventRequestForgery::class,
                SubstituteBindings::class,
                DisableBladeIconComponents::class,
                DispatchServingFilamentEvent::class,
                // panel tidak memakai grup web, jadi header X-Robots-Tag dipasang di sini juga
                \App\Http\Middleware\NoIndexPrivatePaths::class,
                // HP app admin penerima push, ikut akun yang login (App\Support\PerangkatPush)
                \App\Http\Middleware\CatatPerangkatPush::class,
            ])
            ->authMiddleware([
                Authenticate::class,
            ])
            ->authenticatedRoutes(function (): void {
                \Illuminate\Support\Facades\Route::get('/orders/{order}/label', \App\Http\Controllers\Admin\OrderLabelController::class)
                    ->name('orders.label');
            });
    }
}
