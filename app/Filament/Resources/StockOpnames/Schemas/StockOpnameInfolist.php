<?php

namespace App\Filament\Resources\StockOpnames\Schemas;

use App\Models\StockOpname;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class StockOpnameInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan Stock Opname')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('code')
                                ->label('Kode'),
                            TextEntry::make('warehouse.name')
                                ->label('Lokasi'),
                            TextEntry::make('counted_at')
                                ->label('Tanggal hitung')
                                ->date('d M Y'),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                                ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
                            TextEntry::make('user.name')
                                ->label('Diposting oleh')
                                ->default('-'),
                            TextEntry::make('posted_at')
                                ->label('Waktu posting')
                                ->dateTime('d M Y H:i')
                                ->placeholder('-'),
                        ]),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->default('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Hasil Hitungan Fisik')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Daftar Produk')
                            ->columns(5)
                            ->columnSpanFull()
                            ->schema([
                                TextEntry::make('product.name')
                                    ->label('Produk'),
                                TextEntry::make('system_qty')
                                    ->label('Saldo sistem'),
                                TextEntry::make('counted_qty')
                                    ->label('Hitungan fisik'),
                                TextEntry::make('difference')
                                    ->label('Selisih')
                                    ->badge()
                                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                                    ->color(fn (int $state): string => match (true) {
                                        $state > 0 => 'warning',
                                        $state < 0 => 'danger',
                                        default => 'gray',
                                    }),
                                TextEntry::make('note')
                                    ->label('Catatan')
                                    ->default('-'),
                            ]),
                    ]),
            ]);
    }
}
