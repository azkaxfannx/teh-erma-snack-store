<?php

namespace App\Filament\Resources\CashAccounts\Tables;

use App\Filament\Resources\CashAccounts\CashAccountResource;
use App\Models\CashAccount;
use App\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class CashAccountsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama akun')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('balance')
                    ->label('Saldo sekarang')
                    ->state(fn (CashAccount $record): int => $record->balance())
                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (CashAccount $record): bool => CashAccountResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (CashAccount $record): bool => CashAccountResource::canDelete($record)),
            ])
            ->toolbarActions([]);
    }
}
