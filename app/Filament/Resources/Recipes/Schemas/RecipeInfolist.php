<?php

namespace App\Filament\Resources\Recipes\Schemas;

use App\Models\Recipe;
use App\Models\RecipeItem;
use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class RecipeInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Resep')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('product.name')
                                ->label('Produk'),
                            TextEntry::make('name')
                                ->label('Nama resep'),
                            IconEntry::make('is_active')
                                ->label('Aktif')
                                ->boolean(),
                        ]),
                        Grid::make(4)->schema([
                            TextEntry::make('yield_qty')
                                ->label('Hasil per batch')
                                ->suffix(' pcs'),
                            TextEntry::make('estimated_unit_cost')
                                ->label('Perkiraan HPP / pcs')
                                ->state(fn (Recipe $record): ?int => $record->estimatedUnitCost() !== null ? (int) round($record->estimatedUnitCost()) : null)
                                ->formatStateUsing(fn ($state) => $state !== null ? Money::rupiah($state) : '-'),
                            TextEntry::make('product.price')
                                ->label('Harga jual produk')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('labor_cost')
                                ->label('Tenaga / batch')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        ]),
                        TextEntry::make('overhead_cost')
                            ->label('Overhead / batch')
                            ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('Tidak ada catatan')
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Bahan Resep')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Komposisi')
                            ->schema([
                                TextEntry::make('material.name')
                                    ->label('Bahan'),
                                TextEntry::make('qty')
                                    ->label('Jumlah')
                                    ->formatStateUsing(fn ($state, RecipeItem $record) =>
                                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . ($record->material?->unit ?? '')
                                    ),
                                TextEntry::make('basis')
                                    ->label('Basis hitungan')
                                    ->formatStateUsing(fn (string $state) => $state === 'pcs' ? 'per kemasan jadi' : 'per batch (adonan)'),
                            ])
                            ->columns(3)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
