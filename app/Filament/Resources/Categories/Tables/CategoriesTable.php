<?php

namespace App\Filament\Resources\Categories\Tables;

use App\Filament\Resources\Categories\CategoryResource;
use App\Models\Category;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\ImageColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Columns\ToggleColumn;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class CategoriesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                ImageColumn::make('image')
                    ->label('Gambar')
                    ->disk('public'),
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('products_count')
                    ->counts('products')
                    ->label('Produk')
                    ->default(0),
                TextColumn::make('sort_order')
                    ->label('Urutan')
                    ->sortable(),
                ToggleColumn::make('is_active')
                    ->label('Tampil di toko')
                    ->disabled(fn (?Category $record): bool => $record === null ? ! CategoryResource::canCreate() : ! CategoryResource::canEdit($record)),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Category $record): bool => CategoryResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(function (?Category $record): bool {
                        if ($record === null) {
                            return true;
                        }
                        return CategoryResource::canDelete($record) && $record->products()->doesntExist();
                    })
                    ->before(function (DeleteAction $action, Category $record): void {
                        if ($record->products()->exists()) {
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => CategoryResource::canDeleteAny())
                        ->action(function (DeleteBulkAction $action, Collection $records): void {
                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if ($record->products()->exists()) {
                                    $skipped++;
                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Sebagian kategori dilewati')
                                    ->body("{$skipped} kategori tidak dapat dihapus karena masih memiliki produk.")
                                    ->send();
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->success()
                                    ->title("{$deleted} kategori berhasil dihapus")
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
