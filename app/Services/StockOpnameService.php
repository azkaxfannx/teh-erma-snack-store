<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Product;
use App\Models\StockLevel;
use App\Models\StockOpname;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class StockOpnameService
{
    /**
     * Buat draft stock opname untuk lokasi tertentu dengan mengisi item semua produk aktif.
     */
    public function createDraft(int $warehouseId, string $countedAt, ?string $notes = null, ?int $userId = null): StockOpname
    {
        return DB::transaction(function () use ($warehouseId, $countedAt, $notes, $userId): StockOpname {
            $attempt = 0;
            $opname = null;

            while (true) {
                $attempt++;
                $code = $this->generateCode($countedAt);

                try {
                    $opname = StockOpname::query()->create([
                        'code' => $code,
                        'warehouse_id' => $warehouseId,
                        'counted_at' => $countedAt,
                        'status' => 'draft',
                        'user_id' => $userId,
                        'notes' => $notes,
                    ]);
                    break;
                } catch (QueryException $e) {
                    $duplicate = in_array((string) $e->getCode(), ['23000', '23505'], true)
                        || str_contains(strtolower($e->getMessage()), 'unique');
                    if (! $duplicate || $attempt >= 5) {
                        throw $e;
                    }
                    usleep(random_int(10_000, 50_000));
                }
            }

            $products = Product::query()->where('is_active', true)->orderBy('id')->get();
            $stockLevels = StockLevel::query()
                ->where('warehouse_id', $warehouseId)
                ->pluck('on_hand', 'product_id');

            foreach ($products as $product) {
                $systemQty = (int) ($stockLevels[$product->id] ?? 0);
                $opname->items()->create([
                    'product_id' => $product->id,
                    'system_qty' => $systemQty,
                    'counted_qty' => $systemQty,
                    'difference' => 0,
                    'note' => null,
                ]);
            }

            return $opname;
        });
    }

    /**
     * Posting stock opname: kunci data, perbarui system_qty ke on_hand terkini,
     * dan samakan stok fisik lewat StockService::setOnHand().
     */
    public function post(StockOpname $opname, ?int $userId = null): StockOpname
    {
        return DB::transaction(function () use ($opname, $userId): StockOpname {
            $opname = StockOpname::query()->lockForUpdate()->findOrFail($opname->id);

            if ($opname->status !== 'draft') {
                throw new \InvalidArgumentException('Stock opname ini sudah diposting.');
            }

            $stockService = app(StockService::class);
            $items = $opname->items()->with('product')->get();

            foreach ($items as $item) {
                $product = $item->product;

                // Baca saldo fisik terkini saat posting
                $currentLevel = StockLevel::query()
                    ->where('product_id', $item->product_id)
                    ->where('warehouse_id', $opname->warehouse_id)
                    ->first();
                $currentOnHand = $currentLevel ? (int) $currentLevel->on_hand : 0;

                $item->system_qty = $currentOnHand;
                $item->difference = (int) $item->counted_qty - $currentOnHand;
                $item->save();

                $stockService->setOnHand(
                    $product,
                    $opname->warehouse_id,
                    (int) $item->counted_qty,
                    StockMovementType::Opname,
                    $opname,
                    "Stock opname {$opname->code}",
                );
            }

            $opname->forceFill([
                'status' => 'posted',
                'posted_at' => now(),
                'user_id' => $userId ?? auth()->id(),
            ])->save();

            return $opname->refresh();
        });
    }

    /**
     * Format kode: SO-{ymd}-{nn} (nn urut per hari, dua digit).
     */
    public function generateCode(string $countedAt): string
    {
        $ymd = Carbon::parse($countedAt)->format('ymd');
        $prefix = "SO-{$ymd}-";

        $last = StockOpname::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
