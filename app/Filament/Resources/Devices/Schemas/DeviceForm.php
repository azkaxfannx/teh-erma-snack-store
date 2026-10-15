<?php

namespace App\Filament\Resources\Devices\Schemas;

use App\Enums\DeviceType;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class DeviceForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama perangkat')
                    ->placeholder('Contoh: HP kasir depan')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis perangkat')
                    ->options(DeviceType::class)
                    ->default(DeviceType::Soundbox)
                    ->required(),
                Toggle::make('announce_web')
                    ->label('Bunyikan pesanan online dibayar')
                    ->default(true),
                Toggle::make('announce_qris')
                    ->label('Bunyikan QRIS kasir')
                    ->default(true),
                Toggle::make('announce_cash')
                    ->label('Bunyikan bayar tunai')
                    ->default(false),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
