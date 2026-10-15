<?php

namespace App\Filament\Resources\StockOpnames\Tables;

use App\Filament\Resources\StockOpnames\StockOpnameResource;
use App\Models\StockOpname;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockOpnamesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('counted_at')
                    ->label('Tanggal hitung')
                    ->date('d M Y')
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Lokasi')
                    ->sortable(),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (string $state): string => $state === 'posted' ? 'Diposting' : 'Draft')
                    ->color(fn (string $state): string => $state === 'posted' ? 'success' : 'warning'),
                TextColumn::make('items_count')
                    ->counts([
                        'items' => fn (Builder $query): Builder => $query->where('difference', '!=', 0),
                    ])
                    ->label('Produk selisih')
                    ->default(0),
                TextColumn::make('posted_at')
                    ->label('Diposting')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->default('-'),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Lokasi')
                    ->relationship('warehouse', 'name'),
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
                    ->visible(fn (StockOpname $record): bool => StockOpnameResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (StockOpname $record): bool => StockOpnameResource::canDelete($record)),
            ])
            ->toolbarActions([]);
    }
}
