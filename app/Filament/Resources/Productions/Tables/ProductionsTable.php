<?php

namespace App\Filament\Resources\Productions\Tables;

use App\Filament\Resources\Productions\ProductionResource;
use App\Models\Production;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;

class ProductionsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('produced_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('produced_at')
                    ->label('Tanggal produksi')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('batches')
                    ->label('Batch')
                    ->sortable(),
                TextColumn::make('planned_qty')
                    ->label('Rencana')
                    ->suffix(' pcs')
                    ->sortable(),
                TextColumn::make('actual_qty')
                    ->label('Hasil')
                    ->suffix(' pcs')
                    ->sortable(),
                TextColumn::make('unit_cost')
                    ->label('HPP / pcs')
                    ->state(fn (Production $record): float => (float) $record->unit_cost)
                    ->formatStateUsing(fn ($state): string =>
                        (float) $state > 0 ? 'Rp' . number_format((float) $state, 2, ',', '.') : '-'
                    )
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                    ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
            ])
            ->filters([
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'draft' => 'Draft',
                        'posted' => 'Diposting',
                    ]),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Production $record): bool => ProductionResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Production $record): bool => ProductionResource::canDelete($record)),
            ]);
    }
}
