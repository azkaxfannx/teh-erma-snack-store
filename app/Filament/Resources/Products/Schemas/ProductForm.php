<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Support\Allergen;
use Filament\Forms\Components\CheckboxList;
use Filament\Forms\Components\FileUpload;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Schemas\Schema;
use Illuminate\Support\Str;

class ProductForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Info')
                    ->columns(2)
                    ->schema([
                        TextInput::make('name')
                            ->label('Nama')
                            ->required()
                            ->maxLength(120)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (string $operation, ?string $state, Set $set): void {
                                if ($operation !== 'create') {
                                    return;
                                }

                                $set('slug', Str::slug($state ?? ''));
                            }),
                        TextInput::make('slug')
                            ->label('Slug')
                            ->required()
                            ->maxLength(255)
                            ->unique(table: 'products', column: 'slug', ignoreRecord: true),
                        TextInput::make('sku')
                            ->label('SKU')
                            ->required()
                            ->maxLength(40)
                            ->unique(table: 'products', column: 'sku', ignoreRecord: true)
                            ->live(onBlur: true)
                            ->afterStateUpdated(function (?string $state, Set $set): void {
                                if ($state !== null) {
                                    $set('sku', strtoupper(str_replace(' ', '', $state)));
                                }
                            })
                            ->dehydrateStateUsing(fn (?string $state): ?string => $state !== null ? strtoupper(str_replace(' ', '', $state)) : null),
                        Select::make('category_id')
                            ->label('Kategori')
                            ->relationship('category', 'name')
                            ->searchable()
                            ->preload(),
                        TextInput::make('tagline')
                            ->label('Tagline singkat')
                            ->maxLength(120)
                            ->columnSpanFull(),
                        Textarea::make('description')
                            ->label('Deskripsi')
                            ->rows(6)
                            ->columnSpanFull(),
                    ]),

                Section::make('Harga dan tampil')
                    ->columns(2)
                    ->schema([
                        TextInput::make('price')
                            ->label('Harga ecer')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->required(),
                        TextInput::make('compare_at_price')
                            ->label('Harga coret')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->prefix('Rp')
                            ->rules([
                                fn (Get $get): \Closure => function (string $attribute, $value, \Closure $fail) use ($get): void {
                                    if ($value === null || $value === '') {
                                        return;
                                    }

                                    $price = $get('price');
                                    if ($price !== null && $price !== '' && (int) $value <= (int) $price) {
                                        $fail('Harga coret harus lebih mahal dari harga ecer.');
                                    }
                                },
                            ]),
                        TextInput::make('min_stock')
                            ->label('Batas stok menipis')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->default(5),
                        TextInput::make('sort_order')
                            ->label('Urutan')
                            ->numeric()
                            ->integer()
                            ->default(0),
                        Toggle::make('is_active')
                            ->label('Tampil di toko')
                            ->default(true),
                        Toggle::make('is_featured')
                            ->label('Produk unggulan di beranda')
                            ->default(false),
                    ]),

                Section::make('Foto')
                    ->columns(2)
                    ->schema([
                        FileUpload::make('image')
                            ->label('Foto utama')
                            ->disk('public')
                            ->directory('produk')
                            ->image()
                            ->imageEditor()
                            ->maxSize(8192)
                            ->imageResizeTargetWidth('1600')
                            ->imageResizeMode('contain')
                            ->imageResizeUpscale(false)
                            ->helperText('Foto persegi terang, produk di tengah. Foto otomatis diperkecil ke lebar 1600 px.'),
                        FileUpload::make('gallery')
                            ->label('Foto lain')
                            ->disk('public')
                            ->directory('produk')
                            ->image()
                            ->imageEditor()
                            ->multiple()
                            ->reorderable()
                            ->maxFiles(8)
                            ->maxSize(8192)
                            ->imageResizeTargetWidth('1600')
                            ->imageResizeMode('contain')
                            ->imageResizeUpscale(false)
                            ->helperText('Foto persegi terang, produk di tengah. Foto otomatis diperkecil ke lebar 1600 px.'),
                    ]),

                Section::make('Komposisi dan label')
                    ->columns(2)
                    ->schema([
                        Textarea::make('ingredients')
                            ->label('Komposisi')
                            ->rows(3)
                            ->columnSpanFull(),
                        CheckboxList::make('allergens')
                            ->label('Alergen')
                            ->options(Allergen::OPTIONS)
                            ->columnSpanFull(),
                        TextInput::make('may_contain')
                            ->label('Mungkin mengandung'),
                        TextInput::make('storage_instructions')
                            ->label('Cara simpan'),
                        TextInput::make('net_weight_gram')
                            ->label('Berat bersih')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('gram'),
                        TextInput::make('shelf_life_days')
                            ->label('Masa simpan')
                            ->numeric()
                            ->integer()
                            ->minValue(0)
                            ->suffix('hari'),
                    ]),

                Section::make('Pengiriman')
                    ->description('Ongkir memakai yang lebih berat antara berat asli dan berat volume (p x l x t / 6000).')
                    ->columns(2)
                    ->schema([
                        TextInput::make('weight_gram')
                            ->label('Berat kirim per pcs (isi + kemasan)')
                            ->numeric()
                            ->integer()
                            ->minValue(1)
                            ->default(250)
                            ->suffix('gram')
                            ->required()
                            ->helperText('Ongkir memakai yang lebih berat antara berat asli dan berat volume (p x l x t / 6000).'),
                        TextInput::make('length_cm')
                            ->label('Panjang')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('cm'),
                        TextInput::make('width_cm')
                            ->label('Lebar')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('cm'),
                        TextInput::make('height_cm')
                            ->label('Tinggi')
                            ->numeric()
                            ->minValue(0)
                            ->suffix('cm'),
                    ]),

                Section::make('SEO')
                    ->columns(2)
                    ->schema([
                        TextInput::make('seo_title')
                            ->label('Judul SEO')
                            ->maxLength(70)
                            ->helperText('Boleh kosong: judul dirangkai otomatis dari nama, harga, nama toko, dan kota (maksimal 60 karakter).')
                            ->columnSpanFull(),
                        Textarea::make('seo_description')
                            ->label('Deskripsi SEO')
                            ->maxLength(320)
                            ->helperText('Kalimat yang muncul di hasil Google. Boleh kosong: dirangkai otomatis dari tagline, harga, cara bayar, dan deskripsi produk (maksimal 160 karakter).')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
