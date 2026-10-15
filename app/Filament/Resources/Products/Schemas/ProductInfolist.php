<?php

namespace App\Filament\Resources\Products\Schemas;

use App\Models\Product;
use App\Models\StockLevel;
use App\Support\Allergen;
use App\Support\Money;
use Filament\Infolists\Components\IconEntry;
use Filament\Infolists\Components\ImageEntry;
use Filament\Infolists\Components\RepeatableEntry;
use Filament\Infolists\Components\TextEntry;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Schema;

class ProductInfolist
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                Section::make('Info')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('name')
                            ->label('Nama'),
                        TextEntry::make('sku')
                            ->label('SKU'),
                        TextEntry::make('slug')
                            ->label('Slug'),
                        TextEntry::make('category.name')
                            ->label('Kategori')
                            ->badge()
                            ->placeholder('-'),
                        TextEntry::make('tagline')
                            ->label('Tagline')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('description')
                            ->label('Deskripsi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),

                Section::make('Harga dan status')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('price')
                            ->label('Harga ecer')
                            ->formatStateUsing(fn ($state) => Money::rupiah($state)),
                        TextEntry::make('compare_at_price')
                            ->label('Harga coret')
                            ->formatStateUsing(fn ($state) => $state ? Money::rupiah($state) : '-'),
                        TextEntry::make('latest_unit_cost')
                            ->label('HPP terakhir')
                            ->state(fn (Product $record): string => $record->latestUnitCost() !== null ? Money::rupiah($record->latestUnitCost()) : '-'),
                        TextEntry::make('min_stock')
                            ->label('Batas stok menipis'),
                        IconEntry::make('is_active')
                            ->label('Tampil di toko')
                            ->boolean(),
                        IconEntry::make('is_featured')
                            ->label('Produk unggulan')
                            ->boolean(),
                        TextEntry::make('sort_order')
                            ->label('Urutan'),
                    ]),

                Section::make('Foto')
                    ->columns(2)
                    ->schema([
                        ImageEntry::make('image')
                            ->label('Foto utama')
                            ->disk('public')
                            ->placeholder('-'),
                        ImageEntry::make('gallery')
                            ->label('Foto lain')
                            ->disk('public')
                            ->placeholder('-'),
                    ]),

                Section::make('Stok per lokasi')
                    ->schema([
                        RepeatableEntry::make('stockLevels')
                            ->hiddenLabel()
                            ->schema([
                                TextEntry::make('warehouse.name')
                                    ->label('Lokasi'),
                                TextEntry::make('on_hand')
                                    ->label('Fisik'),
                                TextEntry::make('reserved')
                                    ->label('Dipesan'),
                                TextEntry::make('available')
                                    ->label('Tersedia')
                                    ->state(fn (StockLevel $record): int => $record->available()),
                            ])
                            ->columns(4)
                            ->placeholder('Belum ada data stok per lokasi'),
                    ]),

                Section::make('Komposisi dan label')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('ingredients')
                            ->label('Komposisi')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('allergens')
                            ->label('Alergen')
                            ->state(function (Product $record): string {
                                if (empty($record->allergens)) {
                                    return '-';
                                }

                                $labels = array_map(
                                    fn (string $key): string => Allergen::OPTIONS[$key] ?? $key,
                                    $record->allergens,
                                );

                                return implode(', ', $labels);
                            })
                            ->columnSpanFull(),
                        TextEntry::make('may_contain')
                            ->label('Mungkin mengandung')
                            ->placeholder('-'),
                        TextEntry::make('storage_instructions')
                            ->label('Cara simpan')
                            ->placeholder('-'),
                        TextEntry::make('net_weight_gram')
                            ->label('Berat bersih')
                            ->suffix(' gram')
                            ->placeholder('-'),
                        TextEntry::make('shelf_life_days')
                            ->label('Masa simpan')
                            ->suffix(' hari')
                            ->placeholder('-'),
                    ]),

                Section::make('Pengiriman')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('weight_gram')
                            ->label('Berat kirim per pcs')
                            ->suffix(' gram'),
                        TextEntry::make('dimensions')
                            ->label('Dimensi (P x L x T)')
                            ->state(function (Product $record): string {
                                if ($record->length_cm || $record->width_cm || $record->height_cm) {
                                    return "{$record->length_cm} x {$record->width_cm} x {$record->height_cm} cm";
                                }

                                return '-';
                            }),
                    ]),

                Section::make('SEO')
                    ->columns(2)
                    ->schema([
                        TextEntry::make('seo_title')
                            ->label('Judul SEO')
                            ->placeholder('-')
                            ->columnSpanFull(),
                        TextEntry::make('seo_description')
                            ->label('Deskripsi SEO')
                            ->placeholder('-')
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
