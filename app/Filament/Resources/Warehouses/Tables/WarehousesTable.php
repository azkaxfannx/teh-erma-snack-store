<?php

namespace App\Filament\Resources\Warehouses\Tables;

use App\Filament\Resources\Warehouses\WarehouseResource;
use App\Models\Warehouse;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class WarehousesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                IconColumn::make('is_default')
                    ->label('Bawaan')
                    ->boolean(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
                TextColumn::make('stock_levels_sum_on_hand')
                    ->sum('stockLevels', 'on_hand')
                    ->label('Stok fisik')
                    ->default(0),
                // nama kolom WAJIB sama dengan alias withCount (stock_levels_count), kalau beda isinya selalu 0
                TextColumn::make('stock_levels_count')
                    ->counts([
                        'stockLevels' => fn (Builder $query): Builder => $query->where('on_hand', '>', 0),
                    ])
                    ->label('Produk berstok')
                    ->default(0),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Warehouse $record): bool => WarehouseResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Warehouse $record): bool => WarehouseResource::canDelete($record) && WarehouseResource::canDeleteRecord($record))
                    ->before(function (DeleteAction $action, Warehouse $record): void {
                        if (! WarehouseResource::canDeleteRecord($record)) {
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => WarehouseResource::canDeleteAny())
                        ->action(function (DeleteBulkAction $action, Collection $records): void {
                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! WarehouseResource::canDeleteRecord($record)) {
                                    $skipped++;
                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Sebagian lokasi stok dilewati')
                                    ->body("{$skipped} lokasi stok tidak bisa dihapus karena lokasi bawaan, masih ada stok, atau sudah punya riwayat transaksi. Nonaktifkan saja supaya riwayatnya tetap utuh.")
                                    ->send();
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->success()
                                    ->title("{$deleted} lokasi stok berhasil dihapus")
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
