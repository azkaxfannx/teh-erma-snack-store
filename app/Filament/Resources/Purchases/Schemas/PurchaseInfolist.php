<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\Purchase;
use App\Models\PurchaseItem;
use App\Support\Money;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PurchaseInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Belanja')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('code')
                                ->label('Kode belanja'),
                            TextEntry::make('status')
                                ->label('Status belanja')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                                ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
                            TextEntry::make('supplier_label')
                                ->label('Supplier')
                                ->state(fn (Purchase $record): string => $record->supplierLabel()),
                            TextEntry::make('purchased_at')
                                ->label('Tanggal belanja')
                                ->date('d M Y'),
                        ]),
                        Grid::make(4)->schema([
                            TextEntry::make('subtotal')
                                ->label('Subtotal item')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('other_cost')
                                ->label('Ongkos lain')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('total')
                                ->label('Total belanja')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('payment_status')
                                ->label('Status bayar')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'paid' => 'Lunas',
                                    'unpaid' => 'Belum bayar',
                                    'partial' => 'Sebagian',
                                    default => $state,
                                })
                                ->color(fn (string $state): string => match ($state) {
                                    'paid' => 'success',
                                    'partial' => 'warning',
                                    'unpaid' => 'danger',
                                    default => 'gray',
                                }),
                        ]),
                        Grid::make(3)->schema([
                            TextEntry::make('paid_amount')
                                ->label('Jumlah terbayar')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('posted_at')
                                ->label('Waktu posting')
                                ->dateTime('d M Y H:i')
                                ->placeholder('-'),
                            TextEntry::make('user.name')
                                ->label('Oleh')
                                ->default('-'),
                        ]),
                        TextEntry::make('notes')
                            ->label('Catatan')
                            ->placeholder('Tidak ada catatan')
                            ->columnSpanFull(),
                        ImageEntry::make('receipt_photo')
                            ->label('Foto nota belanja')
                            ->disk('public')
                            ->visible(fn (?Purchase $record): bool => (bool) $record?->receipt_photo)
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Barang Belanja')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Item')
                            ->schema([
                                TextEntry::make('nama_barang')
                                    ->label('Barang / Bahan')
                                    ->state(fn (PurchaseItem $record): string => $record->material?->name ?? $record->product?->name ?? $record->description ?? '-'),
                                TextEntry::make('qty')
                                    ->label('Jumlah beli')
                                    ->formatStateUsing(fn ($state, PurchaseItem $record): string =>
                                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . ($record->unit_name ?? '')
                                    ),
                                TextEntry::make('unit_price')
                                    ->label('Harga satuan')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                                TextEntry::make('line_total')
                                    ->label('Subtotal')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            ])
                            ->columns(4)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
