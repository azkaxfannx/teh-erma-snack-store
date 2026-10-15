<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum OrderChannel: string implements HasColor, HasLabel
{
    case Web = 'web';
    case WhatsApp = 'whatsapp';
    case Pos = 'pos';
    case Offline = 'offline';
    case Marketplace = 'marketplace';
    case Reseller = 'reseller';
    case Consignment = 'consignment';

    public function getLabel(): string
    {
        return match ($this) {
            self::Web => 'Toko online',
            self::WhatsApp => 'WhatsApp',
            self::Pos => 'Kasir',
            self::Offline => 'Offline',
            self::Marketplace => 'Marketplace',
            self::Reseller => 'Reseller',
            self::Consignment => 'Titip jual',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Web => 'primary',
            self::WhatsApp => 'success',
            self::Pos => 'warning',
            self::Offline => 'gray',
            self::Marketplace => 'danger',
            self::Reseller => 'info',
            self::Consignment => 'gray',
        };
    }
}
