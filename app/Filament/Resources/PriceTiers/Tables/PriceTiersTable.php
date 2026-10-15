<?php

namespace App\Filament\Resources\PriceTiers\Tables;

use App\Enums\CustomerType;
use App\Filament\Resources\PriceTiers\PriceTierResource;
use App\Models\PriceTier;
use App\Support\Money;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PriceTiersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->description('Harga ini otomatis dipakai di pesanan manual untuk pelanggan bertipe reseller atau agen. Produk yang punya aturan sendiri hanya memakai aturannya sendiri; aturan "Semua produk" berlaku untuk produk lain. Kalau beberapa aturan minimal belinya terpenuhi, dipakai harga yang paling murah.')
            ->modifyQueryUsing(fn (Builder $query) => $query->with('product')->orderBy('customer_type')->orderBy('product_id')->orderBy('min_qty'))
            ->columns([
                TextColumn::make('customer_type')
                    ->label('Untuk')
                    ->badge(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->placeholder('Semua produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('min_qty')
                    ->label('Minimal beli')
                    ->suffix(' pcs')
                    ->sortable(),
                TextColumn::make('price_or_discount')
                    ->label('Harga / Potongan')
                    ->state(function (PriceTier $record): string {
                        if ($record->price !== null) {
                            return Money::rupiah($record->price);
                        }

                        $percent = (float) $record->discount_percent;
                        $formattedPercent = (round($percent) == $percent) ? (string) (int) $percent : (string) $percent;

                        return "potong {$formattedPercent}%";
                    }),
                ToggleColumn::make('is_active')
                    ->label('Aktif')
                    ->disabled(fn (?PriceTier $record): bool => $record === null ? ! PriceTierResource::canCreate() : ! PriceTierResource::canEdit($record)),
            ])
            ->filters([
                SelectFilter::make('customer_type')
                    ->label('Untuk')
                    ->options([
                        CustomerType::Reseller->value => CustomerType::Reseller->getLabel(),
                        CustomerType::Agent->value => CustomerType::Agent->getLabel(),
                    ]),
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload(),
            ])
            ->recordActions([
                EditAction::make()
                    ->visible(fn (PriceTier $record): bool => PriceTierResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (PriceTier $record): bool => PriceTierResource::canDelete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => PriceTierResource::canDeleteAny()),
                ]),
            ]);
    }
}
