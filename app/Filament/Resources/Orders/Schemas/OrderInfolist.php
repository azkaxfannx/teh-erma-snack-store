<?php

namespace App\Filament\Resources\Orders\Schemas;

use App\Enums\Fulfillment;
use App\Enums\OrderStatus;
use App\Models\Order;
use App\Models\Payment;
use App\Support\Money;
use App\Support\Phone;
use App\Support\Settings;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class OrderInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Ringkasan')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('code')
                                ->label('Kode pesanan')
                                ->copyable(),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge(),
                            TextEntry::make('channel')
                                ->label('Saluran')
                                ->badge(),
                            TextEntry::make('fulfillment')
                                ->label('Cara terima')
                                ->badge(),
                            TextEntry::make('created_at')
                                ->label('Dibuat pada')
                                ->dateTime('d M Y H:i'),
                            TextEntry::make('payment_due_at')
                                ->label('Batas bayar')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record !== null && in_array($record->status, [OrderStatus::PendingPayment, OrderStatus::Draft], true)),
                            TextEntry::make('paid_at')
                                ->label('Dibayar pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record?->paid_at !== null),
                            TextEntry::make('processed_at')
                                ->label('Dikemas pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record?->processed_at !== null),
                            TextEntry::make('shipped_at')
                                ->label('Dikirim pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record?->shipped_at !== null),
                            TextEntry::make('completed_at')
                                ->label('Selesai pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record?->completed_at !== null),
                            TextEntry::make('cancelled_at')
                                ->label('Dibatalkan pada')
                                ->dateTime('d M Y H:i')
                                ->visible(fn (?Order $record): bool => $record?->cancelled_at !== null),
                            TextEntry::make('cancel_reason')
                                ->label('Alasan pembatalan')
                                ->visible(fn (?Order $record): bool => filled($record?->cancel_reason)),
                            TextEntry::make('creator.name')
                                ->label('Dibuat oleh')
                                ->placeholder('-'),
                        ]),
                    ]),

                Section::make('Pelanggan')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('customer_name')
                                ->label('Nama pelanggan'),
                            TextEntry::make('customer_phone')
                                ->label('Nomor HP')
                                ->formatStateUsing(fn ($state) => Phone::display($state))
                                ->url(fn (Order $record): string => Phone::waLink(
                                    $record->customer_phone,
                                    'Halo '.$record->customer_name.', ini dari '.Settings::storeName().' soal pesanan '.$record->code.'.'
                                ))
                                ->openUrlInNewTab(),
                            TextEntry::make('customer_email')
                                ->label('Email')
                                ->placeholder('-'),
                        ]),
                    ]),

                Section::make('Pengiriman')
                    ->visible(fn (?Order $record): bool => $record?->fulfillment === Fulfillment::Delivery)
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('recipient_name')
                                ->label('Penerima')
                                ->placeholder('-'),
                            TextEntry::make('recipient_phone')
                                ->label('Nomor HP penerima')
                                ->formatStateUsing(fn ($state) => Phone::display($state))
                                ->placeholder('-'),
                            TextEntry::make('courier')
                                ->label('Kurir dan layanan')
                                ->state(fn (Order $record): string => trim(($record->courier_name ?? '').' '.($record->courier_service ?? '')) ?: '-'),
                            TextEntry::make('full_address')
                                ->label('Alamat lengkap')
                                ->state(fn (Order $record): string => $record->fullAddress() ?: '-')
                                ->columnSpanFull(),
                            TextEntry::make('total_weight_gram')
                                ->label('Berat total')
                                ->state(fn (Order $record): string => ($record->total_weight_gram ?? 0).' gram'),
                            TextEntry::make('tracking_number')
                                ->label('Nomor resi')
                                ->copyable()
                                ->placeholder('-'),
                        ]),
                    ]),

                Section::make('Barang')
                    ->schema([
                        RepeatableEntry::make('items')
                            ->label('Daftar barang')
                            ->schema([
                                TextEntry::make('name')
                                    ->label('Produk'),
                                TextEntry::make('qty')
                                    ->label('Jumlah'),
                                TextEntry::make('price')
                                    ->label('Harga per pcs')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                                TextEntry::make('line_total')
                                    ->label('Subtotal')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            ])
                            ->columns(4),
                    ]),

                Section::make('Biaya')
                    ->schema([
                        Grid::make(4)->schema([
                            TextEntry::make('subtotal')
                                ->label('Subtotal')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('discount')
                                ->label('Diskon')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('shipping_cost')
                                ->label('Ongkir')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('total')
                                ->label('Total')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        ]),
                    ]),

                Section::make('Pembayaran')
                    ->schema([
                        RepeatableEntry::make('payments')
                            ->label('Daftar pembayaran')
                            ->placeholder('Belum ada data pembayaran.')
                            ->schema([
                                TextEntry::make('method')
                                    ->label('Metode')
                                    ->badge(),
                                TextEntry::make('status')
                                    ->label('Status')
                                    ->badge(),
                                TextEntry::make('amount')
                                    ->label('Nominal')
                                    ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                                TextEntry::make('channel')
                                    ->label('Kanal')
                                    ->state(fn (Payment $record): string => $record->channelLabel()),
                                TextEntry::make('reference')
                                    ->label('Referensi')
                                    ->copyable()
                                    ->placeholder('-'),
                                TextEntry::make('va_number')
                                    ->label('Nomor VA')
                                    ->copyable()
                                    ->placeholder('-'),
                                TextEntry::make('paid_at')
                                    ->label('Dibayar')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),
                                TextEntry::make('expires_at')
                                    ->label('Kedaluwarsa')
                                    ->dateTime('d M Y H:i')
                                    ->placeholder('-'),
                                TextEntry::make('proof_path')
                                    ->label('Bukti bayar')
                                    ->formatStateUsing(fn ($state) => $state ? 'Lihat bukti' : '-')
                                    ->url(fn (Payment $record): ?string => $record->proof_path ? asset('storage/'.$record->proof_path) : null)
                                    ->openUrlInNewTab()
                                    ->visible(fn (Payment $record): bool => (bool) $record->proof_path),
                            ])
                            ->columns(4),
                    ]),

                Section::make('Catatan')
                    ->schema([
                        Grid::make(2)->schema([
                            TextEntry::make('notes')
                                ->label('Catatan pembeli')
                                ->placeholder('-'),
                            TextEntry::make('admin_notes')
                                ->label('Catatan admin (internal)')
                                ->placeholder('-'),
                        ]),
                    ]),
            ]);
    }
}
