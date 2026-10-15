<?php

namespace App\Filament\Resources\Suppliers\Tables;

use App\Enums\SupplierType;
use App\Filament\Resources\Suppliers\SupplierResource;
use App\Models\Supplier;
use App\Support\Phone;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Filters\TernaryFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Collection;

class SuppliersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state)),
                TextColumn::make('purchases_count')
                    ->counts('purchases')
                    ->label('Belanja')
                    ->default(0),
                IconColumn::make('repack_approval_file')
                    ->label('Surat kemas ulang')
                    ->boolean()
                    ->state(fn (Supplier $record): bool => ! empty($record->repack_approval_file)),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(SupplierType::class),
                TernaryFilter::make('is_active')
                    ->label('Aktif'),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Supplier $record): bool => SupplierResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Supplier $record): bool => SupplierResource::canDelete($record) && $record->purchases()->doesntExist())
                    ->before(function (DeleteAction $action, Supplier $record): void {
                        if ($record->purchases()->exists()) {
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => SupplierResource::canDeleteAny())
                        ->action(function (DeleteBulkAction $action, Collection $records): void {
                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if ($record->purchases()->exists()) {
                                    $skipped++;
                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Sebagian supplier dilewati')
                                    ->body("{$skipped} supplier tidak dapat dihapus karena sudah memiliki data belanja.")
                                    ->send();
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->success()
                                    ->title("{$deleted} supplier berhasil dihapus")
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
