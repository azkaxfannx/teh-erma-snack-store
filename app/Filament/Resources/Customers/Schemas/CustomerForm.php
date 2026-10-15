<?php

namespace App\Filament\Resources\Customers\Schemas;

use App\Enums\CustomerType;
use App\Models\Customer;
use App\Support\Phone;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Schema;
use Illuminate\Database\Eloquent\Model;

class CustomerForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('name')
                    ->label('Nama')
                    ->required()
                    ->maxLength(255),
                TextInput::make('phone')
                    ->label('Nomor HP')
                    ->nullable()
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state))
                    ->dehydrateStateUsing(fn (?string $state): ?string => blank($state) ? null : Phone::normalize($state))
                    ->rules([
                        function (?Model $record) {
                            return function (string $attribute, mixed $value, \Closure $fail) use ($record): void {
                                if (blank($value)) {
                                    return;
                                }

                                $normalized = Phone::normalize($value);
                                if ($normalized === null) {
                                    $fail('Nomor HP tidak valid. Contoh: 0812-3456-7890.');

                                    return;
                                }

                                $exists = Customer::query()
                                    ->where('phone', $normalized)
                                    ->when($record?->exists, fn ($query) => $query->whereKeyNot($record->getKey()))
                                    ->exists();

                                if ($exists) {
                                    $fail('Nomor HP sudah terdaftar.');
                                }
                            };
                        },
                    ]),
                TextInput::make('email')
                    ->label('Email')
                    ->email()
                    ->nullable()
                    ->maxLength(255),
                Select::make('type')
                    ->label('Jenis')
                    ->options(CustomerType::class)
                    ->default(CustomerType::Retail)
                    ->helperText('Reseller dan agen otomatis mendapat harga di menu Harga reseller')
                    ->required(),
                TextInput::make('city')
                    ->label('Kota')
                    ->nullable()
                    ->maxLength(255),
                Textarea::make('notes')
                    ->label('Catatan')
                    ->nullable()
                    ->columnSpanFull(),
            ]);
    }
}
