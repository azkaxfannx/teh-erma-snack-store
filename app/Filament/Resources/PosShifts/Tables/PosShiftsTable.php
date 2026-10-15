<?php

namespace App\Filament\Resources\PosShifts\Tables;

use App\Exceptions\CheckoutException;
use App\Models\PosShift;
use App\Services\PosService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Notifications\Notification;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PosShiftsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('opened_at', 'desc')
            ->columns([
                TextColumn::make('opened_at')
                    ->label('Dibuka')
                    ->dateTime('d M Y H:i')
                    ->sortable(),
                TextColumn::make('user.name')
                    ->label('Kasir')
                    ->searchable(),
                TextColumn::make('warehouse.name')
                    ->label('Lokasi'),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(fn (PosShift $record): string => $record->isOpen() ? 'Buka' : 'Tutup')
                    ->color(fn (PosShift $record): string => $record->isOpen() ? 'warning' : 'gray'),
                TextColumn::make('opening_cash')
                    ->label('Modal awal')
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('cash_sales')
                    ->label('Penjualan tunai')
                    ->state(fn (PosShift $record): int => $record->cashSales())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('qris_sales')
                    ->label('Penjualan QRIS')
                    ->state(fn (PosShift $record): int => $record->qrisSales())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('expected_cash')
                    ->label('Kas seharusnya')
                    ->state(fn (PosShift $record): int => $record->closed_at ? (int) $record->expected_cash : $record->expectedCash())
                    ->formatStateUsing(fn ($state): string => Money::rupiah($state)),
                TextColumn::make('counted_cash')
                    ->label('Kas dihitung')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state): string => $state !== null ? Money::rupiah($state) : '-'),
                TextColumn::make('difference')
                    ->label('Selisih')
                    ->placeholder('-')
                    ->formatStateUsing(fn ($state): string => $state !== null ? Money::rupiah($state) : '-')
                    ->color(fn ($state): ?string => $state === null ? null : ($state == 0 ? 'success' : 'danger')),
                TextColumn::make('closed_at')
                    ->label('Ditutup')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('user_id')
                    ->label('Kasir')
                    ->relationship('user', 'name'),
                SelectFilter::make('status')
                    ->label('Status')
                    ->options([
                        'open' => 'Buka',
                        'closed' => 'Tutup',
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return match ($data['value'] ?? null) {
                            'open' => $query->whereNull('closed_at'),
                            'closed' => $query->whereNotNull('closed_at'),
                            default => $query,
                        };
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
                static::getCloseShiftAction(),
            ]);
    }

    public static function getCloseShiftAction(): Action
    {
        return Action::make('closeShift')
            ->label('Tutup shift')
            ->icon(Heroicon::OutlinedLockClosed)
            ->color('danger')
            ->visible(fn (PosShift $record): bool => $record->isOpen())
            ->schema([
                TextInput::make('counted_cash')
                    ->label('Kas dihitung')
                    ->prefix('Rp')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required(),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->nullable(),
            ])
            ->action(function (array $data, PosShift $record): void {
                try {
                    app(PosService::class)->closeShift(
                        $record,
                        (int) $data['counted_cash'],
                        $data['notes'] ?? null,
                    );

                    Notification::make()
                        ->success()
                        ->title('Shift kasir berhasil ditutup')
                        ->send();
                } catch (CheckoutException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal menutup shift')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }
}
