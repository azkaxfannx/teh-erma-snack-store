<?php

namespace App\Filament\Pages;

use App\Enums\UserRole;
use App\Filament\Concerns\HasRoleAccess;
use BackedEnum;
use Filament\Facades\Filament;
use Filament\Navigation\NavigationGroup;
use Filament\Navigation\NavigationItem;
use Filament\Pages\Page;
use Filament\Support\Icons\Heroicon;

/**
 * Tab Menu app admin Android (owner 22 Okt 2026: "full native"): semua menu panel dalam satu daftar, karena di app
 * topbar dan sidebar Filament disembunyikan (AdminPanelProvider, mode app). Isinya navigasi Filament APA ADANYA
 * (Filament::getNavigation()), jadi hak akses per peran dan menu baru otomatis ikut. Tidak tampil di sidebar web.
 */
class MenuApp extends Page
{
    use HasRoleAccess;

    protected static string|BackedEnum|null $navigationIcon = Heroicon::OutlinedBars3;

    protected static ?string $title = 'Menu';

    protected static ?string $slug = 'menu';

    protected static bool $shouldRegisterNavigation = false;

    protected string $view = 'filament.pages.menu-app';

    /** Semua peran panel boleh membuka: isinya sudah disaring hak akses tiap menu. */
    protected static function viewRoles(): array
    {
        return UserRole::cases();
    }

    /**
     * @return list<array{label: ?string, items: list<array{label: string, url: string, icon: mixed, badge: ?string}>}>
     */
    public function grup(): array
    {
        $hasil = [];
        foreach (Filament::getNavigation() as $grup) {
            if (! $grup instanceof NavigationGroup) {
                continue;
            }
            $items = [];
            foreach ($grup->getItems() as $item) {
                if (! $item instanceof NavigationItem || $item->isHidden() || blank($item->getUrl())) {
                    continue;
                }
                $items[] = [
                    'label' => (string) $item->getLabel(),
                    'url' => (string) $item->getUrl(),
                    'icon' => $item->getIcon(),
                    'badge' => $item->getBadge(),
                ];
            }
            if ($items !== []) {
                $hasil[] = ['label' => $grup->getLabel() ? (string) $grup->getLabel() : null, 'items' => $items];
            }
        }

        return $hasil;
    }
}
