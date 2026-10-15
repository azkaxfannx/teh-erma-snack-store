<?php

namespace App\Filament\Resources\CashCategories\Tables;

use App\Filament\Resources\CashCategories\CashCategoryResource;
use App\Models\CashCategory;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class CashCategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama kategori')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => match ($state) {
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                        default => $state,
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'income' => 'success',
                        'expense' => 'danger',
                        default => 'gray',
                    }),
                IconColumn::make('is_system')
                    ->label('Sistem')
                    ->boolean(),
                TextColumn::make('transactions_count')
                    ->counts('transactions')
                    ->label('Transaksi')
                    ->default(0),
            ])
            ->defaultSort('name')
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'income' => 'Pemasukan',
                        'expense' => 'Pengeluaran',
                    ]),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (CashCategory $record): bool => CashCategoryResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (CashCategory $record): bool => CashCategoryResource::canDelete($record)),
            ])
            ->toolbarActions([]);
    }
}
