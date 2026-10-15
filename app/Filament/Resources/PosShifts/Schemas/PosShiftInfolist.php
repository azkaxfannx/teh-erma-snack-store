<?php

namespace App\Filament\Resources\PosShifts\Schemas;

use App\Models\PosShift;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class PosShiftInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('opened_at')
                    ->label('Dibuka pada')
                    ->dateTime('d M Y H:i'),
                TextEntry::make('closed_at')
                    ->label('Ditutup pada')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
                TextEntry::make('user.name')
                    ->label('Kasir'),
                TextEntry::make('warehouse.name')
                    ->label('Lokasi'),
                TextEntry::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (PosShift $record): string => $record->isOpen() ? 'Buka' : 'Tutup')
                    ->color(fn (PosShift $record): string => $record->isOpen() ? 'warning' : 'gray'),
                TextEntry::make('opening_cash')
                    ->label('Modal awal')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextEntry::make('cash_sales')
                    ->label('Penjualan tunai')
                    ->state(fn (PosShift $record): int => $record->cashSales())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextEntry::make('qris_sales')
                    ->label('Penjualan QRIS')
                    ->state(fn (PosShift $record): int => $record->qrisSales())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextEntry::make('expected_cash')
                    ->label('Kas seharusnya')
                    ->state(fn (PosShift $record): int => $record->closed_at ? (int) $record->expected_cash : $record->expectedCash())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextEntry::make('counted_cash')
                    ->label('Kas dihitung')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state): string => $state !== null ? Money::rupiah($state) : '-'),
                TextEntry::make('difference')
                    ->label('Selisih')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state): string => $state !== null ? Money::rupiah($state) : '-')
                    ->color(fn ($state): ?string => $state === null ? null : ($state == 0 ? 'success' : 'danger')),
                TextEntry::make('notes')
                    ->label('Catatan')
                    ->placeholder('-')
                    ->columnSpanFull(),
            ]);
    }
}
