<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum SoundKind: string implements HasLabel
{
    case Web = 'web';
    case Qris = 'qris';
    case Cash = 'cash';
    case Test = 'test';

    public function getLabel(): string
    {
        return match ($this) {
            self::Web => 'Pesanan online',
            self::Qris => 'QRIS kasir',
            self::Cash => 'Tunai kasir',
            self::Test => 'Tes suara',
        };
    }
}
