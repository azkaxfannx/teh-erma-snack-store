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
}
