<?php

namespace App\Enums;

use Filament\Support\Contracts\HasLabel;

enum MaterialType: string implements HasLabel
{
    case Ingredient = 'ingredient';
    case Packaging = 'packaging';

    public function getLabel(): string
    {
        return match ($this) {
            self::Ingredient => 'Bahan baku',
            self::Packaging => 'Kemasan',
        };
    }
}
