<?php

namespace App\Filament\Resources\Materials\Tables;

use App\Enums\MaterialMovementType;
use App\Enums\MaterialType;
use App\Filament\Resources\Materials\MaterialResource;
use App\Models\Material;
use App\Services\MaterialService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\DeleteAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class MaterialsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama bahan')
                    ->searchable()
                    ->sortable(),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('stock')
                    ->label('Stok')
                    ->state(fn (Material $record): float => (float) $record->stock)
                    ->formatStateUsing(fn ($state, Material $record): string =>
                        (fmod((float) $state, 1.0) === 0.0 ? number_format((float) $state, 0, ',', '.') : number_format((float) $state, 2, ',', '.')) . ' ' . $record->unit
                    )
                    ->description(function (Material $record): ?string {
                        if ((float) $record->stock < 0) {
                            return 'Minus';
                        }
                        if ($record->isLow()) {
                            return 'Menipis';
                        }
                        return null;
                    })
                    ->color(function (Material $record): ?string {
                        if ((float) $record->stock < 0) {
                            return 'danger';
                        }
                        if ($record->isLow()) {
                            return 'warning';
                        }
                        return null;
                    })
                    ->sortable(),
                TextColumn::make('avg_cost')
                    ->label('Harga rata-rata')
                    ->formatStateUsing(fn ($state, Material $record): string =>
                        'Rp' . number_format((float) $state, 2, ',', '.') . ' / ' . $record->unit
                    )
                    ->sortable(),
                TextColumn::make('stock_value')
                    ->label('Nilai stok')
                    ->state(fn (Material $record): int => $record->stock_value)
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->sortable(),
                IconColumn::make('is_active')
                    ->label('Aktif')
                    ->boolean()
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(MaterialType::class),
                Filter::make('is_low')
                    ->label('Stok menipis')
                    ->query(fn (Builder $query): Builder => $query->whereColumn('stock', '<=', 'min_stock')),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Material $record): bool => MaterialResource::canEdit($record)),
                Action::make('receive')
                    ->label('Stok masuk')
                    ->icon(Heroicon::OutlinedArrowDownTray)
                    ->color('success')
                    ->visible(fn (): bool => MaterialResource::canCreate())
                    ->schema([
                        TextInput::make('qty')
                            ->label('Jumlah masuk')
                            ->helperText(fn (Material $record): string => "Dalam satuan pakai: {$record->unit}")
                            ->numeric()
                            ->minValue(0.001)
                            ->required(),
                        TextInput::make('unit_cost')
                            ->label('Harga per satuan pakai')
                            ->numeric()
                            ->prefix('Rp')
                            ->minValue(0)
                            ->required(),
                        TextInput::make('note')
                            ->label('Catatan')
                            ->default('Stok masuk manual'),
                    ])
                    ->action(function (array $data, Material $record): void {
                        app(MaterialService::class)->receive(
                            $record,
                            (float) $data['qty'],
                            (float) $data['unit_cost'],
                            MaterialMovementType::Adjust,
                            null,
                            $data['note'] ?? 'Stok masuk manual',
                        );

                        Notification::make()
                            ->success()
                            ->title('Stok masuk berhasil dicatat')
                            ->send();
                    }),
                Action::make('adjust')
                    ->label('Sesuaikan')
                    ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
                    ->color('warning')
                    ->visible(fn (): bool => MaterialResource::canCreate())
                    ->schema([
                        TextInput::make('counted')
                            ->label('Jumlah hitung fisik sekarang')
                            ->helperText(fn (Material $record): string => "Dalam satuan pakai: {$record->unit}")
                            ->numeric()
                            ->required(),
                        TextInput::make('note')
                            ->label('Catatan')
                            ->required(),
                    ])
                    ->action(function (array $data, Material $record): void {
                        $movement = app(MaterialService::class)->adjust(
                            $record,
                            (float) $data['counted'],
                            $data['note'],
                        );

                        if ($movement) {
                            Notification::make()
                                ->success()
                                ->title('Penyesuaian stok berhasil disimpan')
                                ->send();
                        } else {
                            Notification::make()
                                ->info()
                                ->title('Stok sudah sesuai, tidak ada perubahan')
                                ->send();
                        }
                    }),
                DeleteAction::make()
                    ->visible(fn (Material $record): bool => MaterialResource::canDelete($record)),
            ]);
    }
}
