<?php

namespace App\Filament\Resources\Payments\Tables;

use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentService;
use App\Support\Money;
use Filament\Actions\Action;
use Filament\Actions\ViewAction;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class PaymentsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->defaultSort('created_at', 'desc')
            ->columns([
                TextColumn::make('created_at')
                    ->label('Dibuat')
                    ->dateTime('d M Y H:i')
                    ->sortable(),

                TextColumn::make('order.code')
                    ->label('Pesanan')
                    ->url(fn (Payment $record): ?string => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null)
                    ->searchable()
                    ->sortable(),

                TextColumn::make('method')
                    ->label('Metode')
                    ->badge(),

                TextColumn::make('status')
                    ->label('Status')
                    ->badge(),

                TextColumn::make('amount')
                    ->label('Nominal')
                    ->formatStateUsing(fn ($state) => Money::rupiah($state))
                    ->sortable(),

                TextColumn::make('channel')
                    ->label('Kanal')
                    ->state(fn (Payment $record): string => $record->channelLabel()),

                TextColumn::make('reference')
                    ->label('Referensi')
                    ->copyable()
                    ->placeholder('-'),

                TextColumn::make('paid_at')
                    ->label('Dibayar')
                    ->dateTime('d M Y H:i')
                    ->placeholder('-'),
            ])
            ->filters([
                SelectFilter::make('status')
                    ->label('Status')
                    ->options(PaymentStatus::class),

                SelectFilter::make('method')
                    ->label('Metode')
                    ->options(PaymentMethod::class),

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

                Action::make('syncMidtrans')
                    ->label('Cek status Midtrans')
                    ->visible(fn (Payment $record): bool => $record->method->isMidtrans() && $record->status === PaymentStatus::Pending)
                    ->action(function (Payment $record): void {
                        try {
                            $result = app(PaymentService::class)->syncFromMidtrans($record);
                            match ($result) {
                                'paid', 'already_paid' => Notification::make()->success()->title('Sudah dibayar. Pesanan dilunasi.')->send(),
                                'pending' => Notification::make()->info()->title('Masih menunggu pembayaran.')->send(),
                                'expired', 'cancelled', 'failed' => Notification::make()->danger()->title("Transaksi {$result}, pesanan dibatalkan otomatis.")->send(),
                                null => Notification::make()->warning()->title('Transaksi belum tercatat di Midtrans.')->send(),
                                default => Notification::make()->info()->title("Status Midtrans: {$result}")->send(),
                            };
                        } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),

                Action::make('markRefunded')
                    ->label('Tandai dana dikembalikan')
                    ->visible(fn (Payment $record): bool => $record->status === PaymentStatus::Paid
                        && in_array($record->order?->status, [OrderStatus::Cancelled, OrderStatus::Returned], true))
                    ->schema([
                        Textarea::make('note')
                            ->label('Catatan pengembalian dana'),
                    ])
                    ->action(function (array $data, Payment $record): void {
                        try {
                            app(OrderService::class)->markRefunded($record, $data['note'] ?? null);
                            Notification::make()->success()->title('Dana berhasil ditandai telah dikembalikan.')->send();
                        } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                            Notification::make()->danger()->title($e->getMessage())->send();
                        }
                    }),
            ]);
    }
}
