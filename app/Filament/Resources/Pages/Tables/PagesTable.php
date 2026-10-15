<?php

namespace App\Filament\Resources\Pages\Tables;

use App\Filament\Resources\Pages\PageResource;
use App\Models\Page;
use Filament\Actions\Action;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class PagesTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('sort_order')
            ->columns([
                TextColumn::make('title')
                    ->label('Judul')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('url')
                    ->label('Alamat halaman')
                    ->state(fn (Page $record): string => $record->url())
                    ->url(fn (Page $record): string => $record->url())
                    ->openUrlInNewTab()
                    ->color('primary'),
                TextColumn::make('footer_group')
                    ->label('Grup footer')
                    ->formatStateUsing(fn (?string $state): string => match ($state) {
                        'info' => 'Info',
                        'legal' => 'Legal',
                        default => 'Tidak tampil di footer',
                    })
                    ->badge(),
                IconColumn::make('is_published')
                    ->label('Terbit')
                    ->boolean(),
                TextColumn::make('updated_at')
                    ->label('Diubah')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
            ])
            ->filters([
                //
            ])
            ->recordActions([
                Action::make('view_website')
                    ->label('Lihat di website')
                    ->icon('heroicon-m-arrow-top-right-on-square')
                    ->url(fn (Page $record): string => $record->url())
                    ->openUrlInNewTab(),
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Page $record): bool => PageResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Page $record): bool => PageResource::canDelete($record)),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->action(function (\Illuminate\Database\Eloquent\Collection $records): void {
                            $records->each(function (Page $record): void {
                                if (! in_array($record->slug, Page::FIXED_SLUGS, true)) {
                                    $record->delete();
                                }
                            });
                        })
                        ->visible(fn (): bool => PageResource::canDeleteAny()),
                ]),
            ]);
    }
}
