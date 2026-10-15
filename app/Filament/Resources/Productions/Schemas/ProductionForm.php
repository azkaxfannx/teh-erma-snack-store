<?php

namespace App\Filament\Resources\Productions\Schemas;

use App\Models\Material;
use App\Models\Recipe;
use App\Models\Warehouse;
use App\Services\StockService;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Repeater;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\Textarea;
use Filament\Forms\Components\TextInput;
use Filament\Schemas\Components\Grid;
use Filament\Schemas\Components\Section;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Schema;

class ProductionForm
{
    public static function configure(Schema $schema): Schema
    {
        return $schema
            ->components([
                // Form saat Create
                Section::make('Buat Draft Produksi')
                    ->visible(fn (string $operation): bool => $operation === 'create')
                    ->schema([
                        Grid::make(2)->schema([
                            Select::make('recipe_id')
                                ->label('Resep')
                                ->options(fn () => Recipe::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->searchable()
                                ->required(),
                            TextInput::make('batches')
                                ->label('Jumlah batch')
                                ->numeric()
                                ->minValue(0.25)
                                ->default(1)
                                ->required(),
                        ]),
                        Grid::make(2)->schema([
                            Select::make('warehouse_id')
                                ->label('Lokasi stok tujuan')
                                ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                                ->default(fn () => app(StockService::class)->webWarehouseId())
                                ->required(),
                            DatePicker::make('produced_at')
                                ->label('Tanggal produksi')
                                ->default(now()->toDateString())
                                ->required(),
                        ]),
                    ]),

                // Form saat Edit
                Section::make('Data Produksi')
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->schema([
                        Grid::make(4)->schema([
                            TextInput::make('code')
                                ->label('Kode')
                                ->disabled(),
                            Select::make('product_id')
                                ->label('Produk')
                                ->relationship('product', 'name')
                                ->disabled(),
                            TextInput::make('batches')
                                ->label('Batch')
                                ->disabled(),
                            TextInput::make('planned_qty')
                                ->label('Rencana hasil')
                                ->suffix('pcs')
                                ->disabled(),
                        ]),
                        Grid::make(3)->schema([
                            Select::make('warehouse_id')
                                ->label('Lokasi tujuan')
                                ->relationship('warehouse', 'name')
                                ->disabled(),
                            DatePicker::make('produced_at')
                                ->label('Tanggal produksi')
                                ->disabled(),
                            DatePicker::make('expires_at')
                                ->label('Kedaluwarsa')
                                ->nullable(),
                        ]),
                        Grid::make(2)->schema([
                            TextInput::make('labor_cost')
                                ->label('Biaya tenaga kerja')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->minValue(0),
                            TextInput::make('overhead_cost')
                                ->label('Biaya overhead')
                                ->prefix('Rp')
                                ->numeric()
                                ->integer()
                                ->minValue(0),
                        ]),
                        Textarea::make('notes')
                            ->label('Catatan')
                            ->columnSpanFull()
                            ->rows(2),
                    ]),

                Section::make('Pemakaian Bahan')
                    ->visible(fn (string $operation): bool => $operation !== 'create')
                    ->description('Kalau hasil jadi berbeda dari rencana, sesuaikan jumlah kemasan (plastik, stiker) sebelum posting.')
                    ->schema([
                        Repeater::make('items')
                            ->relationship('items')
                            ->label('Item Bahan')
                            ->schema([
                                Select::make('material_id')
                                    ->label('Bahan')
                                    ->options(fn () => Material::query()->orderBy('name')->get()->mapWithKeys(
                                        fn (Material $m) => [$m->id => "{$m->name} ({$m->unit})"]
                                    ))
                                    ->searchable()
                                    ->required()
                                    ->live(),
                                TextInput::make('qty')
                                    ->label('Jumlah pakai')
                                    ->numeric()
                                    ->minValue(0.001)
                                    ->required()
                                    ->suffix(function (Get $get): string {
                                        $materialId = $get('material_id');
                                        if (! $materialId) {
                                            return '';
                                        }
                                        $material = Material::find($materialId);

                                        return $material ? $material->unit : '';
                                    }),
                            ])
                            ->columns(2)
                            ->columnSpanFull(),
                    ]),
            ]);
    }
}
