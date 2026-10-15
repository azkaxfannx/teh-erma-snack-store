<?php

namespace App\Filament\Resources\StockLevels\Tables;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Exceptions\InsufficientStockException;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Hidden;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;
use Filament\Tables\Columns\TextColumn;
use Filament\Tables\Filters\Filter;
use Filament\Tables\Filters\SelectFilter;
use Filament\Tables\Table;
use Illuminate\Database\Eloquent\Builder;

class StockLevelsTable
{
    public static function configure(Table $table): Table
    {
        return $table
            ->columns([
                TextColumn::make('product.name')
                    ->label('Produk')
                    ->searchable()
                    ->sortable()
                    ->description(fn (StockLevel $record): ?string => $record->product?->sku),
                TextColumn::make('warehouse.name')
                    ->label('Lokasi')
                    ->sortable(),
                TextColumn::make('on_hand')
                    ->label('Fisik')
                    ->sortable(),
                TextColumn::make('reserved')
                    ->label('Dipesan')
                    ->sortable(),
                TextColumn::make('available')
                    ->label('Tersedia')
                    ->state(fn (StockLevel $record): int => $record->on_hand - $record->reserved)
                    ->sortable(query: fn (Builder $query, string $direction): Builder => $query->orderByRaw("(stock_levels.on_hand - stock_levels.reserved) {$direction}")),
                TextColumn::make('status')
                    ->label('Status')
                    ->badge()
                    ->state(function (StockLevel $record): string {
                        if ($record->on_hand < 0) {
                            return 'Minus';
                        }
                        $available = $record->on_hand - $record->reserved;
                        $minStock = $record->product?->min_stock ?? 0;
                        if ($available <= $minStock) {
                            return 'Menipis';
                        }

                        return 'Aman';
                    })
                    ->color(fn (string $state): string => match ($state) {
                        'Minus' => 'danger',
                        'Menipis' => 'warning',
                        default => 'success',
                    }),
                TextColumn::make('updated_at')
                    ->label('Terakhir berubah')
                    ->since()
                    ->sortable(),
            ])
            ->defaultSort('products.name')
            ->modifyQueryUsing(function (Builder $query): Builder {
                return $query
                    ->join('products', 'products.id', '=', 'stock_levels.product_id')
                    ->select('stock_levels.*');
            })
            ->filters([
                SelectFilter::make('warehouse_id')
                    ->label('Lokasi')
                    ->relationship('warehouse', 'name'),
                Filter::make('menipis')
                    ->label('Menipis')
                    ->query(fn (Builder $query): Builder => $query->whereRaw('(stock_levels.on_hand - stock_levels.reserved) <= (SELECT min_stock FROM products WHERE products.id = stock_levels.product_id AND products.deleted_at IS NULL)')),
                Filter::make('minus')
                    ->label('Minus')
                    ->query(fn (Builder $query): Builder => $query->where('on_hand', '<', 0)),
            ])
            ->recordActions([
                self::getRowStokMasukAction(),
                self::getRowStokKeluarAction(),
                self::getRowPenyesuaianAction(),
                self::getRowPindahLokasiAction(),
            ]);
    }

    protected static function getRowStokMasukAction(): Action
    {
        return Action::make('stokMasuk')
            ->label('Masuk')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('primary')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin, UserRole::Produksi], true))
            ->schema([
                Hidden::make('product_id')->default(fn (StockLevel $record) => $record->product_id),
                Hidden::make('warehouse_id')->default(fn (StockLevel $record) => $record->warehouse_id),
                TextInput::make('qty')
                    ->label('Jumlah')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->required(),
                Toggle::make('has_lot')
                    ->label('Catat lot dan kedaluwarsa')
                    ->live(),
                TextInput::make('lot_code')
                    ->label('Kode lot')
                    ->placeholder('Otomatis dibuat jika kosong')
                    ->visible(fn (Get $get): bool => (bool) $get('has_lot')),
                DatePicker::make('produced_at')
                    ->label('Tanggal produksi')
                    ->default(now()->toDateString())
                    ->live()
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state, StockLevel $record): void {
                        if ($state && $record->product?->shelf_life_days) {
                            $set('expires_at', Carbon::parse($state)->addDays($record->product->shelf_life_days)->toDateString());
                        }
                    })
                    ->visible(fn (Get $get): bool => (bool) $get('has_lot')),
                DatePicker::make('expires_at')
                    ->label('Tanggal kedaluwarsa')
                    ->default(function (Get $get, StockLevel $record): ?string {
                        $produced = $get('produced_at') ?: now()->toDateString();
                        if ($record->product?->shelf_life_days) {
                            return Carbon::parse($produced)->addDays($record->product->shelf_life_days)->toDateString();
                        }

                        return null;
                    })
                    ->rules(['after:produced_at'])
                    ->visible(fn (Get $get): bool => (bool) $get('has_lot')),
                TextInput::make('note')
                    ->label('Catatan'),
            ])
            ->action(function (array $data, StockLevel $record): void {
                try {
                    $product = $record->product;
                    $warehouseId = $record->warehouse_id;
                    $qty = (int) $data['qty'];
                    $lot = null;
                    if (! empty($data['has_lot'])) {
                        $lot = [
                            'lot_code' => ! empty($data['lot_code']) ? $data['lot_code'] : null,
                            'produced_at' => $data['produced_at'] ?? now()->toDateString(),
                            'expires_at' => $data['expires_at'] ?? null,
                        ];
                    }
                    $note = $data['note'] ?? null;

                    app(StockService::class)->receive($product, $warehouseId, $qty, StockMovementType::In, $lot, null, $note);

                    $record->refresh();
                    Notification::make()
                        ->success()
                        ->title('Stok berhasil masuk')
                        ->body("Saldo sekarang: {$record->on_hand} pcs")
                        ->send();
                } catch (InsufficientStockException|\InvalidArgumentException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal mencatat stok')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    protected static function getRowStokKeluarAction(): Action
    {
        return Action::make('stokKeluar')
            ->label('Keluar')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('danger')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin], true))
            ->schema([
                Hidden::make('product_id')->default(fn (StockLevel $record) => $record->product_id),
                Hidden::make('warehouse_id')->default(fn (StockLevel $record) => $record->warehouse_id),
                TextInput::make('qty')
                    ->label('Jumlah')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->required(),
                Select::make('reason')
                    ->label('Alasan')
                    ->options([
                        'Rusak' => 'Rusak',
                        'Sampel' => 'Sampel',
                        'Kedaluwarsa' => 'Kedaluwarsa',
                        'Lainnya' => 'Lainnya',
                    ])
                    ->required(),
                TextInput::make('note')
                    ->label('Catatan'),
            ])
            ->action(function (array $data, StockLevel $record): void {
                try {
                    $product = $record->product;
                    $warehouseId = $record->warehouse_id;
                    $qty = (int) $data['qty'];
                    $reason = $data['reason'];
                    $note = ! empty($data['note']) ? "{$reason}: {$data['note']}" : "{$reason}";
                    $guard = ! Settings::get('stock.allow_negative', false);

                    app(StockService::class)->issue($product, $warehouseId, $qty, StockMovementType::Adjust, null, $note, guard: $guard);

                    $record->refresh();
                    Notification::make()
                        ->success()
                        ->title('Stok berhasil dikeluarkan')
                        ->body("Saldo sekarang: {$record->on_hand} pcs")
                        ->send();
                } catch (InsufficientStockException|\InvalidArgumentException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal mengeluarkan stok')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    protected static function getRowPenyesuaianAction(): Action
    {
        return Action::make('penyesuaian')
            ->label('Sesuaikan')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('warning')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin], true))
            ->schema([
                Hidden::make('product_id')->default(fn (StockLevel $record) => $record->product_id),
                Hidden::make('warehouse_id')->default(fn (StockLevel $record) => $record->warehouse_id),
                Placeholder::make('system_stock')
                    ->label('Saldo sistem sekarang')
                    ->content(fn (StockLevel $record): string => "{$record->on_hand} pcs"),
                TextInput::make('counted_qty')
                    ->label('Jumlah fisik sekarang')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->live(),
                Placeholder::make('difference')
                    ->label('Selisih')
                    ->content(function (Get $get, StockLevel $record): string {
                        $counted = $get('counted_qty');
                        if ($counted === null || $counted === '') {
                            return '-';
                        }
                        $diff = (int) $counted - $record->on_hand;

                        return ($diff > 0 ? "+{$diff}" : "{$diff}").' pcs';
                    }),
                TextInput::make('note')
                    ->label('Catatan')
                    ->required(),
            ])
            ->action(function (array $data, StockLevel $record): void {
                try {
                    $product = $record->product;
                    $warehouseId = $record->warehouse_id;
                    $countedQty = (int) $data['counted_qty'];
                    $note = $data['note'];

                    if ($countedQty === (int) $record->on_hand) {
                        Notification::make()
                            ->info()
                            ->title('Tidak ada selisih, stok tidak diubah.')
                            ->send();

                        return;
                    }

                    app(StockService::class)->setOnHand($product, $warehouseId, $countedQty, StockMovementType::Adjust, null, $note);

                    Notification::make()
                        ->success()
                        ->title('Stok berhasil disesuaikan')
                        ->body("Saldo sekarang: {$countedQty} pcs")
                        ->send();
                } catch (InsufficientStockException|\InvalidArgumentException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal menyesuaikan stok')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }

    protected static function getRowPindahLokasiAction(): Action
    {
        return Action::make('pindahLokasi')
            ->label('Pindah')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('info')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin, UserRole::Produksi], true))
            ->schema([
                Hidden::make('product_id')->default(fn (StockLevel $record) => $record->product_id),
                Hidden::make('from_warehouse_id')->default(fn (StockLevel $record) => $record->warehouse_id),
                Select::make('to_warehouse_id')
                    ->label('Ke lokasi')
                    ->options(fn (StockLevel $record) => Warehouse::query()->where('is_active', true)->where('id', '!=', $record->warehouse_id)->orderBy('name')->pluck('name', 'id'))
                    ->required(),
                TextInput::make('qty')
                    ->label('Jumlah')
                    ->numeric()
                    ->integer()
                    ->minValue(1)
                    ->required(),
                TextInput::make('note')
                    ->label('Catatan'),
            ])
            ->action(function (array $data, StockLevel $record): void {
                try {
                    $product = $record->product;
                    $fromId = $record->warehouse_id;
                    $toId = (int) $data['to_warehouse_id'];
                    $qty = (int) $data['qty'];
                    $note = $data['note'] ?? null;

                    if ($fromId === $toId) {
                        throw new \InvalidArgumentException('Lokasi asal dan tujuan sama.');
                    }

                    app(StockService::class)->transfer($product, $fromId, $toId, $qty, $note);

                    $levelFrom = StockLevel::where('product_id', $product->id)->where('warehouse_id', $fromId)->first();
                    $levelTo = StockLevel::where('product_id', $product->id)->where('warehouse_id', $toId)->first();

                    Notification::make()
                        ->success()
                        ->title('Stok berhasil dipindahkan')
                        ->body("Saldo asal: {$levelFrom?->on_hand} pcs, saldo tujuan: {$levelTo?->on_hand} pcs")
                        ->send();
                } catch (InsufficientStockException|\InvalidArgumentException $e) {
                    Notification::make()
                        ->danger()
                        ->title('Gagal memindahkan stok')
                        ->body($e->getMessage())
                        ->send();
                }
            });
    }
}
