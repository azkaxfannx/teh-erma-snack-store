<?php

namespace App\Filament\Resources\Payments\Pages;

use App\Enums\OrderStatus;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Payments\PaymentResource;
use App\Models\Payment;
use App\Services\OrderService;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\Textarea;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewPayment extends ViewRecord
{
    protected static string $resource = PaymentResource::class;

    protected function getHeaderActions(): array
    {
        return [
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
        ];
    }
}
