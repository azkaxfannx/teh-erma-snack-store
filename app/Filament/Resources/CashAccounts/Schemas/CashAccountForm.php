<?php

namespace App\Filament\Resources\CashAccounts\Schemas;

use App\Enums\CashAccountType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class CashAccountForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Akun Kas')
                    ->schema([
                        Grid::make(2)->schema([
                            TextInput::make('name')
                                ->label('Nama akun')
                                ->required()
                                ->maxLength(255),
                            Select::make('type')
                                ->label('Jenis')
                                ->options(CashAccountType::class)
                                ->default(CashAccountType::Cash)
                                ->required(),
                            TextInput::make('account_number')
                                ->label('Nomor rekening / akun')
                                ->maxLength(40),
                            TextInput::make('opening_balance')
                                ->label('Saldo awal')
                                ->numeric()
                                ->integer()
                                ->minValue(0)
                                ->prefix('Rp')
                                ->default(0)
                                ->required(),
                        ]),
                        Toggle::make('is_active')
                            ->label('Aktif')
                            ->default(true),
                    ]),
            ]);
    }
}
