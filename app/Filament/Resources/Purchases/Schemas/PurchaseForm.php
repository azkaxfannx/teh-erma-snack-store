<?php

namespace App\Filament\Resources\Purchases\Schemas;

use App\Models\Material;
use App\Models\Product;
use App\Models\PurchaseItem;
use App\Models\Supplier;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;

class PurchaseForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Informasi Belanja')
                    ->schema([
                        Grid::make(3)->schema([
                            Select::make('supplier_id')
                                ->label('Supplier (tercatat)')
                                ->options(fn () => Supplier::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->nullable()
                                ->placeholder('Pilih supplier jika terdaftar'),
                            TextInput::make('supplier_name')
                                ->label('Nama supplier / toko (jika tidak terdaftar)')
                                ->maxLength(255)
                                ->placeholder('Contoh: Toko Plastik Berkah'),
                            DatePicker::make('purchased_at')
                                ->label('Tanggal belanja')
                                ->default(now()->toDateString())
                                ->required(),
                        ]),
                        Textarea::make('notes')
                            ->label('Catatan belanja')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Section::make('Daftar Barang Belanja')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label('Barang / Bahan')
                            ->schema([
                                Grid::make(3)->schema([
                                    Select::make('item_type')
                                        ->label('Jenis barang')
                                        ->options([
                                            'material' => 'Bahan baku / kemasan',
                                            'product' => 'Produk jadi (kemas ulang)',
                                        ])
                                        ->default('material')
                                        ->dehydrated(false)
                                        ->afterStateHydrated(function (Select $component, $state, ?PurchaseItem $record): void {
                                            if ($record) {
                                                $component->state($record->product_id ? 'product' : 'material');
                                            }
                                        })
                                        ->live(),

                                    Select::make('material_id')
                                        ->label('Pilih bahan')
                                        ->options(fn () => Material::query()->where('is_active', true)->orderBy('name')->get()->mapWithKeys(
                                            fn (Material $m) => [$m->id => "{$m->name} ({$m->unit})"]
                                        ))
                                        ->searchable()
                                        ->visible(fn (Get $get): bool => $get('item_type') !== 'product')
                                        ->required(fn (Get $get): bool => $get('item_type') !== 'product')
                                        ->live()
                                        ->afterStateUpdated(function (Set $set, ?int $state): void {
                                            if ($state) {
                                                $mat = Material::find($state);
                                                if ($mat) {
                                                    $set('unit_name', $mat->unit);
                                                    $set('unit_factor', 1);
                                                }
                                            }
                                        }),

                                    Select::make('product_id')
                                        ->label('Pilih produk jadi')
                                        ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                        ->searchable()
                                        ->visible(fn (Get $get): bool => $get('item_type') === 'product')
                                        ->required(fn (Get $get): bool => $get('item_type') === 'product')
                                        ->live()
                                        ->afterStateUpdated(function (Set $set): void {
                                            $set('unit_name', 'pcs');
                                            $set('unit_factor', 1);
                                        }),
                                ]),

                                TextInput::make('description')
                                    ->label('Keterangan item')
                                    ->placeholder('Misal: Tepung Segitiga Biru 25kg / Keripik Singkong Bal')
                                    ->columnSpanFull(),

                                Grid::make(4)->schema([
                                    TextInput::make('qty')
                                        ->label('Jumlah')
                                        ->numeric()
                                        ->minValue(fn (Get $get): float => $get('item_type') === 'product' ? 1 : 0.001)
                                        ->required()
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set): void {
                                            $qty = (float) $get('qty');
                                            $price = (float) $get('unit_price');
                                            $set('line_total', (int) round($qty * $price));
                                        }),

                                    TextInput::make('unit_name')
                                        ->label('Satuan beli')
                                        ->default('pcs')
                                        ->required(),

                                    TextInput::make('unit_factor')
                                        ->label('Isi per satuan beli')
                                        ->helperText(function (Get $get): string {
                                            if ($get('item_type') === 'product') {
                                                return 'Produk jadi selalu 1 pcs';
                                            }
                                            $mat = Material::find($get('material_id'));
                                            $unit = $mat ? $mat->unit : 'satuan pakai';
                                            return "Berapa {$unit} isi per 1 satuan beli";
                                        })
                                        ->numeric()
                                        ->default(1)
                                        ->minValue(0.001)
                                        ->required(),

                                    TextInput::make('unit_price')
                                        ->label('Harga satuan beli')
                                        ->prefix('Rp')
                                        ->numeric()
                                        ->integer()
                                        ->minValue(0)
                                        ->required()
                                        ->live(onBlur: true)
                                        ->afterStateUpdated(function (Get $get, Set $set): void {
                                            $qty = (float) $get('qty');
                                            $price = (float) $get('unit_price');
                                            $set('line_total', (int) round($qty * $price));
                                        }),
                                ]),

                                TextInput::make('line_total')
                                    ->label('Total baris')
                                    ->prefix('Rp')
                                    ->numeric()
                                    ->integer()
                                    ->readOnly()
                                    ->dehydrated(),

                                Grid::make(3)->schema([
                                    DatePicker::make('expires_at')
                                        ->label('Kedaluwarsa')
                                        ->visible(fn (Get $get): bool => $get('item_type') === 'product'),
                                    TextInput::make('origin_permit_number')
                                        ->label('Nomor izin asal')
                                        ->helperText('Wajib dicatat untuk barang yang dikemas ulang (PerBPOM 4/2024 Pasal 6).')
                                        ->visible(fn (Get $get): bool => $get('item_type') === 'product')
                                        ->columnSpan(2),
                                ]),

                                Textarea::make('origin_ingredients')
                                    ->label('Komposisi asal')
                                    ->helperText('Wajib dicatat untuk barang yang dikemas ulang (PerBPOM 4/2024 Pasal 6).')
                                    ->visible(fn (Get $get): bool => $get('item_type') === 'product')
                                    ->columnSpanFull()
                                    ->rows(2),
                            ])
                            ->columnSpanFull(),
                    ]),

                Section::make('Pembayaran & Dokumen Nota')
                    ->schema([
                        Grid::make(3)->schema([
                            TextInput::make('other_cost')
                                ->label('Ongkos lain (ongkir / biaya belanja)')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->default(0)
                                ->minValue(0),
                            Select::make('payment_status')
                                ->label('Status pembayaran')
                                ->options([
                                    'paid' => 'Lunas',
                                    'unpaid' => 'Belum bayar',
                                    'partial' => 'Sebagian',
                                ])
                                ->default('paid')
                                ->required()
                                ->live(),
                            TextInput::make('paid_amount')
                                ->label('Jumlah yang dibayar')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->minValue(1)
                                ->visible(fn (Get $get): bool => $get('payment_status') === 'partial')
                                ->required(fn (Get $get): bool => $get('payment_status') === 'partial'),
                        ]),
                        FileUpload::make('receipt_photo')
                            ->label('Foto nota')
                            ->disk('public')
                            ->directory('nota')
                            ->image()
                            ->maxSize(8192)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
