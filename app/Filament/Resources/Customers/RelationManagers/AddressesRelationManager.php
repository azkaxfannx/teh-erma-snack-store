<?php

namespace App\Filament\Resources\Customers\RelationManagers;

use App\Models\CustomerAddress;
use App\Support\Phone;
use Filament\Actions\BulkActionGroup;
use Filament\Actions\CreateAction;
use Filament\Actions\DeleteAction;
use Filament\Actions\DeleteBulkAction;
use Filament\Actions\EditAction;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Resources\RelationManagers\RelationManager;
use Filament\Schemas\Schema;
use Filament\Tables\Columns\IconColumn;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;

class AddressesRelationManager extends RelationManager
{
    protected static string $relationship = 'addresses';

    protected static ?string $title = 'Alamat';

    protected static ?string $modelLabel = 'Alamat';

    protected static ?string $pluralModelLabel = 'Alamat';

    public function form(Schema $schema): Schema
    {
        return $schema
            ->components([
                TextInput::make('label')
                    ->label('Label')
                    ->placeholder('Contoh: Rumah, Kantor')
                    ->maxLength(40),
                TextInput::make('recipient_name')
                    ->label('Nama penerima')
                    ->required()
                    ->maxLength(255),
                TextInput::make('recipient_phone')
                    ->label('HP penerima')
                    ->required()
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state))
                    ->dehydrateStateUsing(fn (?string $state): ?string => blank($state) ? null : Phone::normalize($state))
                    ->rules([
                        function () {
                            return function (string $attribute, mixed $value, \Closure $fail): void {
                                if (blank($value)) {
                                    return;
                                }

                                if (Phone::normalize($value) === null) {
                                    $fail('Nomor HP tidak valid. Contoh: 0812-3456-7890.');
                                }
                            };
                        },
                    ]),
                Textarea::make('address_line')
                    ->label('Alamat')
                    ->required()
                    ->maxLength(500)
                    ->columnSpanFull(),
                TextInput::make('subdistrict')
                    ->label('Kelurahan')
                    ->maxLength(255),
                TextInput::make('district')
                    ->label('Kecamatan')
                    ->maxLength(255),
                TextInput::make('city')
                    ->label('Kota')
                    ->maxLength(255),
                TextInput::make('province')
                    ->label('Provinsi')
                    ->maxLength(255),
                TextInput::make('postal_code')
                    ->label('Kode pos')
                    ->maxLength(10),
                Toggle::make('is_default')
                    ->label('Alamat utama')
                    ->default(false),
            ]);
    }

    public function table(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('label')
                    ->label('Label')
                    ->placeholder('-'),
                TextColumn::make('recipient_name')
                    ->label('Nama penerima')
                    ->searchable(),
                TextColumn::make('recipient_phone')
                    ->label('HP penerima')
                    ->formatStateUsing(fn (?string $state): string => Phone::display($state)),
                TextColumn::make('address_line')
                    ->label('Alamat')
                    ->limit(50),
                TextColumn::make('city')
                    ->label('Kota'),
                IconColumn::make('is_default')
                    ->label('Alamat utama')
                    ->boolean(),
            ])
            ->headerActions([
                CreateAction::make(),
            ])
            ->recordActions([
                EditAction::make(),
                DeleteAction::make(),
            ])
            ->toolbarActions([
                BulkActionGroup::make([
                    DeleteBulkAction::make(),
                ]),
            ]);
    }
}
