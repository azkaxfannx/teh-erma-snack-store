<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Enums\MaterialType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Bahan')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama bahan')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label('Jenis')
                                ->options(MaterialType::class)
                                ->required(),
                        ]),
                        Grid::make(3)->schema([
                            Select::make('unit')
                                ->label('Satuan pakai')
                                ->options([
                                    'gram' => 'gram',
                                    'ml' => 'ml',
                                    'pcs' => 'pcs',
                                ])
                                ->required(),
                            TextInput::make('min_stock')
                                ->label('Batas menipis')
                                ->numeric()
                                ->default(0)
                                ->minValue(0)
                                ->helperText('Peringatan jika stok kurang dari atau sama dengan jumlah ini'),
                            Toggle::make('is_active')
                                ->label('Aktif')
                                ->default(true),
                        ]),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),
            ]);
    }
}
