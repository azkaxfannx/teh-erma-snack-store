<?php

namespace App\Filament\Widgets;

use App\Enums\UserRole;
use App\Models\Product;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Table;
use Filament\Widgets\TableWidget as BaseWidget;

class LowStockWidget extends BaseWidget
{
    protected static ?int $sort = 4;

    protected int|string|array $columnSpan = 'full';

    public static function canView(): bool
    {
        $user = auth()->user();

        return $user !== null && $user->is_active && in_array(
            $user->role,
            [UserRole::Owner, UserRole::Admin, UserRole::Produksi],
            true
        );
    }

    public function table(Table $table): Table
    {
        $warehouse = Warehouse::query()->where('is_default', true)->first()
            ?? Warehouse::query()->orderBy('id')->first();
        $warehouseId = $warehouse?->id ?? 0;

        $allowNegative = (bool) Settings::get('stock.allow_negative', false);

        return $table
            ->heading('Stok Menipis')
            ->description($allowNegative ? 'Stok belum diopname, angka bisa minus.' : null)
            ->query(
                Product::query()
                    ->where('is_active', true)
                    ->leftJoin('stock_levels', function ($join) use ($warehouseId) {
                        $join->on('products.id', '=', 'stock_levels.product_id')
                            ->where('stock_levels.warehouse_id', '=', $warehouseId);
                    })
                    ->select('products.*')
                    ->selectRaw('COALESCE(stock_levels.on_hand - stock_levels.reserved, 0) as available_stock')
                    ->whereRaw('COALESCE(stock_levels.on_hand - stock_levels.reserved, 0) <= products.min_stock')
                    ->orderBy('available_stock', 'asc')
                    ->orderBy('products.name', 'asc')
            )
            ->columns([
                TextColumn::make('name')
                    ->label('Nama')
                    ->searchable()
                    ->sortable(),

                TextColumn::make('available_stock')
                    ->label('Tersedia')
                    ->badge()
                    ->color(fn ($state): string => (int) $state <= 0 ? 'danger' : 'warning')
                    ->sortable(),

                TextColumn::make('min_stock')
                    ->label('Batas')
                    ->sortable(),
            ])
            ->paginated([5, 10, 25])
            ->defaultPaginationPageOption(5);
    }
}
