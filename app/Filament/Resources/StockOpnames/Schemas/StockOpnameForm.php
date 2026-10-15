<?php

namespace App\Filament\Resources\StockOpnames\Schemas;

use App\Models\StockOpnameItem;
use App\Models\Warehouse;
use App\Services\StockService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class StockOpnameForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Field untuk form CREATE
                Section::make('Informasi Stock Opname')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Select::make('warehouse_id')
                            ->label('Lokasi')
                            ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                            ->default(fn () => app(StockService::class)->webWarehouseId())
                            ->required(),
                        DatePicker::make('counted_at')
                            ->label('Tanggal hitung')
                            ->default(now()->toDateString())
                            ->required(),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->rows(3),
                    ]),

                // Field untuk form EDIT
                Section::make('Data Stock Opname')
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('code')
                                ->label('Kode')
                                ->disabled(),
                            Select::make('warehouse_id')
                                ->label('Lokasi')
                                ->relationship('warehouse', 'name')
                                ->disabled(),
                            DatePicker::make('counted_at')
                                ->label('Tanggal hitung')
                                ->disabled(),
                        ]),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Section::make('Daftar Item')
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label('Item Fisik')
                            ->addable(false)
                            ->deletable(false)
                            ->reorderable(false)
                            ->columns(5)
                            ->columnSpanFull()
                            ->schema([
                                \Filament\Forms\Components\Hidden::make('product_id'),
                                Placeholder::make('product_display')
                                    ->label('Produk')
                                    ->content(fn (?StockOpnameItem $record): string => $record?->product
                                        ? $record->product->name.($record->product->sku ? " ({$record->product->sku})" : '')
                                        : '-'),
                                TextInput::make('system_qty')
                                    ->label('Saldo sistem')
                                    ->disabled()
                                    ->dehydrated(),
                                TextInput::make('counted_qty')
                                    ->label('Jumlah dihitung')
                                    ->numeric()
                                    ->integer()
                                    ->minValue(0)
                                    ->required()
                                    ->live(onBlur: true)
                                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                                        $system = (int) $get('system_qty');
                                        $counted = (int) $state;
                                        $set('difference', $counted - $system);
                                    }),
                                TextInput::make('difference')
                                    ->label('Selisih')
                                    ->disabled()
                                    ->dehydrateStateUsing(fn (Get $get): int => (int) $get('counted_qty') - (int) $get('system_qty')),
                                TextInput::make('note')
                                    ->label('Catatan'),
                            ]),
                    ]),
            ]);
    }
}
