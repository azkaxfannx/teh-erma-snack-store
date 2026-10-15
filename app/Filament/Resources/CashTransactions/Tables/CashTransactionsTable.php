<?php

namespace App\Filament\Resources\CashTransactions\Tables;

use App\Filament\Resources\CashTransactions\CashTransactionResource;
use App\Models\CashTransaction;
use App\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class CashTransactionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('occurred_at')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('account.name')
                    ->label('Akun')
                    ->sortable(),
                TextColumn::make('type')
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
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->default('-'),
                TextColumn::make('description')
                    ->label('Deskripsi')
                    ->default('-')
                    ->searchable(),
                TextColumn::make('amount')
                    ->label('Jumlah')
                    ->state(function (CashTransaction $record): string {
                        $sign = $record->type === 'in' ? '+' : '-';

                        return $sign.Money::rupiah($record->amount);
                    })
                    ->color(fn (CashTransaction $record): string => match ($record->type) {
                        'in' => 'success',
                        'out' => 'danger',
                        default => 'gray',
                    })
                    ->sortable(),
                TextColumn::make('source')
                    ->label('Sumber')
                    ->state(fn (CashTransaction $record): string => $record->sourceLabel() ?? '-'),
            ])
            ->defaultSort('occurred_at', 'desc')
            ->filters([
                SelectFilter::make('cash_account_id')
                    ->label('Akun')
                    ->relationship('account', 'name'),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options([
                        'in' => 'Masuk',
                        'out' => 'Keluar',
                        'transfer' => 'Pindah',
                    ]),
                SelectFilter::make('cash_category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name'),
                Filter::make('occurred_at')
                    ->label('Rentang tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $from) => $q->whereDate('occurred_at', '>=', $from))
                            ->when($data['until'] ?? null, fn (Builder $q, $until) => $q->whereDate('occurred_at', '<=', $until));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (CashTransaction $record): bool => CashTransactionResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (CashTransaction $record): bool => CashTransactionResource::canDelete($record)),
            ])
            ->toolbarActions([]);
    }
}
