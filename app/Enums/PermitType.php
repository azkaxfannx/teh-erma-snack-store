<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum PermitType: string implements HasLabel
{
    case Pirt = 'pirt';
    case Halal = 'halal';
    case BpomMd = 'bpom_md';

    public function getLabel(): string
    {
        return match ($this) {
            self::Pirt => 'P-IRT',
            self::Halal => 'Sertifikat halal',
            self::BpomMd => 'BPOM MD',
        };
    }
}
