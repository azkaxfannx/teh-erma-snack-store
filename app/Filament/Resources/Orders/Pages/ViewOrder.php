<?php

namespace App\Filament\Resources\Orders\Pages;

use App\Enums\Fulfillment;
use App\Enums\OrderStatus;
use App\Enums\PaymentMethod;
use App\Enums\PaymentStatus;
use App\Exceptions\CheckoutException;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\Orders\OrderResource;
use App\Models\ActivityLog;
use App\Models\Order;
use App\Services\OrderService;
use App\Services\PaymentService;
use Filament\Actions\Action;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ViewRecord;

class ViewOrder extends ViewRecord
{
    protected static string $resource = OrderResource::class;

    protected function getHeaderActions(): array
    {
        // service mengubah pesanan lewat instance baru (lockForUpdate), jadi record halaman di-refresh sesudah tiap
        // action; tanpa ini status dan tombol di layar masih yang lama sampai halaman dimuat ulang
        return array_map(fn (Action $action): Action => $action->after(fn (Order $record) => $record->refresh()), [
            Action::make('confirmPayment')
                ->label('Konfirmasi bayar')
                ->visible(fn (Order $record): bool => OrderResource::canCreate() && in_array($record->status, [OrderStatus::PendingPayment, OrderStatus::Draft], true))
                ->modalDescription('Pakai ini hanya untuk pembayaran di luar Midtrans. Pembayaran Midtrans terkonfirmasi otomatis.')
                ->schema([
                    Select::make('method')
                        ->label('Metode pembayaran')
                        ->options([
                            PaymentMethod::BankTransfer->value => 'Transfer bank',
                            PaymentMethod::Cash->value => 'Tunai',
                            PaymentMethod::Cod->value => 'COD',
                        ])
                        ->required(),
                    FileUpload::make('proof')
                        ->label('Bukti bayar')
                        ->disk('public')
                        ->directory('bukti-bayar')
                        ->acceptedFileTypes(['image/*', 'application/pdf'])
                        ->maxSize(4096),
                    TextInput::make('note')
                        ->label('Catatan'),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        app(OrderService::class)->confirmManualPayment(
                            $record,
                            PaymentMethod::from($data['method']),
                            $data['proof'] ?? null,
                            $data['note'] ?? null,
                            auth()->id()
                        );
                        Notification::make()->success()->title('Pembayaran berhasil dikonfirmasi.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('syncMidtrans')
                ->label('Cek status Midtrans')
                ->visible(fn (Order $record): bool => OrderResource::canCreate()
                    && $record->latestPayment !== null
                    && $record->latestPayment->method->isMidtrans()
                    && $record->latestPayment->status === PaymentStatus::Pending)
                ->action(function (Order $record): void {
                    try {
                        $result = app(PaymentService::class)->syncFromMidtrans($record->latestPayment);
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

            Action::make('markProcessing')
                ->label('Kemas')
                ->visible(fn (Order $record): bool => OrderResource::canFulfil() && $record->status->canTransitionTo(OrderStatus::Processing))
                ->action(function (Order $record): void {
                    try {
                        app(OrderService::class)->markProcessing($record);
                        Notification::make()->success()->title('Pesanan ditandai sedang dikemas.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markShipped')
                ->label('Kirim')
                ->visible(fn (Order $record): bool => OrderResource::canFulfil() && $record->fulfillment === Fulfillment::Delivery && $record->status->canTransitionTo(OrderStatus::Shipped))
                ->schema([
                    TextInput::make('tracking_number')
                        ->label('Nomor resi')
                        ->required()
                        ->maxLength(60),
                    TextInput::make('courier_name')
                        ->label('Kurir')
                        ->default(fn (Order $record) => $record->courier_name),
                    TextInput::make('courier_service')
                        ->label('Layanan')
                        ->default(fn (Order $record) => $record->courier_service),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        app(OrderService::class)->markShipped($record, $data['tracking_number'], $data['courier_name'] ?? null, $data['courier_service'] ?? null);
                        Notification::make()->success()->title('Pesanan ditandai sudah dikirim.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markPickedUp')
                ->label('Sudah diambil')
                ->visible(fn (Order $record): bool => OrderResource::canFulfil() && $record->fulfillment === Fulfillment::Pickup && $record->isPaid() && $record->status->canTransitionTo(OrderStatus::Completed))
                ->requiresConfirmation()
                ->action(function (Order $record): void {
                    try {
                        app(OrderService::class)->markCompleted($record);
                        Notification::make()->success()->title('Pesanan selesai diambil.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markCompleted')
                ->label('Selesai')
                ->visible(fn (Order $record): bool => OrderResource::canFulfil() && $record->fulfillment === Fulfillment::Delivery && $record->status === OrderStatus::Shipped)
                ->requiresConfirmation()
                ->modalDescription('Tandai selesai kalau paket sudah diterima pembeli.')
                ->action(function (Order $record): void {
                    try {
                        app(OrderService::class)->markCompleted($record);
                        Notification::make()->success()->title('Pesanan ditandai selesai.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('cancel')
                ->label('Batalkan')
                ->color('danger')
                ->visible(fn (Order $record): bool => OrderResource::canCreate() && $record->status->canTransitionTo(OrderStatus::Cancelled))
                ->requiresConfirmation()
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan pembatalan')
                        ->required()
                        ->maxLength(300),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        $wasPaidLike = $record->status->isPaidLike();
                        app(OrderService::class)->cancel($record, $data['reason']);

                        if ($wasPaidLike) {
                            Notification::make()
                                ->warning()
                                ->title('Pesanan dibatalkan sesudah dibayar. Kembalikan dana ke pembeli, lalu tekan Tandai dana dikembalikan.')
                                ->persistent()
                                ->send();
                        } else {
                            Notification::make()
                                ->success()
                                ->title('Pesanan dibatalkan. Stok reservasi dilepas.')
                                ->send();
                        }
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markReturned')
                ->label('Retur')
                ->visible(fn (Order $record): bool => OrderResource::canCreate() && $record->status->canTransitionTo(OrderStatus::Returned))
                ->schema([
                    Textarea::make('reason')
                        ->label('Alasan retur')
                        ->required(),
                    Toggle::make('restock')
                        ->label('Barang kembali layak jual, masukkan ke stok lagi')
                        ->default(false),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        app(OrderService::class)->markReturned($record, $data['reason'], (bool) ($data['restock'] ?? false));
                        Notification::make()->success()->title('Pesanan ditandai retur.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('markRefunded')
                ->label('Tandai dana dikembalikan')
                ->visible(fn (Order $record): bool => OrderResource::canCreate()
                    && in_array($record->status, [OrderStatus::Cancelled, OrderStatus::Returned], true)
                    && $record->paidPayment() !== null
                    && $record->paidPayment()->status === PaymentStatus::Paid)
                ->schema([
                    Textarea::make('note')
                        ->label('Catatan pengembalian dana'),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        app(OrderService::class)->markRefunded($record->paidPayment(), $data['note'] ?? null);
                        Notification::make()->success()->title('Dana berhasil ditandai telah dikembalikan.')->send();
                    } catch (CheckoutException|InsufficientStockException|\InvalidArgumentException $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('adminNotes')
                ->label('Catatan admin')
                ->visible(fn (): bool => OrderResource::canCreate())
                ->schema([
                    Textarea::make('admin_notes')
                        ->label('Catatan admin (internal)')
                        ->default(fn (Order $record): ?string => $record->admin_notes),
                ])
                ->action(function (array $data, Order $record): void {
                    try {
                        $record->forceFill(['admin_notes' => $data['admin_notes'] ?? null])->save();
                        ActivityLog::record('order.note', $record, 'Catatan admin diubah');
                        Notification::make()->success()->title('Catatan admin berhasil disimpan.')->send();
                    } catch (\Exception $e) {
                        Notification::make()->danger()->title($e->getMessage())->send();
                    }
                }),

            Action::make('printLabel')
                ->label('Cetak label')
                ->visible(fn (Order $record): bool => OrderResource::canFulfil()
                    && $record->fulfillment === Fulfillment::Delivery
                    && in_array($record->status, [OrderStatus::Paid, OrderStatus::Processing, OrderStatus::Shipped], true))
                ->url(fn (Order $record): string => route('filament.admin.orders.label', ['order' => $record]))
                ->openUrlInNewTab(),

            Action::make('customerStatus')
                ->label('Halaman pembeli')
                ->visible(fn (Order $record): bool => OrderResource::canView($record))
                ->url(fn (Order $record): string => $record->statusUrl())
                ->openUrlInNewTab()
                ->color('gray'),
        ]);
    }
}
