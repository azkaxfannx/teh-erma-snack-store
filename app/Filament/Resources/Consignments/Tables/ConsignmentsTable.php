<?php

namespace App\Filament\Resources\Consignments\Tables;

use App\Models\Consignment;
use App\Support\Money;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ConsignmentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('customer.name')
                    ->label('Pelanggan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('consigned_at')
                    ->label('Tanggal titip')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('due_at')
                    ->label('Jatuh tempo')
                    ->date('d M Y')
                    ->color(fn (Consignment $record): ?string => ($record->status === 'open' && $record->due_at && $record->due_at->isPast()) ? 'danger' : null)
                    ->sortable(),
                TextColumn::make('total_qty')
                    ->label('Pcs dikirim')
                    ->state(fn (Consignment $record): int => $record->totalQty()),
                TextColumn::make('total_value')
                    ->label('Nilai titip')
                    ->state(fn (Consignment $record): string => Money::rupiah($record->totalValue())),
                TextColumn::make('status')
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
            ])
            ->defaultSort('consigned_at', 'desc')
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Terbuka',
                        'settled' => 'Selesai',
                        'cancelled' => 'Batal',
                    ]),
                SelectFilter::make('customer_id')
                    ->label('Pelanggan')
                    ->relationship('customer', 'name'),
            ])
            ->recordActions([
                ViewAction::make(),
            ])
            ->toolbarActions([]);
    }
}
