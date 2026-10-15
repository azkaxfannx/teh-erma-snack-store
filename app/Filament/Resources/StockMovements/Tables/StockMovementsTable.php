<?php

namespace App\Filament\Resources\StockMovements\Tables;

use App\Enums\StockMovementType;
use App\Models\Order;
use App\Models\StockMovement;
use App\Models\StockOpname;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockMovementsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('created_at')
                    ->label('Waktu')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('warehouse.name')
                    ->label('Lokasi')
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('on_hand_change')
                    ->label('Perubahan fisik')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state)
                    ->color(fn (int $state): string => $state > 0 ? 'success' : ($state < 0 ? 'danger' : 'gray')),
                TextColumn::make('reserved_change')
                    ->label('Perubahan dipesan')
                    ->formatStateUsing(fn (int $state): string => $state > 0 ? "+{$state}" : (string) $state),
                TextColumn::make('on_hand_after')
                    ->label('Fisik sesudah'),
                TextColumn::make('reserved_after')
                    ->label('Dipesan sesudah'),
                TextColumn::make('reference')
                    ->label('Referensi')
                    ->state(function (StockMovement $record): string {
                        $ref = $record->reference;
                        if ($ref instanceof Order) {
                            return $ref->code;
                        }
                        if ($ref instanceof StockOpname) {
                            return $ref->code;
                        }

                        return '-';
                    })
                    ->url(function (StockMovement $record): ?string {
                        $ref = $record->reference;
                        if ($ref instanceof Order) {
                            return url("/admin/orders/{$ref->id}");
                        }
                        if ($ref instanceof StockOpname) {
                            return url("/admin/stock-opnames/{$ref->id}");
                        }

                        return null;
                    }),
                TextColumn::make('user.name')
                    ->label('Oleh')
                    ->default('-'),
                TextColumn::make('note')
                    ->label('Catatan')
                    ->default('-')
                    ->limit(50),
            ])
            ->defaultSort('created_at', 'desc')
            ->filters([
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
                SelectFilter::make('warehouse_id')
                    ->label('Lokasi')
                    ->relationship('warehouse', 'name'),
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(StockMovementType::class)
                    ->multiple(),
                Filter::make('created_at')
                    ->label('Rentang tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari tanggal'),
                        DatePicker::make('until')->label('Sampai tanggal'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([])
            ->toolbarActions([]);
    }
}
