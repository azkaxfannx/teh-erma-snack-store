<?php

namespace App\Filament\Resources\CashTransactions\Schemas;

use App\Models\CashTransaction;
use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CashTransactionInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Transaksi')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('occurred_at')
                                ->label('Tanggal')
                                ->date('d M Y'),
                            TextEntry::make('type')
                                ->label('Jenis')
                                ->badge()
                                ->formatStateUsing(fn (string $state): string => match ($state) {
                                    'in' => 'Masuk',
                                    'out' => 'Keluar',
                                    'transfer' => 'Pindah',
                                    default => $state,
                                })
                                ->color(fn (string $state): string => match ($state) {
                                    'in' => 'success',
                                    'out' => 'danger',
                                    default => 'gray',
                                }),
                            TextEntry::make('account.name')
                                ->label('Akun'),
                            TextEntry::make('counterAccount.name')
                                ->label('Ke akun')
                                ->visible(fn (CashTransaction $record): bool => $record->type === 'transfer')
                                ->default('-'),
                            TextEntry::make('category.name')
                                ->label('Kategori')
                                ->default('-'),
                            TextEntry::make('amount')
                                ->label('Jumlah')
                                ->formatStateUsing(fn (CashTransaction $record) => ($record->type === 'in' ? '+' : '-').Money::rupiah($record->amount)),
                            TextEntry::make('source')
                                ->label('Sumber')
                                ->state(fn (CashTransaction $record): string => $record->sourceLabel() ?? '-'),
                            IconEntry::make('is_owner_draw')
                                ->label('Prive')
                                ->boolean()
                                ->visible(fn (CashTransaction $record): bool => $record->type === 'out'),
                        ]),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->default('-'),
                    ]),
            ]);
    }
}
