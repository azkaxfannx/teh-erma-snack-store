<?php

namespace App\Filament\Resources\Payments\Schemas;

use App\Filament\Resources\Orders\OrderResource;
use App\Models\Payment;
use App\Models\User;
use App\Support\Money;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class PaymentInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Detail Pembayaran')
                    ->schema([
                        Grid::make(3)->schema([
                            TextEntry::make('order.code')
                                ->label('Kode pesanan')
                                ->url(fn (Payment $record): ?string => $record->order_id ? OrderResource::getUrl('view', ['record' => $record->order_id]) : null)
                                ->openUrlInNewTab(),
                            TextEntry::make('method')
                                ->label('Metode')
                                ->badge(),
                            TextEntry::make('status')
                                ->label('Status')
                                ->badge(),
                            TextEntry::make('amount')
                                ->label('Nominal')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                            TextEntry::make('fee')
                                ->label('Biaya admin')
                                ->formatStateUsing(fn ($state) => Money::rupiah($state ?? 0)),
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
                            TextEntry::make('created_at')
                                ->label('Dibuat pada')
                                ->dateTime('d M Y H:i'),
                            TextEntry::make('expires_at')
                                ->label('Batas bayar / Kedaluwarsa')
                                ->dateTime('d M Y H:i')
                                ->placeholder('-'),
                            TextEntry::make('paid_at')
                                ->label('Dibayar pada')
                                ->dateTime('d M Y H:i')
                                ->placeholder('-'),
                            TextEntry::make('proof_path')
                                ->label('Bukti bayar')
                                ->formatStateUsing(fn ($state) => $state ? 'Lihat bukti' : '-')
                                ->url(fn (Payment $record): ?string => $record->proof_path ? asset('storage/'.$record->proof_path) : null)
                                ->openUrlInNewTab()
                                ->visible(fn (Payment $record): bool => (bool) $record->proof_path),
                            TextEntry::make('cash_received')
                                ->label('Uang tunai diterima')
                                ->formatStateUsing(fn ($state) => $state !== null ? Money::rupiah($state) : '-')
                                ->placeholder('-'),
                            TextEntry::make('change_amount')
                                ->label('Uang kembalian')
                                ->formatStateUsing(fn ($state) => $state !== null ? Money::rupiah($state) : '-')
                                ->placeholder('-'),
                            TextEntry::make('created_by')
                                ->label('Dibuat oleh')
                                ->state(fn (Payment $record): string => $record->created_by ? (User::find($record->created_by)?->name ?? '-') : '-')
                                ->placeholder('-'),
                            TextEntry::make('notes')
                                ->label('Catatan')
                                ->placeholder('-')
                                ->columnSpanFull(),
                        ]),
                    ]),

                Section::make('Data Mentah Midtrans (Raw)')
                    ->collapsed()
                    ->schema([
                        TextEntry::make('raw')
                            ->label('Isi respons mentah')
                            ->formatStateUsing(fn ($state) => filled($state) ? json_encode($state, JSON_PRETTY_PRINT | JSON_UNESCAPED_SLASHES) : 'Tidak ada data mentah.')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
