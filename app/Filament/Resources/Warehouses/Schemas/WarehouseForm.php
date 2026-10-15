<?php

namespace App\Filament\Resources\Warehouses\Schemas;

use App\Models\Warehouse;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class WarehouseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('code')
                    ->label('Kode')
                    ->required()
                    ->maxLength(20)
                    ->unique(Warehouse::class, 'code', ignoreRecord: true)
                    ->dehydrateStateUsing(fn (?string $state): ?string => $state ? strtoupper(str_replace(' ', '', $state)) : null),
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                Textarea::make('address')
                    ->label('Alamat')
                    ->columnSpanFull(),
                Toggle::make('is_default')
                    ->label('Lokasi bawaan toko online')
                    ->helperText(fn (?Warehouse $record): string => $record?->is_default
                        ? 'Ini lokasi bawaan. Untuk memindahkan, buka lokasi lain lalu jadikan bawaan.'
                        : 'Stok lokasi bawaan yang dijual di toko online dan kasir.')
                    ->disabled(fn (?Warehouse $record): bool => (bool) $record?->is_default)
                    ->live()
                    ->afterStateUpdated(function (bool $state, Set $set): void {
                        if ($state) {
                            $set('is_active', true);
                        }
                    }),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true)
                    ->disabled(fn (Get $get): bool => (bool) $get('is_default'))
                    ->dehydrated(),
            ]);
    }
}
