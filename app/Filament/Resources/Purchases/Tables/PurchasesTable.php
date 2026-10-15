<?php

namespace App\Filament\Resources\Purchases\Tables;

use App\Filament\Resources\Purchases\PurchaseResource;
use App\Models\Purchase;
use App\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class PurchasesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('purchased_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('purchased_at')
                    ->label('Tanggal')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('supplier_name')
                    ->label('Supplier')
                    ->state(fn (Purchase $record): string => $record->supplierLabel())
                    ->searchable()
                    ->sortable(),
                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->sortable(),
                TextColumn::make('payment_status')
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
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                    ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('supplier_id')
                    ->label('Supplier')
                    ->relationship('supplier', 'name'),
                SelectFilter::make('payment_status')
                    ->label('Status bayar')
                    ->options([
                        'paid' => 'Lunas',
                        'unpaid' => 'Belum bayar',
                        'partial' => 'Sebagian',
                    ]),
                SelectFilter::make('status')
                    ->label('Status belanja')
                    ->options([
                        'draft' => 'Draft',
                        'posted' => 'Diposting',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Purchase $record): bool => PurchaseResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Purchase $record): bool => PurchaseResource::canDelete($record)),
            ]);
    }
}
