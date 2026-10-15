<?php

namespace App\Filament\Resources\Customers\Tables;

use App\Enums\CustomerType;
use App\Enums\OrderStatus;
use App\Filament\Resources\Customers\CustomerResource;
use App\Models\Customer;
use App\Support\Money;
use App\Support\Phone;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Actions\ViewAction;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;
use Illuminate\Database\Eloquent\Collection;

class CustomersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable()
                    ->description(fn (Customer $record): ?string => $record->city),
                TextColumn::make('phone')
                    ->label('Nomor HP')
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state))
                    ->url(fn (Customer $record): ?string => $record->phone ? Phone::waLink($record->phone) : null)
                    ->openUrlInNewTab()
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $digits = preg_replace('/\D+/', '', $search);
                        if (str_starts_with($digits, '08')) {
                            $digits = '62'.substr($digits, 1);
                        }

                        return $query->where('phone', 'like', "%{$digits}%");
                    }),
                TextColumn::make('type')
                    ->label('Jenis')
                    ->badge(),
                TextColumn::make('orders_count')
                    ->counts('orders')
                    ->label('Pesanan')
                    ->default(0),
                TextColumn::make('orders_sum_total')
                    ->sum([
                        'orders' => fn (Builder $query): Builder => $query->whereIn('status', [
                            OrderStatus::Paid,
                            OrderStatus::Processing,
                            OrderStatus::Shipped,
                            OrderStatus::Completed,
                        ]),
                    ], 'total')
                    ->label('Total belanja')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state ?? 0))
                    ->default(0),
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->date('d M Y')
                    ->sortable(),
            ])
            ->filters([
                SelectFilter::make('type')
                    ->label('Jenis')
                    ->options(CustomerType::class),
            ])
            ->recordActions([
                ViewAction::make(),
                EditAction::make()
                    ->visible(fn (Customer $record): bool => CustomerResource::canEdit($record)),
                DeleteAction::make()
                    ->visible(fn (Customer $record): bool => CustomerResource::canDelete($record) && CustomerResource::canDeleteRecord($record))
                    ->before(function (DeleteAction $action, Customer $record): void {
                        if (! CustomerResource::canDeleteRecord($record)) {
                            $action->cancel();
                        }
                    }),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make()
                        ->visible(fn (): bool => CustomerResource::canDeleteAny())
                        ->action(function (DeleteBulkAction $action, Collection $records): void {
                            $deleted = 0;
                            $skipped = 0;

                            foreach ($records as $record) {
                                if (! CustomerResource::canDeleteRecord($record)) {
                                    $skipped++;
                                    continue;
                                }

                                $record->delete();
                                $deleted++;
                            }

                            if ($skipped > 0) {
                                Notification::make()
                                    ->warning()
                                    ->title('Sebagian pelanggan dilewati')
                                    ->body("{$skipped} pelanggan tidak bisa dihapus karena sudah memiliki pesanan atau titip jual.")
                                    ->send();
                            }

                            if ($deleted > 0) {
                                Notification::make()
                                    ->success()
                                    ->title("{$deleted} pelanggan berhasil dihapus")
                                    ->send();
                            }
                        }),
                ]),
            ]);
    }
}
