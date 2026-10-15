<?php

namespace App\Filament\Resources\Consignments\Schemas;

use App\Models\Consignment;
use App\Models\ConsignmentItem;
use App\Support\Money;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ConsignmentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Titip Jual')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('code')
                                ->label('Kode'),
                            TextEntry::make('customer.name')
                                ->label('Pelanggan'),
                            TextEntry::make('warehouse.name')
                                ->label('Lokasi'),
                            TextEntry::make('consigned_at')
                                ->label('Tanggal titip')
                                ->date('d M Y'),
                            TextEntry::make('due_at')
                                ->label('Jatuh tempo')
                                ->date('d M Y')
                                ->placeholder('-'),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'open' => 'Terbuka',
                                    'settled' => 'Selesai',
                                    'cancelled' => 'Batal',
                                    default => $state,
                                })
                                ->color(fn (string $state): string => match ($state) {
                                    'open' => 'warning',
                                    'settled' => 'success',
                                    'cancelled' => 'danger',
                                    default => 'gray',
                                }),
                        ]),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->default('-'),
                    ]),

                Section::make('Daftar Produk Dititipkan')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Item')
                            ->schema([
                                Grid::make(6)->schema([
                                    TextEntry::make('product.name')
                                        ->label('Produk'),
                                    TextEntry::make('qty_consigned')
                                        ->label('Dikirim'),
                                    TextEntry::make('qty_sold')
                                        ->label('Terjual'),
                                    TextEntry::make('qty_returned')
                                        ->label('Kembali'),
                                    TextEntry::make('remaining')
                                        ->label('Sisa')
                                        ->state(fn (ConsignmentItem $item): int => $item->remaining()),
                                    TextEntry::make('price')
                                        ->label('Harga titip')
                                        ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                                ]),
                            ]),
                    ]),
            ]);
    }
}
