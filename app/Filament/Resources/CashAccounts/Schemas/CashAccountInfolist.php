<?php

namespace App\Filament\Resources\CashAccounts\Schemas;

use App\Models\CashAccount;
use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CashAccountInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun Kas')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('name')
                                ->label('Nama akun'),
                            TextEntry::make('type')
                                ->label('Jenis')
                                ->badge(),
                            TextEntry::make('account_number')
                                ->label('Nomor rekening')
                                ->default('-'),
                            TextEntry::make('opening_balance')
                                ->label('Saldo awal')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('balance')
                                ->label('Saldo sekarang')
                                ->state(fn (CashAccount $record): string => Money::rupiah($record->balance())),
                            IconEntry::make('is_active')
                                ->label('Aktif')
                                ->boolean(),
                        ]),
                    ]),
            ]);
    }
}
