<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum CashAccountType: string implements HasLabel
{
    case Cash = 'cash';
    case Bank = 'bank';
    case Midtrans = 'midtrans';

    public function getLabel(): string
    {
        return match ($this) {
            self::Cash => 'Kas tunai',
            self::Bank => 'Rekening bank',
            self::Midtrans => 'Saldo Midtrans',
        };
    }
}
