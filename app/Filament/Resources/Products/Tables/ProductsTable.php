<?php

namespace App\Filament\Resources\Products\Tables;

use App\Filament\Resources\Products\ProductResource;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ReplicateAction;
use Filament\Actions\RestoreAction;
use Filament\Actions\RestoreBulkAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Filters\TrashedFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class ProductsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->reorderable('sort_order')
            ->authorizeReorder(fn (): bool => ProductResource::canCreate())
            ->modifyQueryUsing(fn (Builder $query) => $query->with(['category', 'stockLevels']))
            ->columns([
                ImageColumn::make('image')
                    ->label('Foto')
                    ->disk('public')
                    ->square()
                    ->size(48),
                TextColumn::make('name')
                    ->label('Nama')
                    ->description(fn (Product $record): string => $record->sku)
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        return $query->where(function (Builder $q) use ($search): void {
                            $q->where('name', 'like', "%{$search}%")
                                ->orWhere('sku', 'like', "%{$search}%");
                        });
                    })
                    ->sortable(),
                TextColumn::make('category.name')
                    ->label('Kategori')
                    ->badge(),
                TextColumn::make('price')
                    ->label('Harga')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->sortable(),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->state(function (Product $record): int {
                        $warehouse = Warehouse::query()->where('is_default', true)->first() ?? Warehouse::query()->orderBy('id')->first();
                        if (! $warehouse) {
                            return 0;
                        }

                        return $record->availableIn($warehouse->id);
                    })
                    ->color(fn (int $state, Product $record): ?string => $state <= $record->min_stock ? 'danger' : null),
                ToggleColumn::make('is_active')
                    ->label('Tampil di toko')
                    ->disabled(fn (?Product $record): bool => $record === null ? ! ProductResource::canCreate() : ! ProductResource::canEdit($record)),
                ToggleColumn::make('is_featured')
                    ->label('Unggulan')
                    ->disabled(fn (?Product $record): bool => $record === null ? ! ProductResource::canCreate() : ! ProductResource::canEdit($record)),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('category_id')
                    ->label('Kategori')
                    ->relationship('category', 'name')
                    ->searchable()
                    ->preload(),
                TernaryFilter::make('is_active')
                    ->label('Tampil di toko'),
                TernaryFilter::make('is_featured')
                    ->label('Unggulan'),
                Filter::make('low_stock')
                    ->label('Stok menipis')
                    ->query(function (Builder $query): Builder {
                        $warehouse = Warehouse::query()->where('is_default', true)->first() ?? Warehouse::query()->orderBy('id')->first();
                        if (! $warehouse) {
                            return $query;
                        }

                        $defaultWarehouseId = $warehouse->id;

                        return $query->where(function (Builder $q) use ($defaultWarehouseId): void {
                            $q->whereHas('stockLevels', function (Builder $sq) use ($defaultWarehouseId): void {
                                $sq->where('warehouse_id', $defaultWarehouseId)
                                    ->whereRaw('(on_hand - reserved) <= products.min_stock');
                            })->orWhereDoesntHave('stockLevels', function (Builder $sq) use ($defaultWarehouseId): void {
                                $sq->where('warehouse_id', $defaultWarehouseId);
                            });
                        });
                    }),
                TrashedFilter::make(),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Product $record): bool => ProductResource::canEdit($record)),
                ReplicateAction::make('replicate')
                    ->label('Duplikat')
                    ->visible(fn (Product $record): bool => ProductResource::canCreate())
                    ->beforeReplicaSaved(function (Product $replica): void {
                        $replica->slug = static::generateUniqueReplicaSlug($replica->slug);
                        $replica->sku = static::generateUniqueReplicaSku($replica->sku);
                        $replica->is_active = false;
                        $replica->is_featured = false;
                    })
                    ->successRedirectUrl(fn (Product $replica): string => ProductResource::getUrl('edit', ['record' => $replica])),
                DeleteAction::make()
                    ->modalDescription('Produk disembunyikan dari toko dan bisa dipulihkan. Riwayat pesanan dan stok tetap utuh.')
                    ->visible(fn (Product $record): bool => ProductResource::canDelete($record)),
                RestoreAction::make()
                    ->visible(fn (Product $record): bool => ProductResource::canDelete($record) && $record->trashed()),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->modalDescription('Produk disembunyikan dari toko dan bisa dipulihkan. Riwayat pesanan dan stok tetap utuh.')
                        ->visible(fn (): bool => ProductResource::canDeleteAny()),
                    RestoreBulkAction::make()
                        ->visible(fn (): bool => ProductResource::canDeleteAny()),
                ]),
            ]);
    }

    private static function generateUniqueReplicaSlug(string $originalSlug): string
    {
        $baseSlug = $originalSlug . '-salinan';
        $slug = $baseSlug;
        $i = 2;
        while (Product::withTrashed()->where('slug', $slug)->exists()) {
            $slug = $baseSlug . '-' . $i;
            $i++;
        }

        return $slug;
    }

    private static function generateUniqueReplicaSku(string $originalSku): string
    {
        $baseSku = strtoupper($originalSku) . '-SALINAN';
        $sku = $baseSku;
        $i = 2;
        while (Product::withTrashed()->where('sku', $sku)->exists()) {
            $sku = $baseSku . '-' . $i;
            $i++;
        }

        return $sku;
    }
}
