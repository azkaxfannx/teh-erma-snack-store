<?php

namespace App\Filament\Resources\Productions\Schemas;

use App\Models\Production;
use App\Models\ProductionItem;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Produksi')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('code')
                                ->label('Kode produksi'),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                                ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
                            TextEntry::make('product.name')
                                ->label('Produk'),
                            TextEntry::make('warehouse.name')
                                ->label('Lokasi tujuan'),
                        ]),
                        Grid::make(4)->schema([
                            TextEntry::make('batches')
                                ->label('Jumlah batch'),
                            TextEntry::make('planned_qty')
                                ->label('Rencana')
                                ->suffix(' pcs'),
                            TextEntry::make('actual_qty')
                                ->label('Hasil jadi')
                                ->suffix(' pcs'),
                            TextEntry::make('produced_at')
                                ->label('Tanggal produksi')
                                ->date('d M Y'),
                        ]),
                        Grid::make(3)->schema([
                            TextEntry::make('expires_at')
                                ->label('Kedaluwarsa')
                                ->date('d M Y')
                                ->placeholder('-'),
                            TextEntry::make('posted_at')
                                ->label('Waktu posting')
                                ->dateTime('d M Y H:i')
                                ->placeholder('-'),
                            TextEntry::make('user.name')
                                ->label('Diposting oleh')
                                ->default('-'),
                        ]),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('Tidak ada catatan')
                            ->columnSpanFull(),
                    ]),

                Section::make('Rincian Biaya & HPP')
                    ->schema([
                        Grid::make(5)->schema([
                            TextEntry::make('material_cost')
                                ->label('Biaya bahan')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('labor_cost')
                                ->label('Biaya tenaga kerja')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('overhead_cost')
                                ->label('Biaya overhead')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('total_cost')
                                ->label('Total biaya')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('unit_cost')
                                ->label('HPP / pcs')
                                ->formatStateUsing(fn ($state) => 'Rp' . number_format((float) $state, 2, ',', '.')),
                        ]),
                    ]),

                Section::make('Daftar Pemakaian Bahan')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Item')
                            ->schema([
                                TextEntry::make('material.name')
                                    ->label('Bahan'),
                                TextEntry::make('qty')
                                    ->label('Jumlah')
                                    ->formatStateUsing(fn ($state, ProductionItem $record) =>
                                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . ($record->material?->unit ?? '')
                                    ),
                                TextEntry::make('unit_cost')
                                    ->label('Harga satuan')
                                    ->formatStateUsing(fn ($state) => 'Rp' . number_format((float) $state, 2, ',', '.')),
                                TextEntry::make('line_cost')
                                    ->label('Subtotal')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
