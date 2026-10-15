<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum UserRole: string implements HasColor, HasLabel
{
    case Owner = 'owner';
    case Admin = 'admin';
    case Kasir = 'kasir';
    case Produksi = 'produksi';

    public function getLabel(): string
    {
        return match ($this) {
            self::Owner => 'Pemilik',
            self::Admin => 'Admin',
            self::Kasir => 'Kasir',
            self::Produksi => 'Produksi',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Owner => 'primary',
            self::Admin => 'info',
            self::Kasir => 'success',
            self::Produksi => 'warning',
        };
    }

    /** Boleh membuka panel ERP /admin (kasir cukup layar /kasir). */
    public function canAccessPanel(): bool
    {
        return $this !== self::Kasir;
    }

    /** Boleh membuka layar kasir /kasir. */
    public function canUseKasir(): bool
    {
        return in_array($this, [self::Owner, self::Admin, self::Kasir], true);
    }

    /** Boleh mengubah data uang dan pengaturan (harga, kas, pengguna, pengaturan toko). */
    public function canManageMoney(): bool
    {
        return in_array($this, [self::Owner, self::Admin], true);
    }
}
