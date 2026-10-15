<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SupplierType: string implements HasLabel
{
    case Producer = 'producer';
    case Distributor = 'distributor';
    case Market = 'market';

    public function getLabel(): string
    {
        return match ($this) {
            self::Producer => 'Produsen',
            self::Distributor => 'Distributor',
            self::Market => 'Pasar atau toko',
        };
    }
}
