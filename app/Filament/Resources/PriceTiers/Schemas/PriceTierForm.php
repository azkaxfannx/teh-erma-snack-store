<?php

namespace App\Filament\Resources\PriceTiers\Schemas;

use App\Enums\CustomerType;
use App\Models\Product;
use App\Support\Money;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class PriceTierForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Select::make('customer_type')
                    ->label('Untuk')
                    ->options([
                        CustomerType::Reseller->value => CustomerType::Reseller->getLabel(),
                        CustomerType::Agent->value => CustomerType::Agent->getLabel(),
                    ])
                    ->required(),
                Select::make('product_id')
                    ->label('Produk')
                    ->relationship('product', 'name')
                    ->searchable()
                    ->preload()
                    ->placeholder('Semua produk')
                    ->helperText('Kosongkan supaya berlaku untuk semua produk')
                    ->live(),
                TextInput::make('min_qty')
                    ->label('Minimal beli per produk')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->default(1)
                    ->suffix('pcs')
                    ->required(),
                // wajib "salah satu": bintang ada di KEDUA kolom selama dua-duanya kosong, lalu hilang dari kolom yang tidak
                // diisi begitu salah satunya terisi (heuristic STANDAR U butir 2: syarat bersyarat membawa tandanya)
                TextInput::make('price')
                    ->label('Harga per pcs')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->prefix('Rp')
                    ->live(onBlur: true)
                    ->required(fn (Get $get): bool => blank($get('discount_percent')))
                    ->prohibits('discount_percent')
                    ->helperText('Isi salah satu: harga per pcs atau potongan persen.')
                    ->validationMessages([
                        'required' => 'Isi harga per pcs atau potongan persen, salah satu saja.',
                        'prohibits' => 'Isi harga per pcs atau potongan persen, salah satu saja.',
                    ])
                    ->rules([
                        fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                            if ($value === null || $value === '') {
                                return;
                            }

                            $productId = $get('product_id');
                            if ($productId) {
                                $product = Product::find($productId);
                                if ($product && (int) $value > (int) $product->price) {
                                    $fail('Harga per pcs tidak boleh lebih mahal dari harga ecer ' . Money::rupiah($product->price) . '.');
                                }
                            }
                        },
                    ]),
                TextInput::make('discount_percent')
                    ->label('Potongan dari harga ecer')
                    ->numeric()
                    ->minValue(0.01)
                    ->maxValue(90)
                    ->suffix('%')
                    ->live(onBlur: true)
                    ->required(fn (Get $get): bool => blank($get('price')))
                    ->prohibits('price')
                    ->helperText('Isi salah satu: harga per pcs atau potongan persen.')
                    ->validationMessages([
                        'required' => 'Isi harga per pcs atau potongan persen, salah satu saja.',
                        'prohibits' => 'Isi harga per pcs atau potongan persen, salah satu saja.',
                    ]),
                Toggle::make('is_active')
                    ->label('Aktif')
                    ->default(true),
            ]);
    }
}
