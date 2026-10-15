<?php

namespace App\Filament\Resources\Materials\Schemas;

use App\Models\Material;
use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class MaterialInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Rincian Bahan')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('name')
                                ->label('Nama bahan'),
                            TextEntry::make('type')
                                ->label('Jenis')
                                ->badge(),
                            IconEntry::make('is_active')
                                ->label('Aktif')
                                ->boolean(),
                        ]),
                        Grid::make(4)->schema([
                            TextEntry::make('stock')
                                ->label('Stok')
                                ->formatStateUsing(fn ($state, Material $record): string =>
                                    (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . $record->unit
                                ),
                            TextEntry::make('avg_cost')
                                ->label('Harga rata-rata')
                                ->formatStateUsing(fn ($state, Material $record): string =>
                                    'Rp' . number_format((float) $state, 2, ',', '.') . ' / ' . $record->unit
                                ),
                            TextEntry::make('stock_value')
                                ->label('Nilai stok')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('min_stock')
                                ->label('Batas menipis')
                                ->formatStateUsing(fn ($state, Material $record): string =>
                                    number_format((float) $state, 2, ',', '.') . ' ' . $record->unit
                                ),
                        ]),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('Tidak ada catatan')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
