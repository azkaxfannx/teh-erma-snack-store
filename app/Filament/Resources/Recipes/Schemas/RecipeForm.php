<?php

namespace App\Filament\Resources\Recipes\Schemas;

use App\Models\Material;
use App\Models\Product;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class RecipeForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Resep')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('product_id')
                                ->label('Produk')
                                ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('name')
                                ->label('Nama resep')
                                ->placeholder('Contoh: Resep Standar Kemasan 250g')
                                ->required()
                                ->maxLength(255),
                        ]),
                        Grid::make(3)->schema([
                            TextInput::make('yield_qty')
                                ->label('Hasil per batch')
                                ->suffix('pcs')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->default(100)
                                ->required(),
                            TextInput::make('labor_cost')
                                ->label('Biaya tenaga kerja / batch')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0),
                            TextInput::make('overhead_cost')
                                ->label('Biaya overhead / batch')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->default(0),
                        ]),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                        Textarea::make('notes')
                            ->label('Catatan resep')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),

                Section::make('Komposisi Bahan (BOM)')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label('Bahan Baku & Kemasan')
                            ->schema([
                                Select::make('material_id')
                                    ->label('Bahan')
                                    ->options(fn () => Material::query()->where('is_active', true)->orderBy('name')->get()->mapWithKeys(
                                        fn (Material $m) => [$m->id => "{$m->name} ({$m->unit})"]
                                    ))
                                    ->searchable()
                                    ->required()
                                    ->live(),
                                TextInput::make('qty')
                                    ->label('Jumlah')
                                    ->numeric()
                                    ->minValue(0.001)
                                    ->required()
                                    ->suffix(function (Get $get): string {
                                        $materialId = $get('material_id');
                                        if (! $materialId) {
                                            return '';
                                        }
                                        $material = Material::find($materialId);

                                        return $material ? $material->unit : '';
                                    }),
                                Select::make('basis')
                                    ->label('Basis hitungan')
                                    ->options([
                                        'batch' => 'per batch (adonan)',
                                        'pcs' => 'per kemasan jadi',
                                    ])
                                    ->default('batch')
                                    ->helperText('Plastik, stiker, dan kemasan lain dihitung per kemasan jadi')
                                    ->required(),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
