<?php

namespace App\Filament\Resources\StockLevels\Pages;

use App\Enums\StockMovementType;
use App\Enums\UserRole;
use App\Exceptions\InsufficientStockException;
use App\Filament\Resources\StockLevels\StockLevelResource;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\Warehouse;
use App\Services\StockService;
use App\Support\Settings;
use Carbon\Carbon;
use Filament\Actions\Action;
use Filament\Forms\Components\DatePicker;
use Filament\Forms\Components\Placeholder;
use Filament\Forms\Components\Select;
use Filament\Forms\Components\TextInput;
use Filament\Forms\Components\Toggle;
use Filament\Notifications\Notification;
use Filament\Resources\Pages\ListRecords;
use Filament\Schemas\Components\Utilities\Get;
use Filament\Schemas\Components\Utilities\Set;
use Filament\Support\Icons\Heroicon;

class ListStockLevels extends ListRecords
{
    protected static string $resource = StockLevelResource::class;

    protected function getHeaderActions(): array
    {
        return [
            $this->getStokMasukAction(),
            $this->getStokKeluarAction(),
            $this->getPenyesuaianAction(),
            $this->getPindahLokasiAction(),
        ];
    }

    public function getAction(string | array $actions, bool $isMounting = true): ?Action
    {
        $action = parent::getAction($actions, $isMounting);
        if ($action) {
            return $action;
        }

        if (is_string($actions)) {
            $aliases = [
                'stok_masuk' => 'stokMasuk',
                'masuk' => 'stokMasuk',
                'stok_keluar' => 'stokKeluar',
                'keluar' => 'stokKeluar',
                'sesuaikan' => 'penyesuaian',
                'pindah_lokasi' => 'pindahLokasi',
                'pindah' => 'pindahLokasi',
            ];

            if (isset($aliases[$actions])) {
                return parent::getAction($aliases[$actions], $isMounting);
            }
        }

        return null;
    }

    protected function getStokMasukAction(): Action
    {
        return Action::make('stokMasuk')
            ->label('Stok masuk')
            ->icon(Heroicon::OutlinedArrowDownTray)
            ->color('primary')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin, UserRole::Produksi], true))
            ->schema([
                Select::make('product_id')
                    ->label('Produk')
                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live(),
                Select::make('warehouse_id')
                    ->label('Lokasi')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => app(StockService::class)->webWarehouseId())
                    ->required(),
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
                    ->afterStateUpdated(function (Get $get, Set $set, ?string $state): void {
                        $productId = $get('product_id');
                        if ($productId && $state) {
                            $product = Product::find($productId);
                            if ($product && $product->shelf_life_days) {
                                $set('expires_at', Carbon::parse($state)->addDays($product->shelf_life_days)->toDateString());
                            }
                        }
                    })
                    ->visible(fn (Get $get): bool => (bool) $get('has_lot')),
                DatePicker::make('expires_at')
                    ->label('Tanggal kedaluwarsa')
                    ->default(function (Get $get): ?string {
                        $produced = $get('produced_at') ?: now()->toDateString();
                        $productId = $get('product_id');
                        if ($productId) {
                            $product = Product::find($productId);
                            if ($product && $product->shelf_life_days) {
                                return Carbon::parse($produced)->addDays($product->shelf_life_days)->toDateString();
                            }
                        }

                        return null;
                    })
                    ->rules(['after:produced_at'])
                    ->visible(fn (Get $get): bool => (bool) $get('has_lot')),
                TextInput::make('note')
                    ->label('Catatan'),
            ])
            ->action(function (array $data): void {
                try {
                    $product = Product::findOrFail($data['product_id']);
                    $warehouseId = (int) $data['warehouse_id'];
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

                    $newLevel = StockLevel::query()->where('product_id', $product->id)->where('warehouse_id', $warehouseId)->first();
                    $newOnHand = $newLevel ? $newLevel->on_hand : $qty;

                    Notification::make()
                        ->success()
                        ->title('Stok berhasil masuk')
                        ->body("Saldo sekarang: {$newOnHand} pcs")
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

    protected function getStokKeluarAction(): Action
    {
        return Action::make('stokKeluar')
            ->label('Stok keluar')
            ->icon(Heroicon::OutlinedArrowUpTray)
            ->color('danger')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin], true))
            ->schema([
                Select::make('product_id')
                    ->label('Produk')
                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('warehouse_id')
                    ->label('Lokasi')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => app(StockService::class)->webWarehouseId())
                    ->required(),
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
            ->action(function (array $data): void {
                try {
                    $product = Product::findOrFail($data['product_id']);
                    $warehouseId = (int) $data['warehouse_id'];
                    $qty = (int) $data['qty'];
                    $reason = $data['reason'];
                    $note = ! empty($data['note']) ? "{$reason}: {$data['note']}" : "{$reason}";
                    $guard = ! Settings::get('stock.allow_negative', false);

                    app(StockService::class)->issue($product, $warehouseId, $qty, StockMovementType::Adjust, null, $note, guard: $guard);

                    $newLevel = StockLevel::query()->where('product_id', $product->id)->where('warehouse_id', $warehouseId)->first();
                    $newOnHand = $newLevel ? $newLevel->on_hand : 0;

                    Notification::make()
                        ->success()
                        ->title('Stok berhasil dikeluarkan')
                        ->body("Saldo sekarang: {$newOnHand} pcs")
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

    protected function getPenyesuaianAction(): Action
    {
        return Action::make('penyesuaian')
            ->label('Penyesuaian')
            ->icon(Heroicon::OutlinedAdjustmentsHorizontal)
            ->color('warning')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin], true))
            ->schema([
                Select::make('product_id')
                    ->label('Produk')
                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required()
                    ->live(),
                Select::make('warehouse_id')
                    ->label('Lokasi')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->default(fn () => app(StockService::class)->webWarehouseId())
                    ->required()
                    ->live(),
                Placeholder::make('system_stock')
                    ->label('Saldo sistem sekarang')
                    ->content(function (Get $get): string {
                        $productId = $get('product_id');
                        $warehouseId = $get('warehouse_id');
                        if (! $productId || ! $warehouseId) {
                            return '-';
                        }
                        $level = StockLevel::where('product_id', $productId)->where('warehouse_id', $warehouseId)->first();

                        return ($level ? $level->on_hand : 0).' pcs';
                    }),
                TextInput::make('counted_qty')
                    ->label('Jumlah fisik sekarang')
                    ->numeric()
                    ->integer()
                    ->minValue(0)
                    ->required()
                    ->live(),
                Placeholder::make('difference')
                    ->label('Selisih')
                    ->content(function (Get $get): string {
                        $productId = $get('product_id');
                        $warehouseId = $get('warehouse_id');
                        $counted = $get('counted_qty');
                        if (! $productId || ! $warehouseId || $counted === null || $counted === '') {
                            return '-';
                        }
                        $level = StockLevel::where('product_id', $productId)->where('warehouse_id', $warehouseId)->first();
                        $sys = $level ? $level->on_hand : 0;
                        $diff = (int) $counted - $sys;

                        return ($diff > 0 ? "+{$diff}" : "{$diff}").' pcs';
                    }),
                TextInput::make('note')
                    ->label('Catatan')
                    ->required(),
            ])
            ->action(function (array $data): void {
                try {
                    $product = Product::findOrFail($data['product_id']);
                    $warehouseId = (int) $data['warehouse_id'];
                    $countedQty = (int) $data['counted_qty'];
                    $note = $data['note'];

                    $levelBefore = StockLevel::where('product_id', $product->id)->where('warehouse_id', $warehouseId)->first();
                    $systemBefore = $levelBefore ? (int) $levelBefore->on_hand : 0;

                    if ($countedQty === $systemBefore) {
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

    protected function getPindahLokasiAction(): Action
    {
        return Action::make('pindahLokasi')
            ->label('Pindah lokasi')
            ->icon(Heroicon::OutlinedArrowsRightLeft)
            ->color('info')
            ->visible(fn (): bool => in_array(auth()->user()?->role, [UserRole::Owner, UserRole::Admin, UserRole::Produksi], true))
            ->schema([
                Select::make('product_id')
                    ->label('Produk')
                    ->options(fn () => Product::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->searchable()
                    ->required(),
                Select::make('from_warehouse_id')
                    ->label('Dari lokasi')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->required(),
                Select::make('to_warehouse_id')
                    ->label('Ke lokasi')
                    ->options(fn () => Warehouse::query()->where('is_active', true)->orderBy('name')->pluck('name', 'id'))
                    ->different('from_warehouse_id')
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
            ->action(function (array $data): void {
                try {
                    if ((int) $data['from_warehouse_id'] === (int) $data['to_warehouse_id']) {
                        throw new \InvalidArgumentException('Lokasi asal dan tujuan sama.');
                    }

                    $product = Product::findOrFail($data['product_id']);
                    $fromId = (int) $data['from_warehouse_id'];
                    $toId = (int) $data['to_warehouse_id'];
                    $qty = (int) $data['qty'];
                    $note = $data['note'] ?? null;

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
