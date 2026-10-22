<?php

namespace App\Filament\Resources\ProductReviews\Tables;

use App\Filament\Resources\ProductReviews\ProductReviewResource;
use App\Models\ProductReview;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;

class ProductReviewsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Dikirim')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable(),
                TextColumn::make('rating')
                    ->label('Nilai')
                    ->formatStateUsing(fn ($state): string => str_repeat('★', (int) $state).str_repeat('☆', 5 - (int) $state))
                    ->sortable(),
                TextColumn::make('author_name')
                    ->label('Nama')
                    ->searchable(),
                TextColumn::make('body')
                    ->label('Ulasan')
                    ->limit(80)
                    ->placeholder('-')
                    ->wrap(),
                TextColumn::make('is_published')
                    ->label('Status')
                    ->badge()
                    ->formatStateUsing(fn (bool $state): string => $state ? 'Tayang' : 'Menunggu dicek')
                    ->color(fn (bool $state): string => $state ? 'success' : 'warning'),
            ])
            ->filters([
                TernaryFilter::make('is_published')
                    ->label('Status')
                    ->trueLabel('Tayang')
                    ->falseLabel('Menunggu dicek'),
            ])
            ->recordActions([
                ViewAction::make(),
                static::getPublishAction(),
                static::getHideAction(),
                DeleteAction::make()
                    ->visible(fn (ProductReview $record): bool => ProductReviewResource::canDelete($record)),
            ]);
    }

    public static function getPublishAction(): Action
    {
        return Action::make('publish')
            ->label('Tayangkan')
            ->icon(Heroicon::OutlinedEye)
            ->color('success')
            ->visible(fn (ProductReview $record): bool => ! $record->is_published && ProductReviewResource::canDelete($record))
            ->action(function (ProductReview $record): void {
                $record->forceFill(['is_published' => true, 'published_at' => $record->published_at ?? now()])->save();
                Notification::make()->success()->title('Ulasan tayang di halaman produk')->send();
            });
    }

    public static function getHideAction(): Action
    {
        return Action::make('hide')
            ->label('Sembunyikan')
            ->icon(Heroicon::OutlinedEyeSlash)
            ->color('gray')
            ->visible(fn (ProductReview $record): bool => $record->is_published && ProductReviewResource::canDelete($record))
            ->action(function (ProductReview $record): void {
                $record->forceFill(['is_published' => false])->save();
                Notification::make()->success()->title('Ulasan disembunyikan')->send();
            });
    }
}
