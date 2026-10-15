<?php

namespace App\Filament\Resources\ResellerApplications\Schemas;

use App\Filament\Resources\Customers\CustomerResource;
use App\Models\ResellerApplication;
use App\Support\Phone;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Schema;

class ResellerApplicationInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextEntry::make('created_at')
                    ->label('Tanggal pendaftaran')
                    ->dateTime('d M Y H:i'),
                TextEntry::make('status')
                    ->label('Status')
                    ->badge(),
                TextEntry::make('name')
                    ->label('Nama'),
                TextEntry::make('phone')
                    ->label('Nomor HP')
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state)),
                TextEntry::make('email')
                    ->label('Email')
                    ->placeholder('-'),
                TextEntry::make('city')
                    ->label('Kota'),
                TextEntry::make('business_type')
                    ->label('Jenis usaha')
                    ->placeholder('-'),
                TextEntry::make('sales_channel')
                    ->label('Saluran penjualan')
                    ->placeholder('-'),
                TextEntry::make('message')
                    ->label('Pesan')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('customer.name')
                    ->label('Pelanggan tertaut')
                    ->placeholder('-')
                    ->url(fn (ResellerApplication $record): ?string => $record->customer_id ? CustomerResource::getUrl('view', ['record' => $record->customer_id]) : null),
                TextEntry::make('handler.name')
                    ->label('Diproses oleh')
                    ->placeholder('-'),
                TextEntry::make('admin_notes')
                    ->label('Catatan admin')
                    ->placeholder('-')
                    ->columnSpanFull(),
                TextEntry::make('ip')
                    ->label('Alamat IP')
                    ->placeholder('-'),
            ]);
    }
}
