<?php

namespace App\Models;

use App\Enums\MaterialType;
use Illuminate\Database\Eloquent\Attributes\Fillable;
use Illuminate\Database\Eloquent\Model;
use Illuminate\Database\Eloquent\Relations\HasMany;

#[Fillable(['name', 'type', 'unit', 'stock', 'avg_cost', 'min_stock', 'is_active', 'notes'])]
class Material extends Model
{
    protected function casts(): array
    {
        return [
            'type' => MaterialType::class,
            'stock' => 'decimal:3',
            'avg_cost' => 'decimal:4',
            'min_stock' => 'decimal:3',
            'is_active' => 'boolean',
        ];
    }

    public function units(): HasMany
    {
        return $this->hasMany(MaterialUnit::class);
    }

    public function movements(): HasMany
    {
        return $this->hasMany(MaterialMovement::class);
    }

    public function isLow(): bool
    {
        return (float) $this->stock <= (float) $this->min_stock;
    }

    public function isUsed(): bool
    {
        return $this->movements()->exists()
            || RecipeItem::query()->where('material_id', $this->id)->exists()
            || ProductionItem::query()->where('material_id', $this->id)->exists()
            || PurchaseItem::query()->where('material_id', $this->id)->exists();
    }

    public function getStockValueAttribute(): int
    {
        $stock = (float) $this->stock;
        if ($stock <= 0) {
            return 0;
        }

        return (int) round($stock * (float) $this->avg_cost);
    }
}
