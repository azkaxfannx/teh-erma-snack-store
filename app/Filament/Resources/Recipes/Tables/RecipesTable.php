<?php

namespace App\Filament\Resources\Recipes\Tables;

use App\Filament\Resources\Recipes\RecipeResource;
use App\Models\Recipe;
use App\Support\Money;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class RecipesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('name')
                    ->label('Nama resep')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('yield_qty')
                    ->label('Hasil / batch')
                    ->suffix(' pcs')
                    ->sortable(),
                TextColumn::make('estimated_unit_cost')
                    ->label('Perkiraan HPP / pcs')
                    ->state(fn (Recipe $record): ?int => $record->estimatedUnitCost() !== null ? (int) round($record->estimatedUnitCost()) : null)
                    ->formatStateUsing(fn ($state) => $state !== null ? Money::rupiah($state) : '-'),
                TextColumn::make('product.price')
                    ->label('Harga jual')
                    ->formatStateUsing(fn ($state) => $state !== null ? Money::rupiah($state) : '-'),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name'),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Recipe $record): bool => RecipeResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Recipe $record): bool => RecipeResource::canDelete($record)),
            ]);
    }
}
