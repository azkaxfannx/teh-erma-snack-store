<?php

namespace App\Filament\Resources\Consignments\Schemas;

use App\Models\Customer;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class ConsignmentForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Titip Jual')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('customer_id')
                                ->label('Pelanggan')
                                ->options(fn () => Customer::query()->orderBy('name')->pluck('name', 'id'))
                                ->required()
                                ->searchable()
                                ->helperText('Warung atau toko yang dititipi'),
                            Select::make('warehouse_id')
                                ->label('Lokasi asal stok')
                                ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => app(StockService::class)->webWarehouseId())
                                ->required(),
                            DatePicker::make('consigned_at')
                                ->label('Tanggal titip')
                                ->default(now()->toDateString())
                                ->required(),
                            DatePicker::make('due_at')
                                ->label('Jatuh tempo setor'),
                        ]),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->rows(2)
                            ->columnSpanFull(),
                    ]),

                Section::make('Daftar Produk Dititipkan')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label('Item titip jual')
                            ->minItems(1)
                            ->columns(4)
                            ->columnSpanFull()
                            ->schema([
                                Select::make('product_id')
                                    ->label('Produk')
                                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                    ->required()
                                    ->searchable()
                                    ->live()
                                    ->afterStateUpdated(function (Set $set, ?string $state): void {
                                        if ($state) {
                                            $prod = Product::find($state);
                                            if ($prod) {
                                                $set('price', $prod->price);
                                            }
                                        }
                                    }),
                                TextInput::make('qty_consigned')
                                    ->label('Jumlah titip')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(1)
                                    ->default(1)
                                    ->required(),
                                TextInput::make('price')
                                    ->label('Harga titip per pcs')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->prefix('Rp')
                                    ->required(),
                                DatePicker::make('expires_at')
                                    ->label('Kedaluwarsa'),
                            ]),
                    ]),
            ]);
    }
}
