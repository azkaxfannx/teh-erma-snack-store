<?php

namespace App\Services;

use App\Enums\MaterialMovementType;
use App\Models\Material;
use App\Models\MaterialMovement;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Support\Facades\DB;

class MaterialService
{
    /**
     * Terima stok bahan baru (belanja, penyesuaian masuk, atau stok awal).
     * Hitung harga rata-rata tertimbang baru.
     */
    public function receive(
        Material $m,
        float $qty,
        float $unitCost,
        MaterialMovementType $type,
        ?Model $reference = null,
        ?string $note = null,
        ?int $userId = null,
    ): MaterialMovement {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah stok masuk harus lebih dari 0.');
        }

        if ($unitCost < 0) {
            throw new \InvalidArgumentException('Harga per satuan tidak boleh negatif.');
        }

        return DB::transaction(function () use ($m, $qty, $unitCost, $type, $reference, $note, $userId): MaterialMovement {
            $m = Material::query()->lockForUpdate()->findOrFail($m->id);

            $oldStock = (float) $m->stock;
            $oldAvg = (float) $m->avg_cost;

            if ($oldStock > 0) {
                $newAvg = ($oldStock * $oldAvg + $qty * $unitCost) / ($oldStock + $qty);
            } else {
                $newAvg = $unitCost;
            }

            $newStock = $oldStock + $qty;

            $m->stock = $newStock;
            $m->avg_cost = $newAvg;
            $m->save();

            return $m->movements()->create([
                'type' => $type,
                'qty_change' => $qty,
                'unit_cost' => $unitCost,
                'stock_after' => $newStock,
                'avg_cost_after' => $newAvg,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'user_id' => $userId ?? auth()->id(),
                'note' => $note,
            ]);
        });
    }

    /**
     * Pakai bahan untuk produksi. Stok berkurang (boleh minus),
     * avg_cost tidak berubah, unit_cost mutasi = avg_cost saat itu.
     */
    public function consume(
        Material $m,
        float $qty,
        ?Model $reference = null,
        ?string $note = null,
        ?int $userId = null,
    ): MaterialMovement {
        if ($qty <= 0) {
            throw new \InvalidArgumentException('Jumlah bahan yang dipakai harus lebih dari 0.');
        }

        return DB::transaction(function () use ($m, $qty, $reference, $note, $userId): MaterialMovement {
            $m = Material::query()->lockForUpdate()->findOrFail($m->id);

            $oldStock = (float) $m->stock;
            $avgCost = (float) $m->avg_cost;
            $newStock = $oldStock - $qty;

            $m->stock = $newStock;
            $m->save();

            return $m->movements()->create([
                'type' => MaterialMovementType::Production,
                'qty_change' => -$qty,
                'unit_cost' => $avgCost,
                'stock_after' => $newStock,
                'avg_cost_after' => $avgCost,
                'reference_type' => $reference?->getMorphClass(),
                'reference_id' => $reference?->getKey(),
                'user_id' => $userId ?? auth()->id(),
                'note' => $note,
            ]);
        });
    }

    /**
     * Samakan stok ke hasil hitung fisik (opname/penyesuaian bahan).
     * avg_cost tidak berubah. Null kalau tidak ada selisih.
     */
    public function adjust(
        Material $m,
        float $counted,
        ?string $note = null,
        ?int $userId = null,
    ): ?MaterialMovement {
        return DB::transaction(function () use ($m, $counted, $note, $userId): ?MaterialMovement {
            $m = Material::query()->lockForUpdate()->findOrFail($m->id);

            $oldStock = (float) $m->stock;
            $delta = $counted - $oldStock;

            if (abs($delta) < 0.0001) {
                return null;
            }

            $avgCost = (float) $m->avg_cost;
            $m->stock = $counted;
            $m->save();

            return $m->movements()->create([
                'type' => MaterialMovementType::Adjust,
                'qty_change' => $delta,
                'unit_cost' => $avgCost,
                'stock_after' => $counted,
                'avg_cost_after' => $avgCost,
                'reference_type' => null,
                'reference_id' => null,
                'user_id' => $userId ?? auth()->id(),
                'note' => $note,
            ]);
        });
    }
}
