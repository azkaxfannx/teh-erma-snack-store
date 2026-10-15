<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum CustomerType: string implements HasColor, HasLabel
{
    case Retail = 'retail';
    case Reseller = 'reseller';
    case Agent = 'agent';
    case Consignee = 'consignee';

    public function getLabel(): string
    {
        return match ($this) {
            self::Retail => 'Ecer',
            self::Reseller => 'Reseller',
            self::Agent => 'Agen',
            self::Consignee => 'Toko titip jual',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::Retail => 'gray',
            self::Reseller => 'info',
            self::Agent => 'primary',
            self::Consignee => 'warning',
        };
    }
}
