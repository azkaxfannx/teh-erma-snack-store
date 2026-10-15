<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum Fulfillment: string implements HasLabel
{
    case Delivery = 'delivery';
    case Pickup = 'pickup';

    public function getLabel(): string
    {
        return match ($this) {
            self::Delivery => 'Dikirim kurir',
            self::Pickup => 'Ambil sendiri',
        };
    }
}
