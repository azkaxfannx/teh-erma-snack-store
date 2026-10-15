<?php

namespace App\Filament\Resources\Suppliers\Schemas;

use App\Enums\SupplierType;
use App\Support\Phone;
use Closure;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Schema;

class SupplierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis')
                    ->options(SupplierType::class)
                    ->default(SupplierType::Distributor)
                    ->required(),
                TextInput::make('phone')
                    ->label('Nomor HP')
                    ->nullable()
                    ->maxLength(30)
                    ->rules([
                        fn (): Closure => function (string $attribute, $value, Closure $fail): void {
                            if ($value !== null && $value !== '' && Phone::normalize($value) === null) {
                                $fail('Nomor HP tidak valid. Contoh: 0812-3456-7890.');
                            }
                        },
                    ])
                    ->dehydrateStateUsing(fn (?string $state): ?string => Phone::normalize($state))
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state)),
                Textarea::make('address')
                    ->label('Alamat')
                    ->maxLength(500)
                    ->columnSpanFull(),
                FileUpload::make('repack_approval_file')
                    ->label('Surat persetujuan kemas ulang')
                    ->disk('public')
                    ->directory('supplier')
                    ->acceptedFileTypes(['application/pdf', 'image/*'])
                    ->maxSize(4096)
                    ->helperText('Wajib untuk barang yang dibeli langsung dari produsen lalu dikemas ulang (PerBPOM 4/2024 Pasal 6).'),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->columnSpanFull(),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
