<?php

namespace App\Services;

use App\Enums\StockMovementType;
use App\Models\Production;
use App\Models\Recipe;
use Illuminate\Database\QueryException;
use Illuminate\Support\Carbon;
use Illuminate\Support\Facades\DB;

class ProductionService
{
    public function __construct(
        protected MaterialService $materialService,
        protected StockService $stockService,
    ) {}

    /**
     * Buat draft produksi berdasarkan resep.
     * Kode unik PRD-{ymd}-{nn}.
     */
    public function createDraft(
        Recipe $recipe,
        float $batches,
        int $warehouseId,
        string $producedAt,
        ?int $userId = null,
    ): Production {
        if ($batches <= 0) {
            throw new \InvalidArgumentException('Jumlah batch harus lebih dari 0.');
        }

        return DB::transaction(function () use ($recipe, $batches, $warehouseId, $producedAt, $userId): Production {
            $recipe->loadMissing(['product', 'items.material']);

            $product = $recipe->product;
            $yieldQty = (int) $recipe->yield_qty;
            $plannedQty = (int) round($yieldQty * $batches);
            $actualQty = $plannedQty;

            $expiresAt = null;
            if ($product && $product->shelf_life_days) {
                $expiresAt = Carbon::parse($producedAt)->addDays($product->shelf_life_days)->toDateString();
            }

            $laborCost = (int) round((int) $recipe->labor_cost * $batches);
            $overheadCost = (int) round((int) $recipe->overhead_cost * $batches);

            $attempt = 0;
            $production = null;

            while (true) {
                $attempt++;
                $code = $this->generateCode($producedAt);

                try {
                    $production = Production::query()->create([
                        'code' => $code,
                        'product_id' => $recipe->product_id,
                        'recipe_id' => $recipe->id,
                        'warehouse_id' => $warehouseId,
                        'batches' => $batches,
                        'planned_qty' => $plannedQty,
                        'actual_qty' => $actualQty,
                        'produced_at' => $producedAt,
                        'expires_at' => $expiresAt,
                        'material_cost' => 0,
                        'labor_cost' => $laborCost,
                        'overhead_cost' => $overheadCost,
                        'total_cost' => $laborCost + $overheadCost,
                        'unit_cost' => 0,
                        'status' => 'draft',
                        'user_id' => $userId ?? auth()->id(),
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

            $materialCost = 0;
            foreach ($recipe->items as $recipeItem) {
                $material = $recipeItem->material;
                $qty = $recipeItem->basis === 'pcs'
                    ? (float) $recipeItem->qty * $plannedQty
                    : (float) $recipeItem->qty * $batches;

                $unitCost = (float) ($material?->avg_cost ?? 0);
                $lineCost = (int) round($qty * $unitCost);
                $materialCost += $lineCost;

                $production->items()->create([
                    'material_id' => $recipeItem->material_id,
                    'qty' => $qty,
                    'unit_cost' => $unitCost,
                    'line_cost' => $lineCost,
                ]);
            }

            $totalCost = $materialCost + $laborCost + $overheadCost;
            $unitCost = $plannedQty > 0 ? round($totalCost / $plannedQty, 2) : 0;

            $production->update([
                'material_cost' => $materialCost,
                'total_cost' => $totalCost,
                'unit_cost' => $unitCost,
            ]);

            return $production;
        });
    }

    /**
     * Posting produksi: kunci baris, kurangi stok bahan, hitung HPP per pcs,
     * dan tambah stok barang jadi ke lokasi tujuan dengan lot produksi.
     */
    public function post(Production $p, int $actualQty, ?int $userId = null): Production
    {
        if ($actualQty < 1) {
            throw new \InvalidArgumentException('Jumlah hasil jadi minimal 1 pcs.');
        }

        return DB::transaction(function () use ($p, $actualQty, $userId): Production {
            $production = Production::query()->lockForUpdate()->findOrFail($p->id);

            if ($production->status !== 'draft') {
                throw new \InvalidArgumentException('Produksi ini sudah diposting.');
            }

            $items = $production->items()->with('material')->get();
            $materialCost = 0;

            foreach ($items as $item) {
                $material = $item->material;
                $this->materialService->consume(
                    $material,
                    (float) $item->qty,
                    $production,
                    "Produksi {$production->code}",
                    $userId,
                );

                // unit_cost item = avg bahan saat posting
                $unitCost = (float) $material->fresh()->avg_cost;
                $lineCost = (int) round((float) $item->qty * $unitCost);
                $materialCost += $lineCost;

                $item->update([
                    'unit_cost' => $unitCost,
                    'line_cost' => $lineCost,
                ]);
            }

            $totalCost = $materialCost + (int) $production->labor_cost + (int) $production->overhead_cost;
            $unitCost = round($totalCost / $actualQty, 2);

            $lot = [
                'lot_code' => $production->code,
                'produced_at' => $production->produced_at?->toDateString() ?? $production->produced_at,
                'expires_at' => $production->expires_at?->toDateString() ?? $production->expires_at,
                'production_id' => $production->id,
            ];

            $this->stockService->receive(
                $production->product,
                (int) $production->warehouse_id,
                $actualQty,
                StockMovementType::Production,
                $lot,
                $production,
                "Produksi {$production->code}",
            );

            $production->forceFill([
                'actual_qty' => $actualQty,
                'material_cost' => $materialCost,
                'total_cost' => $totalCost,
                'unit_cost' => $unitCost,
                'status' => 'posted',
                'posted_at' => now(),
                'user_id' => $userId ?? auth()->id(),
            ])->save();

            return $production->refresh();
        });
    }

    /**
     * Format kode: PRD-{ymd}-{nn} (nn urut per hari, dua digit).
     */
    public function generateCode(string $producedAt): string
    {
        $ymd = Carbon::parse($producedAt)->format('ymd');
        $prefix = "PRD-{$ymd}-";

        $last = Production::query()
            ->where('code', 'like', $prefix.'%')
            ->orderByDesc('code')
            ->value('code');

        $n = $last ? ((int) substr($last, strlen($prefix))) + 1 : 1;

        return $prefix.str_pad((string) $n, 2, '0', STR_PAD_LEFT);
    }
}
