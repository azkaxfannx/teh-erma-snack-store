<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MaterialMovementType: string implements HasLabel
{
    case Purchase = 'purchase';
    case Production = 'production';
    case Adjust = 'adjust';

    public function getLabel(): string
    {
        return match ($this) {
            self::Purchase => 'Belanja',
            self::Production => 'Dipakai produksi',
            self::Adjust => 'Penyesuaian',
        };
    }
}
