<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PaymentMethod: string implements HasLabel
{
    case MidtransSnap = 'midtrans_snap';
    case MidtransQris = 'midtrans_qris';
    case Cash = 'cash';
    case BankTransfer = 'bank_transfer';
    case Cod = 'cod';

    public function getLabel(): string
    {
        return match ($this) {
            self::MidtransSnap => 'Midtrans (online)',
            self::MidtransQris => 'QRIS kasir',
            self::Cash => 'Tunai',
            self::BankTransfer => 'Transfer manual',
            self::Cod => 'Bayar di tempat',
        };
    }

    public function isMidtrans(): bool
    {
        return $this === self::MidtransSnap || $this === self::MidtransQris;
    }
}
