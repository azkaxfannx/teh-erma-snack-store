<?php

namespace App\Models;

use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\BelongsTo;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['product_id', 'name', 'yield_qty', 'labor_cost', 'overhead_cost', 'is_active', 'notes'])]
class Recipe extends Model
{
    protected function casts(): array
    {
        return ['is_active' => 'boolean', 'yield_qty' => 'integer', 'labor_cost' => 'integer', 'overhead_cost' => 'integer'];
    }

    public function product(): BelongsTo
    {
        return $this->belongsTo(Product::class)->withTrashed();
    }

    public function items(): HasMany
    {
        return $this->hasMany(RecipeItem::class);
    }

    public function productions(): HasMany
    {
        return $this->hasMany(Production::class);
    }

    /**
     * Perkiraan HPP per pcs:
     * (jumlah item batch qty x avg + jumlah item pcs qty x avg x yield_qty + labor + overhead) / yield_qty; null kalau yield 0.
     */
    public function estimatedUnitCost(): ?float
    {
        $yield = (int) $this->yield_qty;
        if ($yield <= 0) {
            return null;
        }

        $batchMaterialCost = 0.0;
        $pcsMaterialCost = 0.0;

        $items = $this->relationLoaded('items') ? $this->items : $this->items()->with('material')->get();

        foreach ($items as $item) {
            $avg = (float) ($item->material?->avg_cost ?? 0);
            $qty = (float) $item->qty;
            if ($item->basis === 'pcs') {
                $pcsMaterialCost += $qty * $avg;
            } else {
                $batchMaterialCost += $qty * $avg;
            }
        }

        $totalPerBatch = $batchMaterialCost + ($pcsMaterialCost * $yield) + (int) $this->labor_cost + (int) $this->overhead_cost;

        return $totalPerBatch / $yield;
    }

    public function getEstimatedUnitCostAttribute(): ?int
    {
        $cost = $this->estimatedUnitCost();

        return $cost !== null ? (int) round($cost) : null;
    }
}
