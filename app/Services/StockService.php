<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Exceptions\InsufficientStockException;
use App\Models\Order;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockLot;
use App\Models\StockMovement;
use App\Models\Warehouse;
use App\Support\Settings;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

/**
 * Satu-satunya pintu perubahan stok barang jadi. Semua perubahan lewat transaksi database plus lockForUpdate
 * pada baris stock_levels, jadi kasir dan pembeli web yang mengambil kantong terakhir di detik yang sama tidak
 * bisa sama-sama berhasil. Tiap perubahan meninggalkan satu baris stock_movements.
 */
class StockService
{
    /** Lokasi yang dijual toko online dan kasir. Sumbernya satu: toggle "bawaan" di panel Lokasi stok. */
    public function webWarehouseId(): int
    {
        return Warehouse::default()->id;
    }

    /** Saldo yang bisa dijual untuk banyak produk sekaligus (tanpa lock, untuk tampilan). @return array<int,int> */
    public function availableMap(array $productIds, ?int $warehouseId = null): array
    {
        $warehouseId ??= $this->webWarehouseId();

        return StockLevel::query()
            ->where('warehouse_id', $warehouseId)
            ->whereIn('product_id', $productIds)
            ->get()
            ->mapWithKeys(fn (StockLevel $l) => [$l->product_id => $l->available()])
            ->all();
    }

    public function available(int $productId, ?int $warehouseId = null): int
    {
        return $this->availableMap([$productId], $warehouseId)[$productId] ?? 0;
    }

    /**
     * Reservasi stok semua item pesanan (saat pesanan web atau QRIS kasir dibuat). Idempoten: reservasi yang
     * masih aktif tidak dibuat dua kali, tetapi reservasi yang sudah dilepas boleh dibuat lagi (bayar ulang).
     */
    public function reserve(Order $order): void
    {
        DB::transaction(function () use ($order): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            $active = $order->stock_reserved_at && ! $order->stock_released_at;
            if ($active || $order->stock_committed_at) {
                return;
            }

            foreach ($this->groupedItems($order) as $productId => $qty) {
                $level = $this->lockedLevel($productId, $this->warehouseOf($order));
                $this->guardAvailable($level, $qty);
                $this->apply($level, StockMovementType::Reserve, 0, $qty, $order, 'Reservasi '.$order->code);
            }

            $order->forceFill(['stock_reserved_at' => now(), 'stock_released_at' => null])->save();
        });
    }

    /** Apakah reservasi pesanan ini masih memegang stok. */
    public function hasActiveReservation(Order $order): bool
    {
        return $order->stock_reserved_at !== null && $order->stock_released_at === null && $order->stock_committed_at === null;
    }

    /** Lepas reservasi (pembayaran kedaluwarsa atau batal). Tidak berbuat apa-apa kalau stok sudah keluar. */
    public function release(Order $order, string $note = 'Reservasi dilepas'): void
    {
        DB::transaction(function () use ($order, $note): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $order->stock_reserved_at || $order->stock_committed_at || $order->stock_released_at) {
                return;
            }

            foreach ($this->groupedItems($order) as $productId => $qty) {
                $level = $this->lockedLevel($productId, $this->warehouseOf($order));
                $this->apply($level, StockMovementType::Release, 0, -$qty, $order, $note.' '.$order->code);
            }

            $order->forceFill(['stock_released_at' => now()])->save();
        });
    }

    /**
     * Keluarkan stok untuk pesanan yang sudah dibayar. Idempoten (notifikasi Midtrans bisa datang dobel).
     * Kalau reservasinya masih ada, reservasi ikut berkurang. Kalau pembayaran datang sesudah reservasi dilepas,
     * stok tetap dikeluarkan karena uangnya sudah diterima, dan boleh minus; panel menandainya untuk dicek.
     *
     * @return bool true kalau stok sampai minus (perlu dicek admin)
     */
    public function commit(Order $order, bool $guard = false): bool
    {
        return DB::transaction(function () use ($order, $guard): bool {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if ($order->stock_committed_at) {
                return false;
            }

            $reservationActive = $order->stock_reserved_at && ! $order->stock_released_at;
            $wentNegative = false;

            foreach ($this->groupedItems($order) as $productId => $qty) {
                $level = $this->lockedLevel($productId, $this->warehouseOf($order));
                if ($guard && ! $reservationActive) {
                    $this->guardAvailable($level, $qty);
                }
                $movement = $this->apply(
                    $level,
                    StockMovementType::Sale,
                    -$qty,
                    $reservationActive ? -$qty : 0,
                    $order,
                    'Terjual '.$order->code,
                );
                $this->consumeLots($productId, $level->warehouse_id, $qty, $movement);
                $wentNegative = $wentNegative || $level->on_hand < 0;
            }

            $order->forceFill(['stock_committed_at' => now()])->save();

            return $wentNegative;
        });
    }

    /** Barang retur kembali ke stok. */
    public function restock(Order $order, string $note = 'Retur'): void
    {
        DB::transaction(function () use ($order, $note): void {
            $order = Order::query()->lockForUpdate()->findOrFail($order->id);
            if (! $order->stock_committed_at) {
                return;
            }

            foreach ($this->groupedItems($order) as $productId => $qty) {
                $level = $this->lockedLevel($productId, $this->warehouseOf($order));
                $this->apply($level, StockMovementType::Return, $qty, 0, $order, $note.' '.$order->code);
            }

            $order->forceFill(['stock_committed_at' => null])->save();
        });
    }

    /**
     * Stok masuk (manual, hasil produksi, pembelian barang jadi, titip jual kembali). Kalau ada data lot
     * (kedaluwarsa), dibuat satu stock_lot untuk FEFO.
     *
     * @param  array{lot_code?:string, produced_at?:mixed, expires_at?:mixed, production_id?:int}|null  $lot
     */
    public function receive(
        Product $product,
        int $warehouseId,
        int $qty,
        StockMovementType $type = StockMovementType::In,
        ?array $lot = null,
        ?Model $reference = null,
        ?string $note = null,
    ): StockMovement {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah stok masuk harus lebih dari 0.');
        }

        return DB::transaction(function () use ($product, $warehouseId, $qty, $type, $lot, $reference, $note): StockMovement {
            $level = $this->lockedLevel($product->id, $warehouseId);
            $stockLot = null;
            if ($lot !== null) {
                $stockLot = StockLot::query()->create([
                    'product_id' => $product->id,
                    'warehouse_id' => $warehouseId,
                    'production_id' => $lot['production_id'] ?? null,
                    'lot_code' => $lot['lot_code'] ?? ('LOT-'.now()->format('ymdHis')),
                    'produced_at' => $lot['produced_at'] ?? null,
                    'expires_at' => $lot['expires_at'] ?? null,
                    'qty_initial' => $qty,
                    'qty_remaining' => $qty,
                ]);
            }

            return $this->apply($level, $type, $qty, 0, $reference, $note, $stockLot?->id);
        });
    }

    /** Keluarkan stok tanpa pesanan (rusak, sampel, titip jual keluar). */
    public function issue(
        Product $product,
        int $warehouseId,
        int $qty,
        StockMovementType $type,
        ?Model $reference = null,
        ?string $note = null,
        bool $guard = true,
    ): StockMovement {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah stok keluar harus lebih dari 0.');
        }

        return DB::transaction(function () use ($product, $warehouseId, $qty, $type, $reference, $note, $guard): StockMovement {
            $level = $this->lockedLevel($product->id, $warehouseId);
            if ($guard) {
                $this->guardAvailable($level, $qty);
            }
            $movement = $this->apply($level, $type, -$qty, 0, $reference, $note);
            $this->consumeLots($product->id, $warehouseId, $qty, $movement);

            return $movement;
        });
    }

    /** Samakan on_hand dengan hasil hitung fisik (penyesuaian atau stock opname). */
    public function setOnHand(
        Product $product,
        int $warehouseId,
        int $countedQty,
        StockMovementType $type = StockMovementType::Adjust,
        ?Model $reference = null,
        ?string $note = null,
    ): ?StockMovement {
        return DB::transaction(function () use ($product, $warehouseId, $countedQty, $type, $reference, $note): ?StockMovement {
            $level = $this->lockedLevel($product->id, $warehouseId);
            $delta = $countedQty - $level->on_hand;
            if ($delta === 0) {
                return null;
            }

            $movement = $this->apply($level, $type, $delta, 0, $reference, $note);
            if ($delta < 0) {
                $this->consumeLots($product->id, $warehouseId, -$delta, $movement);
            }

            return $movement;
        });
    }

    /** Pindah stok antar lokasi. */
    public function transfer(Product $product, int $fromWarehouseId, int $toWarehouseId, int $qty, ?string $note = null): void
    {
        if ($fromWarehouseId === $toWarehouseId) {
            throw new \InvalidArgumentException('Lokasi asal dan tujuan sama.');
        }

        DB::transaction(function () use ($product, $fromWarehouseId, $toWarehouseId, $qty, $note): void {
            // kunci dengan urutan id supaya dua mutasi berlawanan arah tidak saling menunggu (deadlock)
            $ids = [$fromWarehouseId, $toWarehouseId];
            sort($ids);
            $levels = [];
            foreach ($ids as $id) {
                $levels[$id] = $this->lockedLevel($product->id, $id);
            }

            $this->guardAvailable($levels[$fromWarehouseId], $qty);
            $out = $this->apply($levels[$fromWarehouseId], StockMovementType::TransferOut, -$qty, 0, null, $note);
            $this->consumeLots($product->id, $fromWarehouseId, $qty, $out);
            $this->apply($levels[$toWarehouseId], StockMovementType::TransferIn, $qty, 0, null, $note);
        });
    }

    /** @return array<int,int> product_id => qty, urut product_id (urutan kunci tetap, cegah deadlock) */
    private function groupedItems(Order $order): array
    {
        $grouped = [];
        foreach ($order->items()->get() as $item) {
            if ($item->product_id === null) {
                continue;
            }
            $grouped[$item->product_id] = ($grouped[$item->product_id] ?? 0) + (int) $item->qty;
        }
        ksort($grouped);

        return $grouped;
    }

    private function warehouseOf(Order $order): int
    {
        return $order->warehouse_id ?: $this->webWarehouseId();
    }

    private function lockedLevel(int $productId, int $warehouseId): StockLevel
    {
        StockLevel::query()->firstOrCreate(
            ['product_id' => $productId, 'warehouse_id' => $warehouseId],
            ['on_hand' => 0, 'reserved' => 0],
        );

        return StockLevel::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->lockForUpdate()
            ->firstOrFail();
    }

    private function guardAvailable(StockLevel $level, int $qty): void
    {
        if (Settings::get('stock.allow_negative', false)) {
            return;
        }

        $available = $level->on_hand - $level->reserved;
        if ($available < $qty) {
            $name = Product::withTrashed()->find($level->product_id)?->name ?? 'produk';
            throw new InsufficientStockException($name, max(0, $available), $qty);
        }
    }

    private function apply(
        StockLevel $level,
        StockMovementType $type,
        int $onHandChange,
        int $reservedChange,
        ?Model $reference,
        ?string $note,
        ?int $lotId = null,
    ): StockMovement {
        $level->on_hand += $onHandChange;
        $level->reserved = max(0, $level->reserved + $reservedChange);
        $level->save();

        return StockMovement::query()->create([
            'product_id' => $level->product_id,
            'warehouse_id' => $level->warehouse_id,
            'stock_lot_id' => $lotId,
            'type' => $type,
            'on_hand_change' => $onHandChange,
            'reserved_change' => $reservedChange,
            'on_hand_after' => $level->on_hand,
            'reserved_after' => $level->reserved,
            'reference_type' => $reference?->getMorphClass(),
            'reference_id' => $reference?->getKey(),
            'user_id' => auth()->id(),
            'note' => $note ? mb_substr($note, 0, 255) : null,
        ]);
    }

    /** FEFO: kurangi lot yang paling cepat kedaluwarsa lebih dulu. Stok tanpa lot cukup berkurang di saldo. */
    private function consumeLots(int $productId, int $warehouseId, int $qty, StockMovement $movement): void
    {
        $remaining = $qty;
        $lots = StockLot::query()
            ->where('product_id', $productId)
            ->where('warehouse_id', $warehouseId)
            ->where('qty_remaining', '>', 0)
            ->orderByRaw('expires_at IS NULL')
            ->orderBy('expires_at')
            ->orderBy('id')
            ->lockForUpdate()
            ->get();

        $firstLotId = null;
        foreach ($lots as $lot) {
            if ($remaining <= 0) {
                break;
            }
            $take = min($remaining, $lot->qty_remaining);
            $lot->qty_remaining -= $take;
            $lot->save();
            $remaining -= $take;
            $firstLotId ??= $lot->id;
        }

        if ($firstLotId && ! $movement->stock_lot_id) {
            $movement->forceFill(['stock_lot_id' => $firstLotId])->save();
        }
    }
}
