<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum DeviceType: string implements HasLabel
{
    case Soundbox = 'soundbox';
    case Kasir = 'kasir';

    public function getLabel(): string
    {
        return match ($this) {
            self::Soundbox => 'Soundbox',
            self::Kasir => 'Tablet kasir',
        };
    }
}
