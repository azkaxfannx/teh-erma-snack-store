<?php

namespace App\Enums;

use Filament\Support\Contracts\HasColor;
use Filament\Support\Contracts\HasLabel;

enum StockMovementType: string implements HasColor, HasLabel
{
    case In = 'in';
    case Sale = 'sale';
    case Reserve = 'reserve';
    case Release = 'release';
    case Adjust = 'adjust';
    case Opname = 'opname';
    case Production = 'production';
    case Purchase = 'purchase';
    case Return = 'return';
    case TransferIn = 'transfer_in';
    case TransferOut = 'transfer_out';
    case ConsignmentOut = 'consignment_out';
    case ConsignmentReturn = 'consignment_return';

    public function getLabel(): string
    {
        return match ($this) {
            self::In => 'Masuk manual',
            self::Sale => 'Terjual',
            self::Reserve => 'Dipesan (reservasi)',
            self::Release => 'Reservasi dilepas',
            self::Adjust => 'Penyesuaian',
            self::Opname => 'Stock opname',
            self::Production => 'Hasil produksi',
            self::Purchase => 'Pembelian',
            self::Return => 'Retur pembeli',
            self::TransferIn => 'Mutasi masuk',
            self::TransferOut => 'Mutasi keluar',
            self::ConsignmentOut => 'Titip jual keluar',
            self::ConsignmentReturn => 'Titip jual kembali',
        };
    }

    public function getColor(): string
    {
        return match ($this) {
            self::In, self::Production, self::Purchase, self::Return, self::TransferIn, self::ConsignmentReturn => 'success',
            self::Sale, self::TransferOut, self::ConsignmentOut => 'danger',
            self::Reserve, self::Release => 'warning',
            self::Adjust, self::Opname => 'info',
        };
    }
}
