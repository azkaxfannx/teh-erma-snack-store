<?php

namespace App\Filament\Resources\Orders\Tables;

use App\Enums\Fulfillment;
use App\Enums\OrderChannel;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Support\Money;
use App\Support\Phone;
use App\Support\ShippingSchedule;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class OrdersTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('code')
                    ->label('Kode')
                    ->searchable()
                    ->copyable()
                    ->sortable(),

                TextColumn::make('created_at')
                    ->label('Tanggal')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('customer_name')
                    ->label('Pelanggan')
                    ->description(fn (Order $record): ?string => Phone::display($record->customer_phone))
                    ->searchable(query: function (Builder $query, string $search): Builder {
                        $normalized = Phone::normalize($search) ?? $search;

                        return $query->where(function (Builder $q) use ($search, $normalized): void {
                            $q->where('customer_name', 'like', "%{$search}%")
                                ->orWhere('customer_phone', 'like', "%{$search}%")
                                ->orWhere('customer_phone', 'like', "%{$normalized}%");
                        });
                    }),

                TextColumn::make('channel')
                    ->label('Saluran')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                // jadwal kirim (owner 22 Okt 2026): lunas sebelum jam cut-off dikirim hari itu juga
                TextColumn::make('jadwal_kirim')
                    ->label('Kirim')
                    ->state(fn (Order $record): ?string => self::jadwalKirim($record))
                    ->badge()
                    ->color(fn (?string $state): string => match ($state) {
                        'Terlambat' => 'danger',
                        'Hari ini' => 'warning',
                        default => 'gray',
                    })
                    ->placeholder('-'),

                TextColumn::make('latestPayment.status')
                    ->label('Pembayaran')
                    ->badge()
                    ->placeholder('-'),

                TextColumn::make('total')
                    ->label('Total')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->sortable(),

                TextColumn::make('tracking_number')
                    ->label('Resi')
                    ->description(fn (Order $record): ?string => $record->courier_name ? trim($record->courier_name.' '.($record->courier_service ?? '')) : null)
                    ->placeholder('-')
                    ->toggleable(isToggledHiddenByDefault: true),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(OrderStatus::class)
                    ->multiple(),

                SelectFilter::make('channel')
                    ->label('Saluran')
                    ->options(OrderChannel::class),

                SelectFilter::make('fulfillment')
                    ->label('Fulfillment')
                    ->options(Fulfillment::class),

                Filter::make('created_at')
                    ->label('Rentang tanggal')
                    ->form([
                        DatePicker::make('from')->label('Dari'),
                        DatePicker::make('until')->label('Sampai'),
                    ])
                    ->query(function (Builder $query, array $data): Builder {
                        return $query
                            ->when($data['from'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '>=', $date))
                            ->when($data['until'] ?? null, fn (Builder $q, $date) => $q->whereDate('created_at', '<=', $date));
                    }),
            ])
            ->recordActions([
                ViewAction::make(),
            ]);
    }

    /** "Hari ini", "Besok", nama hari, atau "Terlambat" untuk pesanan lunas yang dikirim kurir dan belum diserahkan. */
    public static function jadwalKirim(Order $order): ?string
    {
        if (! in_array($order->status, [OrderStatus::Paid, OrderStatus::Processing], true)
            || $order->fulfillment === Fulfillment::Pickup || ! $order->paid_at) {
            return null;
        }

        return match ($frasa = ShippingSchedule::dispatchPhrase($order->paid_at)) {
            null => 'Terlambat',
            'hari ini' => 'Hari ini',
            'besok' => 'Besok',
            default => $frasa,
        };
    }
}
